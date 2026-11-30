<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'add') {
        $n = trim($_POST['name'] ?? ''); $cost = (int)$_POST['points_cost']; $stock = (int)$_POST['stock'];
        if ($n === '' || $cost < 1 || $stock < 0) flash('Name, cost (1+) and stock (0+) required.', 'err');
        else { db()->prepare('INSERT INTO rewards (name,description,points_cost,stock) VALUES (?,?,?,?)')
            ->execute([$n, trim($_POST['description'] ?? ''), $cost, $stock]); flash('Reward added.'); }
    } elseif ($do === 'update') {
        db()->prepare('UPDATE rewards SET points_cost=?, stock=?, active=? WHERE id=?')
            ->execute([max(1, (int)$_POST['points_cost']), max(0, (int)$_POST['stock']), isset($_POST['active']) ? 1 : 0, (int)$_POST['id']]);
        flash('Reward updated.');
    }
    redirect('/admin/rewards.php');
}
$rewards = db()->query('SELECT * FROM rewards ORDER BY id')->fetchAll();
page_header('Rewards', 'admin'); ?>
<h2>Rewards catalogue</h2>
<table><tr><th>Reward</th><th>Cost (pts)</th><th>Stock</th><th>Active</th><th></th></tr>
<?php foreach ($rewards as $r): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="update"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<tr><td><?= e($r['name']) ?></td><td><input type="number" name="points_cost" value="<?= (int)$r['points_cost'] ?>" min="1"></td>
<td><input type="number" name="stock" value="<?= (int)$r['stock'] ?>" min="0"></td>
<td><input type="checkbox" name="active" <?= $r['active'] ? 'checked' : '' ?>></td><td><button class="btn small">Save</button></td></tr></form>
<?php endforeach; ?></table>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="add"><h3>Add reward</h3>
  <label>Name <input name="name" required maxlength="150"></label>
  <label>Description <input name="description" maxlength="300"></label>
  <label>Points cost <input type="number" name="points_cost" min="1" required></label>
  <label>Stock <input type="number" name="stock" min="0" value="10" required></label>
  <button class="btn">Add</button></form>
<?php page_footer();
