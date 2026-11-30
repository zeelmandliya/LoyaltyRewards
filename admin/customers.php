<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    db()->prepare('UPDATE customers SET blocked = 1 - blocked WHERE id=?')->execute([(int)$_POST['id']]);
    flash('Customer updated.'); redirect('/admin/customers.php');
}
$rows = db()->query("SELECT c.*, (SELECT COUNT(*) FROM codes WHERE redeemed_by=c.id) codes_used,
  (SELECT COUNT(*) FROM attempts a WHERE a.customer_id=c.id AND a.result NOT IN ('success')) bad
  FROM customers c ORDER BY c.id DESC LIMIT 300")->fetchAll();
page_header('Customers', 'admin'); ?>
<h2>Customers</h2>
<table><tr><th>Name</th><th>Email</th><th>Points</th><th>Codes used</th><th>Failed attempts</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= (int)$r['points_balance'] ?></td><td><?= (int)$r['codes_used'] ?></td>
<td><?= (int)$r['bad'] ?></td><td><?= $r['blocked'] ? 'blocked' : 'active' ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="btn small <?= $r['blocked'] ? '' : 'danger' ?>"><?= $r['blocked'] ? 'Unblock' : 'Block' ?></button></form></td></tr>
<?php endforeach; ?></table>
<?php page_footer();
