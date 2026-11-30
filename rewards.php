<?php require __DIR__ . '/includes/bootstrap.php';
$cust = require_customer();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = service()->claimReward((int)$cust['id'], (int)($_POST['reward_id'] ?? 0));
    flash($r['msg'], $r['ok'] ? 'ok' : 'err');
    redirect('/rewards.php');
}
$rewards = db()->query('SELECT * FROM rewards WHERE active=1 ORDER BY points_cost')->fetchAll();
$claims = db()->prepare('SELECT rc.status,rc.created_at,r.name FROM reward_claims rc JOIN rewards r ON r.id=rc.reward_id WHERE rc.customer_id=? ORDER BY rc.id DESC LIMIT 10');
$claims->execute([$cust['id']]);
page_header('Rewards'); ?>
<h2>Rewards <small>(you have <?= (int)$cust['points_balance'] ?> points)</small></h2>
<div class="grid">
<?php foreach ($rewards as $r): $can = $cust['points_balance'] >= $r['points_cost'] && $r['stock'] > 0; ?>
  <form method="post" class="card"><?= csrf_field() ?>
    <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
    <h3><?= e($r['name']) ?></h3><p><?= e($r['description']) ?></p>
    <p><strong><?= (int)$r['points_cost'] ?> pts</strong> · <?= $r['stock'] > 0 ? (int)$r['stock'] . ' left' : 'out of stock' ?></p>
    <button class="btn" <?= $can ? '' : 'disabled' ?>>Claim</button>
  </form>
<?php endforeach; ?></div>
<h3>My claims</h3>
<table><tr><th>Date</th><th>Reward</th><th>Status</th></tr>
<?php foreach ($claims as $c): ?><tr><td><?= e($c['created_at']) ?></td><td><?= e($c['name']) ?></td><td><?= e($c['status']) ?></td></tr><?php endforeach; ?></table>
<?php page_footer();
