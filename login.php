<?php require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['customer_id'])) redirect('/redeem.php');
$errors = []; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    if ($email === '') $errors['email'] = 'Please enter your email address.';
    if ($pw === '') $errors['password'] = 'Please enter your password.';
    if (!$errors) {
        $st = db()->prepare('SELECT id,password_hash,blocked FROM customers WHERE email=?'); $st->execute([$email]);
        $c = $st->fetch();
        if (!$c) $errors['email'] = 'No account found with this email. Check the spelling or join free.';
        elseif ($c['blocked']) $errors['email'] = 'This account has been blocked. Please contact the manufacturer.';
        elseif (!password_verify($pw, $c['password_hash'])) { sleep(1); $errors['password'] = 'Incorrect password. Please try again.'; }
        else {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = (int)$c['id'];
            redirect('/redeem.php');
        }
    }
}
page_header('Log in'); ?>
<div class="auth">
  <h2>Welcome back</h2><p class="muted">Log in to see your points and redeem new codes.</p>
  <?php if ($errors): ?><div class="flash err">Could not log you in. See the message below.</div><?php endif; ?>
  <form method="post" class="card" novalidate><?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" class="<?= isset($errors['email']) ? 'bad' : '' ?>"><?= field_error($errors, 'email') ?></label>
    <label>Password <input type="password" name="password" class="<?= isset($errors['password']) ? 'bad' : '' ?>"><?= field_error($errors, 'password') ?></label>
    <button class="btn block">Log in</button>
    <p class="muted center">New here? <a href="<?= base_url() ?>/register.php">Create an account</a></p>
  </form>
</div>
<?php page_footer();
