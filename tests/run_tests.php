<?php
// Run:  C:\xampp\php\php.exe tests\run_tests.php
// Uses a SEPARATE database (loyalty_rewards_test) so your real data is never touched.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$testDb = 'loyalty_rewards_test';
$srv = new PDO('mysql:host=' . env('DB_HOST', '127.0.0.1') . ';charset=utf8mb4', env('DB_USER', 'root'), env('DB_PASS', ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$srv->exec("DROP DATABASE IF EXISTS $testDb");
$srv->exec(str_replace('loyalty_rewards', $testDb, file_get_contents(__DIR__ . '/../database/schema.sql')));
$pdo = new PDO('mysql:host=' . env('DB_HOST', '127.0.0.1') . ";dbname=$testDb;charset=utf8mb4", env('DB_USER', 'root'), env('DB_PASS', ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

$pepper = 'test-pepper-0123456789abcdef';
$svc = new CodeService($pdo, $pepper, 5, 15);

$pass = 0; $fail = 0;
function check(string $name, bool $cond): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  PASS  $name\n"; } else { $fail++; echo "  FAIL  $name\n"; }
}
function mkCustomer(PDO $pdo, string $email): int {
    $pdo->prepare('INSERT INTO customers (name,email,password_hash) VALUES (?,?,?)')->execute(['T', $email, 'x']);
    return (int)$pdo->lastInsertId();
}
function points(PDO $pdo, int $id): int { $s = $pdo->prepare('SELECT points_balance FROM customers WHERE id=?'); $s->execute([$id]); return (int)$s->fetchColumn(); }

$pdo->exec("INSERT INTO products (name,points_value) VALUES ('Biscuits',10)");
$pid = (int)$pdo->lastInsertId();
$alice = mkCustomer($pdo, 'alice@t.test'); $bob = mkCustomer($pdo, 'bob@t.test'); $carol = mkCustomer($pdo, 'carol@t.test');

echo "Code generation\n";
$b = $svc->generateBatch($pid, 'Test batch', 20, null);
$codes = $b['codes'];
check('generates requested quantity', count($codes) === 20);
check('all codes unique', count(array_unique($codes)) === 20);
check('code format XXXX-XXXX-XXXX', (bool)preg_match('/^[A-HJ-NP-Z2-9]{4}(-[A-HJ-NP-Z2-9]{4}){2}$/', $codes[0]));
$stored = $pdo->query('SELECT code_hash FROM codes')->fetchAll(PDO::FETCH_COLUMN);
check('plaintext codes are NOT stored (only hashes)', !in_array(CodeService::normalize($codes[0]), $stored, true) && strlen($stored[0]) === 64);
try { $svc->generateBatch($pid, 'bad', 0, null); check('rejects quantity 0', false); } catch (InvalidArgumentException $e) { check('rejects quantity 0', true); }

echo "Redemption\n";
$r = $svc->redeem($alice, $codes[0], '10.0.0.1');
check('valid code succeeds', $r['ok'] === true);
check('points credited (10)', points($pdo, $alice) === 10);
$r = $svc->redeem($alice, $codes[0], '10.0.0.1');
check('same customer re-using code is rejected', $r['ok'] === false);
check('no extra points on reuse', points($pdo, $alice) === 10);
$r = $svc->redeem($bob, $codes[0], '10.0.0.2');
check('different customer re-using code is rejected', $r['ok'] === false && points($pdo, $bob) === 0);
$r = $svc->redeem($bob, strtolower(str_replace('-', ' ', $codes[1])), '10.0.0.2');
check('lowercase / spaces instead of dashes still accepted', $r['ok'] === true);
$r = $svc->redeem($carol, 'ZZZZ-ZZZZ-ZZZZ', '10.0.0.3');
check('unknown code rejected', $r['ok'] === false);
$r = $svc->redeem($carol, '123', '10.0.0.3');
check('malformed code rejected', $r['ok'] === false);
$ledger = (int)$pdo->query("SELECT COUNT(*) FROM points_ledger WHERE reason='purchase'")->fetchColumn();
check('ledger has exactly 2 purchase entries', $ledger === 2);
check('code row records who redeemed it', (int)$pdo->query("SELECT redeemed_by FROM codes WHERE code_hint='" . substr(CodeService::normalize($codes[0]), -4) . "' AND status='redeemed' LIMIT 1")->fetchColumn() === $alice);

echo "Fraud controls\n";
$attLogged = (int)$pdo->query("SELECT COUNT(*) FROM attempts WHERE result IN ('reused_self','reused_other','invalid')")->fetchColumn();
check('failed attempts are logged', $attLogged >= 4);
$dave = mkCustomer($pdo, 'dave@t.test');
for ($i = 0; $i < 5; $i++) $svc->redeem($dave, 'AAAA-BBBB-CCCC', '10.0.0.9');
$r = $svc->redeem($dave, $codes[2], '10.0.0.9');   // a VALID code, but he is locked out
check('lockout after 5 failures blocks even a valid code', $r['ok'] === false && points($pdo, $dave) === 0);
$eve = mkCustomer($pdo, 'eve@t.test');
$r = $svc->redeem($eve, $codes[2], '10.0.0.77');
check('lockout is per customer/IP: other users unaffected', $r['ok'] === true);

echo "Void and expiry\n";
$vb = $svc->generateBatch($pid, 'To void', 3, null);
$svc->voidBatch($vb['batch_id']);
$frank = mkCustomer($pdo, 'frank@t.test');
$r = $svc->redeem($frank, $vb['codes'][0], '10.0.1.1');
check('voided batch codes rejected', $r['ok'] === false && points($pdo, $frank) === 0);
$eb = $svc->generateBatch($pid, 'Expired', 2, date('Y-m-d', strtotime('-1 day')));
$r = $svc->redeem($frank, $eb['codes'][0], '10.0.1.1');
check('expired batch codes rejected', $r['ok'] === false && points($pdo, $frank) === 0);

echo "Rewards\n";
$pdo->exec("INSERT INTO rewards (name,points_cost,stock) VALUES ('Tote',10,1), ('Big prize',500,5)");
$tote = (int)$pdo->query("SELECT id FROM rewards WHERE name='Tote'")->fetchColumn();
$big  = (int)$pdo->query("SELECT id FROM rewards WHERE name='Big prize'")->fetchColumn();
$r = $svc->claimReward($alice, $big);
check('cannot claim reward without enough points', $r['ok'] === false && points($pdo, $alice) === 10);
$r = $svc->claimReward($alice, $tote);
check('claim succeeds with enough points', $r['ok'] === true);
check('points deducted on claim', points($pdo, $alice) === 0);
check('stock decremented', (int)$pdo->query("SELECT stock FROM rewards WHERE id=$tote")->fetchColumn() === 0);
$r = $svc->claimReward($bob, $tote);
check('out-of-stock reward cannot be claimed', $r['ok'] === false && points($pdo, $bob) === 10);
$claimId = (int)$pdo->query('SELECT id FROM reward_claims LIMIT 1')->fetchColumn();
$svc->resolveClaim($claimId, 'rejected');
check('rejecting a claim refunds points', points($pdo, $alice) === 10);
check('rejecting a claim restores stock', (int)$pdo->query("SELECT stock FROM rewards WHERE id=$tote")->fetchColumn() === 1);
$r = $svc->resolveClaim($claimId, 'fulfilled');
check('already-processed claim cannot be processed again', $r['ok'] === false);
$sumLedger = (int)$pdo->query('SELECT SUM(delta) FROM points_ledger WHERE customer_id=' . $alice)->fetchColumn();
check('ledger total equals balance (alice)', $sumLedger === points($pdo, $alice));

echo "Purchases\n";
$all = $svc->purchases();
check('purchases lists exactly the 3 redeemed codes (not void/expired/unused)', count($all) === 3);
check('purchase rows include product name', $all[0]['pname'] === 'Biscuits');
$ap = $svc->purchases(['customer_id' => $alice]);
check('customer sees only their own purchase', count($ap) === 1 && (int)$ap[0]['points'] === 10);
check('search by email filters purchases', count($svc->purchases(['q' => 'bob@'])) === 1);
check('product filter works', count($svc->purchases(['product_id' => $pid])) === 3 && count($svc->purchases(['product_id' => $pid + 99])) === 0);
check('date filter excludes future dates', count($svc->purchases(['from' => date('Y-m-d', strtotime('+2 days'))])) === 0);
check('customer with no redemptions has no purchases', count($svc->purchases(['customer_id' => $frank])) === 0);

$srv->exec("DROP DATABASE IF EXISTS $testDb");
echo "\n$pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
