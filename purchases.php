<?php require __DIR__ . '/includes/bootstrap.php';
$cust = require_customer();
$rows = service()->purchases(['customer_id' => (int)$cust['id']]);
$totalPts = array_sum(array_column($rows, 'points'));
$byProduct = [];
foreach ($rows as $r) $byProduct[$r['pname']] = ($byProduct[$r['pname']] ?? 0) + 1;
arsort($byProduct);
page_header('My purchases'); ?>
<h2>My purchases</h2>
<p class="muted">Every box you have verified with its code. Entering a code is how we confirm a purchase.</p>
<div class="stats">
  <div><b><?= count($rows) ?></b>Verified purchases</div>
  <div><b><?= (int)$totalPts ?></b>Points earned from purchases</div>
  <div><b><?= $byProduct ? e((string)array_key_first($byProduct)) : '-' ?></b>Most bought</div>
</div>
<table><tr><th>Date</th><th>Product</th><th>Batch</th><th>Code</th><th>Points</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['redeemed_at']) ?></td><td><?= e($r['pname']) ?></td><td><?= e($r['label']) ?></td>
<td><code>••••-••••-<?= e($r['code_hint']) ?></code></td><td class="pos">+<?= (int)$r['points'] ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">No purchases yet. Enter the code from inside your next box on the <a href="<?= base_url() ?>/redeem.php">My points</a> page.</td></tr><?php endif; ?>
</table>
<?php page_footer();
