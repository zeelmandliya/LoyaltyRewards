<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    try {
        if ($do === 'product') {
            $n = trim($_POST['name'] ?? ''); $pv = (int)($_POST['points_value'] ?? 0);
            if ($n === '' || $pv < 1) throw new InvalidArgumentException('Product needs a name and points value of 1 or more.');
            db()->prepare('INSERT INTO products (name,points_value) VALUES (?,?)')->execute([$n, $pv]);
            flash('Product added.');
        } elseif ($do === 'generate') {
            $label = trim($_POST['label'] ?? '');
            if ($label === '') throw new InvalidArgumentException('Give the batch a label (e.g. "Line 2 – Dec 2026").');
            $exp = $_POST['expires_at'] ?: null;
            $r = service()->generateBatch((int)$_POST['product_id'], $label, (int)$_POST['quantity'], $exp);
            $_SESSION['download'] = ['batch' => $r['batch_id'], 'codes' => $r['codes']];
            flash("Batch #{$r['batch_id']} created with " . count($r['codes']) . " codes. Download the CSV now - codes cannot be shown again.");
        } elseif ($do === 'void') {
            service()->voidBatch((int)$_POST['batch_id']);
            flash('Batch voided. All its unused codes are now rejected.');
        }
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
    redirect('/admin/batches.php');
}
$products = db()->query('SELECT * FROM products WHERE active=1 ORDER BY name')->fetchAll();
$batches = db()->query("SELECT b.*, p.name pname, SUM(c.status='redeemed') used, COUNT(c.id) total
  FROM batches b JOIN products p ON p.id=b.product_id LEFT JOIN codes c ON c.batch_id=b.id GROUP BY b.id ORDER BY b.id DESC")->fetchAll();
page_header('Code batches', 'admin'); ?>
<h2>Code batches</h2>
<?php if (!empty($_SESSION['download'])): ?>
  <p><a class="btn" href="download.php">Download CSV for batch #<?= (int)$_SESSION['download']['batch'] ?> (one time only)</a></p>
<?php endif; ?>
<div class="grid">
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="generate">
  <h3>Generate codes</h3>
  <label>Product <select name="product_id"><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> (<?= (int)$p['points_value'] ?> pts)</option><?php endforeach; ?></select></label>
  <label>Batch label <input name="label" required maxlength="150"></label>
  <label>Quantity (max 10,000) <input type="number" name="quantity" min="1" max="10000" value="100" required></label>
  <label>Expiry date (optional) <input type="date" name="expires_at"></label>
  <button class="btn">Generate</button>
</form>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="product">
  <h3>Add product</h3>
  <label>Name <input name="name" required maxlength="150"></label>
  <label>Points per box <input type="number" name="points_value" min="1" value="10" required></label>
  <button class="btn">Add product</button>
</form></div>
<table><tr><th>#</th><th>Product</th><th>Label</th><th>Redeemed</th><th>Expires</th><th>Status</th><th></th></tr>
<?php foreach ($batches as $b): ?>
<tr><td><?= (int)$b['id'] ?></td><td><?= e($b['pname']) ?></td><td><?= e($b['label']) ?></td>
<td><?= (int)$b['used'] ?> / <?= (int)$b['total'] ?></td><td><?= e($b['expires_at'] ?? '-') ?></td><td><?= e($b['status']) ?></td>
<td><?php if ($b['status'] === 'active'): ?><form method="post" class="inline" onsubmit="return confirm('Void this batch? Unused codes will stop working.')">
<?= csrf_field() ?><input type="hidden" name="do" value="void"><input type="hidden" name="batch_id" value="<?= (int)$b['id'] ?>"><button class="btn small danger">Void</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></table>
<?php page_footer();
