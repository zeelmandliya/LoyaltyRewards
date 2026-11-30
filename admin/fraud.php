<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
$summary = db()->query("SELECT result, COUNT(*) n FROM attempts WHERE created_at > NOW() - INTERVAL 7 DAY GROUP BY result")->fetchAll();
$sus = db()->query("SELECT c.name,c.email,COUNT(*) n FROM attempts a JOIN customers c ON c.id=a.customer_id
  WHERE a.result NOT IN ('success') AND a.created_at > NOW() - INTERVAL 7 DAY GROUP BY c.id HAVING n >= 3 ORDER BY n DESC LIMIT 20")->fetchAll();
$log = db()->query("SELECT a.*, c.email FROM attempts a LEFT JOIN customers c ON c.id=a.customer_id ORDER BY a.id DESC LIMIT 100")->fetchAll();
page_header('Fraud log', 'admin'); ?>
<h2>Fraud &amp; abuse monitor</h2>
<div class="stats"><?php foreach ($summary as $s): ?><div><b><?= (int)$s['n'] ?></b><?= e($s['result']) ?> (7d)</div><?php endforeach; ?></div>
<h3>Customers with 3+ failed attempts this week</h3>
<table><tr><th>Name</th><th>Email</th><th>Failed attempts</th></tr>
<?php foreach ($sus as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= (int)$r['n'] ?></td></tr><?php endforeach; ?>
<?php if (!$sus): ?><tr><td colspan="3">None.</td></tr><?php endif; ?></table>
<h3>Latest 100 attempts</h3>
<table><tr><th>Time</th><th>Customer</th><th>IP</th><th>Code ends</th><th>Result</th></tr>
<?php foreach ($log as $l): ?><tr><td><?= e($l['created_at']) ?></td><td><?= e($l['email'] ?? '-') ?></td><td><?= e($l['ip']) ?></td>
<td><?= e($l['code_hint'] ?? '-') ?></td><td><?= e($l['result']) ?></td></tr><?php endforeach; ?></table>
<?php page_footer();
