<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try { $r = service()->resolveClaim((int)$_POST['claim_id'], (string)$_POST['action']); flash($r['msg'], $r['ok'] ? 'ok' : 'err'); }
    catch (Throwable $e) { flash('Invalid action.', 'err'); }
    redirect('/admin/claims.php');
}
$rows = db()->query("SELECT rc.*, c.name cname, c.email, r.name rname FROM reward_claims rc
  JOIN customers c ON c.id=rc.customer_id JOIN rewards r ON r.id=rc.reward_id
  ORDER BY rc.status='pending' DESC, rc.id DESC LIMIT 200")->fetchAll();
page_header('Claims', 'admin'); ?>
<h2>Reward claims</h2>
<table><tr><th>#</th><th>Date</th><th>Customer</th><th>Reward</th><th>Pts</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= (int)$r['id'] ?></td><td><?= e($r['created_at']) ?></td><td><?= e($r['cname']) ?><br><small><?= e($r['email']) ?></small></td>
<td><?= e($r['rname']) ?></td><td><?= (int)$r['points_spent'] ?></td><td><?= e($r['status']) ?></td>
<td><?php if ($r['status'] === 'pending'): foreach (['fulfilled' => 'Fulfil', 'rejected' => 'Reject & refund'] as $a => $l): ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="claim_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $a ?>">
<button class="btn small <?= $a === 'rejected' ? 'danger' : '' ?>"><?= $l ?></button></form> <?php endforeach; endif; ?></td></tr>
<?php endforeach; ?></table>
<?php page_footer();
