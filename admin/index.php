<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
$q = fn(string $sql) => (int)db()->query($sql)->fetchColumn();
$s = [
  'Codes issued' => $q("SELECT COUNT(*) FROM codes"),
  'Codes redeemed' => $q("SELECT COUNT(*) FROM codes WHERE status='redeemed'"),
  'Customers' => $q("SELECT COUNT(*) FROM customers"),
  'Points outstanding' => $q("SELECT COALESCE(SUM(points_balance),0) FROM customers"),
  'Pending claims' => $q("SELECT COUNT(*) FROM reward_claims WHERE status='pending'"),
  'Fraud flags (7d)' => $q("SELECT COUNT(*) FROM attempts WHERE result IN ('reused_other','reused_self','invalid','blocked') AND created_at > NOW() - INTERVAL 7 DAY"),
];
$byProduct = db()->query("SELECT p.name, COUNT(c.id) issued, SUM(c.status='redeemed') redeemed
  FROM products p LEFT JOIN batches b ON b.product_id=p.id LEFT JOIN codes c ON c.batch_id=b.id GROUP BY p.id ORDER BY p.name")->fetchAll();
$top = db()->query("SELECT name,email,points_balance FROM customers ORDER BY points_balance DESC LIMIT 5")->fetchAll();
page_header('Dashboard', 'admin'); ?>
<h2>Dashboard</h2>
<div class="stats"><?php foreach ($s as $l => $v): ?><div><b><?= $v ?></b><?= e($l) ?></div><?php endforeach; ?></div>
<h3>Redemption by product</h3>
<table><tr><th>Product</th><th>Codes issued</th><th>Redeemed</th><th>Rate</th></tr>
<?php foreach ($byProduct as $r): $i = (int)$r['issued']; $d = (int)$r['redeemed']; ?>
<tr><td><?= e($r['name']) ?></td><td><?= $i ?></td><td><?= $d ?></td><td><?= $i ? round($d / $i * 100) . '%' : '-' ?></td></tr>
<?php endforeach; ?></table>
<h3>Top customers</h3>
<table><tr><th>Name</th><th>Email</th><th>Points</th></tr>
<?php foreach ($top as $t): ?><tr><td><?= e($t['name']) ?></td><td><?= e($t['email']) ?></td><td><?= (int)$t['points_balance'] ?></td></tr><?php endforeach; ?></table>
<?php page_footer();
