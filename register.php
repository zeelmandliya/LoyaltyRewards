<?php require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['customer_id'])) redirect('/redeem.php');
$errors = []; $old = ['name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    $old = ['name' => $name, 'email' => $email];

    if ($name === '') $errors['name'] = 'Please enter your name.';
    if ($email === '') $errors['email'] = 'Please enter your email address.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'That email does not look right. Use a format like name@example.com.';
    if (strlen($pw) < 8) $errors['password'] = 'Password is too short: use at least 8 characters (you typed ' . strlen($pw) . ').';
    elseif (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) $errors['password'] = 'Password must contain at least one letter and one number.';
    if (!isset($errors['password']) && $pw !== $pw2) $errors['password2'] = 'The two passwords do not match.';

    if (!$errors) {
        $chk = db()->prepare('SELECT id FROM customers WHERE email=?'); $chk->execute([$email]);
        if ($chk->fetch()) $errors['email'] = 'An account with this email already exists. Try logging in instead.';
    }
    if (!$errors) {
        try {
            db()->prepare('INSERT INTO customers (name,email,password_hash) VALUES (?,?,?)')
                ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') $errors['email'] = 'An account with this email already exists. Try logging in instead.';
            else throw $e;                                   // shown by the global error page with a hint
        }
        if (!$errors) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = (int)db()->lastInsertId();
            flash('Welcome aboard! Enter a code from your box to earn your first points.');
            redirect('/redeem.php');
        }
    }
}
page_header('Join'); ?>
<div class="auth">
  <h2>Create your account</h2><p class="muted">Free to join. Your first code is worth points straight away.</p>
  <?php if ($errors): ?><div class="flash err">Please fix the <?= count($errors) ?> highlighted <?= count($errors) === 1 ? 'field' : 'fields' ?> below.</div><?php endif; ?>
  <form method="post" class="card" novalidate><?= csrf_field() ?>
    <label>Full name <input name="name" value="<?= e($old['name']) ?>" class="<?= isset($errors['name']) ? 'bad' : '' ?>" maxlength="120"><?= field_error($errors, 'name') ?></label>
    <label>Email <input type="email" name="email" value="<?= e($old['email']) ?>" class="<?= isset($errors['email']) ? 'bad' : '' ?>"><?= field_error($errors, 'email') ?></label>
    <label>Password <input type="password" name="password" class="<?= isset($errors['password']) ? 'bad' : '' ?>" placeholder="8+ characters, letters and numbers"><?= field_error($errors, 'password') ?></label>
    <label>Confirm password <input type="password" name="password2" class="<?= isset($errors['password2']) ? 'bad' : '' ?>"><?= field_error($errors, 'password2') ?></label>
    <button class="btn block">Create account</button>
    <p class="muted center">Already a member? <a href="<?= base_url() ?>/login.php">Log in</a></p>
  </form>
</div>
<?php page_footer();
