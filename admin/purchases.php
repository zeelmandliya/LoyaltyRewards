<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
$f = ['q' => trim($_GET['q'] ?? ''), 'product_id' => (int)($_GET['product_id'] ?? 0),
      'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : '',
      'to'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : ''];
$rows = service()->purchases($f);
$products = db()->query('SELECT id,name FROM products ORDER BY name')->fetchAll();
$pts = array_sum(array_column($rows, 'points'));
page_header('Purchases', 'admin'); ?>
<h2>Verified purchases</h2>
<p class="muted">Each row is one box whose code a customer redeemed.</p>
<form method="get" class="filters">
  <label>Customer name or email <input name="q" value="<?= e($f['q']) ?>"></label>
  <label>Product <select name="product_id"><option value="0">All products</option>
    <?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $f['product_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></label>
  <label>From <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
  <button class="btn">Filter</button>
</form>
<div class="stats"><div><b><?= count($rows) ?></b>Purchases shown</div><div><b><?= (int)$pts ?></b>Points awarded</div></div>
<table><tr><th>Date</th><th>Customer</th><th>Product</th><th>Batch</th><th>Code ends</th><th>Points</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['redeemed_at']) ?></td><td><?= e($r['cname']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
<td><?= e($r['pname']) ?></td><td><?= e($r['label']) ?></td><td><code><?= e($r['code_hint']) ?></code></td><td class="pos">+<?= (int)$r['points'] ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">No purchases match.</td></tr><?php endif; ?>
</table>
<?php page_footer();
