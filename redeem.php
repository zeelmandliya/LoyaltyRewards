<?php require __DIR__ . '/includes/bootstrap.php';
$cust = require_customer();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = service()->redeem((int)$cust['id'], (string)($_POST['code'] ?? ''), client_ip());
    flash($r['msg'], $r['ok'] ? 'ok' : 'err');
    redirect('/redeem.php');
}
$hist = db()->prepare('SELECT delta,reason,created_at FROM points_ledger WHERE customer_id=? ORDER BY id DESC LIMIT 15');
$hist->execute([$cust['id']]);
page_header('My points'); ?>
<h2>Hi <?= e($cust['name']) ?></h2>
<div class="balance"><strong><?= (int)$cust['points_balance'] ?></strong> points</div>
<form method="post" class="card"><?= csrf_field() ?>
  <label>Enter the code from inside your box
    <input name="code" placeholder="ABCD-EFGH-JKLM" autocomplete="off" required maxlength="20"></label>
  <button class="btn">Redeem code</button>
</form>
<h3>Recent activity</h3>
<table><tr><th>Date</th><th>What</th><th>Points</th></tr>
<?php foreach ($hist as $h): ?>
  <tr><td><?= e($h['created_at']) ?></td><td><?= e(str_replace('_', ' ', $h['reason'])) ?></td>
  <td class="<?= $h['delta'] > 0 ? 'pos' : 'neg' ?>"><?= ($h['delta'] > 0 ? '+' : '') . (int)$h['delta'] ?></td></tr>
<?php endforeach; ?></table>
<?php page_footer();
