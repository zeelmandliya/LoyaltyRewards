<?php require __DIR__ . '/includes/bootstrap.php';
// Setup helper. Only works while APP_DEBUG=1 in .env. Set APP_DEBUG=0 (or delete this file) when finished.
if (env('APP_DEBUG') !== '1') { http_response_code(404); exit('Not found'); }
$_SESSION['diag'] = ($_SESSION['diag'] ?? 0) + 1;
$envEmail = strtolower(env('ADMIN_EMAIL')); $envPass = env('ADMIN_PASSWORD');
$rows = db()->query('SELECT id,email,password_hash FROM admins')->fetchAll();
$ok = fn($b) => $b ? '<b class="pos">OK</b>' : '<b class="neg">PROBLEM</b>';
page_header('Diagnose'); ?>
<h2>Setup check</h2>
<table>
<tr><th>Check</th><th>Result</th></tr>
<tr><td>PHP version</td><td><?= e(PHP_VERSION) ?> <?= $ok(version_compare(PHP_VERSION, '8.0', '>=')) ?></td></tr>
<tr><td>.env file found</td><td><?= $ok(is_file(__DIR__ . '/.env')) ?></td></tr>
<tr><td>Database connected</td><td><?= $ok(true) ?> (<?= e(env('DB_NAME', 'loyalty_rewards')) ?>)</td></tr>
<tr><td>Sessions working (counter increases on reload)</td><td><?= (int)$_SESSION['diag'] ?> <?= $ok(true) ?></td></tr>
<tr><td>ADMIN_EMAIL in .env</td><td><code><?= e($envEmail ?: '(empty)') ?></code> <?= $ok($envEmail !== '') ?></td></tr>
<tr><td>ADMIN_PASSWORD in .env</td><td><?= strlen($envPass) ?> characters <?= $ok(strlen($envPass) >= 8) ?> (needs 8+)</td></tr>
<tr><td>Admin rows in database</td><td><?= count($rows) ?> <?= $ok(count($rows) > 0) ?></td></tr>
<?php foreach ($rows as $r): ?>
<tr><td>Admin <code><?= e($r['email']) ?></code></td>
<td>email matches .env: <?= $ok($r['email'] === $envEmail) ?> · stored password matches .env: <?= $ok($envPass !== '' && password_verify($envPass, $r['password_hash'])) ?>
<br><small class="muted">If the password shows PROBLEM, just log in once with the .env values: the app will re-sync it.</small></td></tr>
<?php endforeach; ?>
<tr><td>Owner login page</td><td><a href="<?= base_url() ?>/admin/login.php"><?= e(base_url()) ?>/admin/login.php</a></td></tr>
</table>
<?php page_footer();
