<?php require __DIR__ . '/../includes/bootstrap.php';
$errors = []; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $st = db()->prepare('SELECT id,password_hash FROM admins WHERE email=?'); $st->execute([$email]);
    $a = $st->fetch();
    $pw = $_POST['password'] ?? '';
    // .env is the owner's credential of record: if the typed login matches ADMIN_EMAIL / ADMIN_PASSWORD
    // in .env, (re)create or update the admin row so a stale database hash can never lock the owner out.
    $envEmail = strtolower(env('ADMIN_EMAIL')); $envPass = env('ADMIN_PASSWORD');
    if ($envEmail !== '' && strlen($envPass) >= 8 && hash_equals($envEmail, $email) && hash_equals($envPass, $pw)
        && !($a && password_verify($pw, $a['password_hash']))) {
        db()->prepare('INSERT INTO admins (email,password_hash) VALUES (?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)')
            ->execute([$email, password_hash($pw, PASSWORD_DEFAULT)]);
        $st->execute([$email]); $a = $st->fetch();
    }
    if ($a && password_verify($pw, $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$a['id'];
        redirect('/admin/index.php');
    }
    sleep(1); // slows password guessing
    $errors['password'] = 'Email or password is incorrect.'; // deliberately generic for the owner account
}
page_header('Admin login', 'admin'); ?>
<div class="auth">
  <h2>Factory owner login</h2><p class="muted">Manage codes, rewards and fraud checks.</p>
  <form method="post" class="card" novalidate><?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password <input type="password" name="password" class="<?= $errors ? 'bad' : '' ?>" required><?= field_error($errors, 'password') ?></label>
    <button class="btn block">Log in</button>
  </form>
</div>
<?php page_footer();
