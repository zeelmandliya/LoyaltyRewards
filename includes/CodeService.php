<?php
declare(strict_types=1);

/**
 * All business rules for codes, points and rewards live here so they can be unit tested
 * without a web server. Every money-like operation (points) runs inside a DB transaction.
 */
class CodeService {
    // 32 chars: no 0/O/1/I so codes survive being read off a box. 12 chars = 60 bits of entropy.
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const CODE_LEN = 12;

    public function __construct(private PDO $pdo, private string $pepper, private int $maxFails = 5, private int $lockoutMin = 15) {
        if (strlen($pepper) < 16) throw new InvalidArgumentException('CODE_PEPPER must be at least 16 chars');
    }

    public static function normalize(string $raw): string {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw));
    }
    public function hash(string $normalized): string { return hash_hmac('sha256', $normalized, $this->pepper); }

    private function newCode(): string {
        $s = '';
        for ($i = 0; $i < self::CODE_LEN; $i++) $s .= self::ALPHABET[random_int(0, 31)];
        return $s;
    }
    public static function pretty(string $c): string { return implode('-', str_split($c, 4)); }

    /** Creates a batch. Returns plaintext codes ONCE; only HMAC hashes are stored. */
    public function generateBatch(int $productId, string $label, int $qty, ?string $expires): array {
        if ($qty < 1 || $qty > 10000) throw new InvalidArgumentException('Quantity must be 1-10000');
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO batches (product_id,label,quantity,expires_at) VALUES (?,?,?,?)')
                ->execute([$productId, $label, $qty, $expires ?: null]);
            $batchId = (int)$this->pdo->lastInsertId();
            $ins = $this->pdo->prepare('INSERT IGNORE INTO codes (batch_id,code_hash,code_hint) VALUES (?,?,?)');
            $plain = [];
            while (count($plain) < $qty) {            // INSERT IGNORE + rowCount handles the (tiny) collision chance
                $c = $this->newCode();
                $ins->execute([$batchId, $this->hash($c), substr($c, -4)]);
                if ($ins->rowCount() === 1) $plain[] = self::pretty($c);
            }
            $this->pdo->commit();
            return ['batch_id' => $batchId, 'codes' => $plain];
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }

    private function log(?int $cust, string $ip, ?string $hint, string $result): void {
        $this->pdo->prepare('INSERT INTO attempts (customer_id,ip,code_hint,result) VALUES (?,?,?,?)')
            ->execute([$cust, $ip, $hint, $result]);
    }

    /** Failed attempts (anything but success/blocked) by this customer OR this IP in the lockout window. */
    private function isLockedOut(int $cust, string $ip): bool {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM attempts
            WHERE result NOT IN ('success','blocked') AND created_at > (NOW() - INTERVAL ? MINUTE)
              AND (customer_id = ? OR ip = ?)");
        $st->execute([$this->lockoutMin, $cust, $ip]);
        return (int)$st->fetchColumn() >= $this->maxFails;
    }

    /** @return array{ok:bool,msg:string,points?:int} */
    public function redeem(int $customerId, string $raw, string $ip): array {
        $norm = self::normalize($raw);
        $hint = $norm === '' ? null : substr($norm, -4);

        if ($this->isLockedOut($customerId, $ip)) {
            $this->log($customerId, $ip, $hint, 'blocked');
            return ['ok' => false, 'msg' => "Too many failed attempts. Try again in {$this->lockoutMin} minutes."];
        }
        if (strlen($norm) !== 12) {
            $this->log($customerId, $ip, $hint, 'invalid');
            return ['ok' => false, 'msg' => 'That code is not valid. Check it and try again.'];
        }

        $this->pdo->beginTransaction();
        try {
            // FOR UPDATE row lock: two simultaneous requests with the same code are serialised.
            $st = $this->pdo->prepare('SELECT c.id,c.status,c.redeemed_by,b.status AS bstatus,b.expires_at,p.points_value,p.name AS pname
                FROM codes c JOIN batches b ON b.id=c.batch_id JOIN products p ON p.id=b.product_id
                WHERE c.code_hash=? FOR UPDATE');
            $st->execute([$this->hash($norm)]);
            $row = $st->fetch();

            if (!$row) { $this->pdo->commit(); $this->log($customerId, $ip, $hint, 'invalid');
                return ['ok' => false, 'msg' => 'That code is not valid. Check it and try again.']; }
            if ($row['status'] === 'redeemed') {
                $res = ((int)$row['redeemed_by'] === $customerId) ? 'reused_self' : 'reused_other';
                $this->pdo->commit(); $this->log($customerId, $ip, $hint, $res);
                return ['ok' => false, 'msg' => $res === 'reused_self' ? 'You already redeemed this code.' : 'This code has already been used.'];
            }
            if ($row['status'] === 'void' || $row['bstatus'] === 'void') {
                $this->pdo->commit(); $this->log($customerId, $ip, $hint, 'voided');
                return ['ok' => false, 'msg' => 'This code has been cancelled. Contact the manufacturer.'];
            }
            if ($row['expires_at'] !== null && $row['expires_at'] < date('Y-m-d')) {
                $this->pdo->commit(); $this->log($customerId, $ip, $hint, 'expired');
                return ['ok' => false, 'msg' => 'This code has expired.'];
            }

            $pts = (int)$row['points_value'];
            $this->pdo->prepare("UPDATE codes SET status='redeemed', redeemed_by=?, redeemed_at=NOW() WHERE id=?")
                ->execute([$customerId, $row['id']]);
            $this->pdo->prepare('UPDATE customers SET points_balance = points_balance + ? WHERE id=?')->execute([$pts, $customerId]);
            $this->pdo->prepare("INSERT INTO points_ledger (customer_id,delta,reason,ref_id) VALUES (?,?, 'purchase', ?)")
                ->execute([$customerId, $pts, $row['id']]);
            $this->pdo->commit();
            $this->log($customerId, $ip, $hint, 'success');
            return ['ok' => true, 'msg' => "Purchase verified: {$row['pname']}. You earned {$pts} points.", 'points' => $pts, 'product' => $row['pname']];
        } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }

    /** Customer spends points on a reward. Points deducted immediately; admin fulfils or rejects (refund). */
    public function claimReward(int $customerId, int $rewardId): array {
        $this->pdo->beginTransaction();
        try {
            $c = $this->pdo->prepare('SELECT points_balance FROM customers WHERE id=? FOR UPDATE');
            $c->execute([$customerId]); $bal = (int)$c->fetchColumn();
            $r = $this->pdo->prepare('SELECT * FROM rewards WHERE id=? AND active=1 FOR UPDATE');
            $r->execute([$rewardId]); $rw = $r->fetch();
            if (!$rw) { $this->pdo->rollBack(); return ['ok' => false, 'msg' => 'Reward not available.']; }
            if ((int)$rw['stock'] < 1) { $this->pdo->rollBack(); return ['ok' => false, 'msg' => 'Sorry, this reward is out of stock.']; }
            if ($bal < (int)$rw['points_cost']) { $this->pdo->rollBack(); return ['ok' => false, 'msg' => 'Not enough points for this reward.']; }

            $cost = (int)$rw['points_cost'];
            $this->pdo->prepare('UPDATE customers SET points_balance = points_balance - ? WHERE id=?')->execute([$cost, $customerId]);
            $this->pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id=?')->execute([$rewardId]);
            $this->pdo->prepare('INSERT INTO reward_claims (customer_id,reward_id,points_spent) VALUES (?,?,?)')->execute([$customerId, $rewardId, $cost]);
            $claimId = (int)$this->pdo->lastInsertId();
            $this->pdo->prepare("INSERT INTO points_ledger (customer_id,delta,reason,ref_id) VALUES (?,?, 'reward_claim', ?)")
                ->execute([$customerId, -$cost, $claimId]);
            $this->pdo->commit();
            return ['ok' => true, 'msg' => "Claimed \"{$rw['name']}\". The factory will contact you to hand it over."];
        } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }

    /** Admin: fulfil or reject a pending claim. Reject refunds points and restores stock. */
    public function resolveClaim(int $claimId, string $action): array {
        if (!in_array($action, ['fulfilled', 'rejected'], true)) throw new InvalidArgumentException('bad action');
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare("SELECT * FROM reward_claims WHERE id=? AND status='pending' FOR UPDATE");
            $st->execute([$claimId]); $cl = $st->fetch();
            if (!$cl) { $this->pdo->rollBack(); return ['ok' => false, 'msg' => 'Claim not found or already processed.']; }
            if ($action === 'rejected') {
                $this->pdo->prepare('UPDATE customers SET points_balance = points_balance + ? WHERE id=?')->execute([$cl['points_spent'], $cl['customer_id']]);
                $this->pdo->prepare('UPDATE rewards SET stock = stock + 1 WHERE id=?')->execute([$cl['reward_id']]);
                $this->pdo->prepare("INSERT INTO points_ledger (customer_id,delta,reason,ref_id) VALUES (?,?, 'refund', ?)")
                    ->execute([$cl['customer_id'], $cl['points_spent'], $claimId]);
            }
            $this->pdo->prepare('UPDATE reward_claims SET status=? WHERE id=?')->execute([$action, $claimId]);
            $this->pdo->commit();
            return ['ok' => true, 'msg' => "Claim #{$claimId} marked {$action}."];
        } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }

    public function voidBatch(int $batchId): void {
        $this->pdo->prepare("UPDATE batches SET status='void' WHERE id=?")->execute([$batchId]);
    }

    /**
     * Verified purchases = redeemed codes. Filters: customer_id, product_id, q (name/email), from, to (Y-m-d).
     * Points come from the ledger so they stay correct even if the product's points value changes later.
     */
    public function purchases(array $f = [], int $limit = 200): array {
        $w = ["c.status = 'redeemed'"]; $a = [];
        if (!empty($f['customer_id'])) { $w[] = 'c.redeemed_by = ?'; $a[] = (int)$f['customer_id']; }
        if (!empty($f['product_id']))  { $w[] = 'p.id = ?';          $a[] = (int)$f['product_id']; }
        if (!empty($f['q'])) { $w[] = '(cu.email LIKE ? OR cu.name LIKE ?)'; $like = '%' . addcslashes((string)$f['q'], '%_\\') . '%'; $a[] = $like; $a[] = $like; }
        if (!empty($f['from'])) { $w[] = 'DATE(c.redeemed_at) >= ?'; $a[] = $f['from']; }
        if (!empty($f['to']))   { $w[] = 'DATE(c.redeemed_at) <= ?'; $a[] = $f['to']; }
        $sql = "SELECT c.id AS code_id, c.redeemed_at, c.code_hint, cu.name AS cname, cu.email,
                       p.name AS pname, b.label, COALESCE(pl.delta, 0) AS points
                FROM codes c
                JOIN batches b ON b.id = c.batch_id
                JOIN products p ON p.id = b.product_id
                JOIN customers cu ON cu.id = c.redeemed_by
                LEFT JOIN points_ledger pl ON pl.ref_id = c.id AND pl.reason = 'purchase' AND pl.customer_id = c.redeemed_by
                WHERE " . implode(' AND ', $w) . "
                ORDER BY c.redeemed_at DESC, c.id DESC LIMIT " . (int)$limit;
        $st = $this->pdo->prepare($sql); $st->execute($a);
        return $st->fetchAll();
    }
}
