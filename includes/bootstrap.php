<?php
declare(strict_types=1);

function load_env(string $path): void {
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[strlen($v) - 1] === $v[0]) $v = substr($v, 1, -1); // strip "quotes"
        $_ENV[trim($k)] = $v;
    }
}
function env(string $key, string $default = ''): string { return $_ENV[$key] ?? $default; }

load_env(__DIR__ . '/../.env');
require_once __DIR__ . '/CodeService.php';

function run_schema(PDO $pdo, string $dbName): void {
    $sql = str_replace('loyalty_rewards', $dbName, file_get_contents(__DIR__ . '/../database/schema.sql'));
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) $pdo->exec($stmt);
}

/** Creates the first admin + sample products/rewards when the tables are empty. */
function seed_defaults(PDO $pdo): void {
    $pass = env('ADMIN_PASSWORD', '');
    if (strlen($pass) >= 8 && (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO admins (email,password_hash) VALUES (?,?)')
            ->execute([strtolower(env('ADMIN_EMAIL', 'owner@example.com')), password_hash($pass, PASSWORD_DEFAULT)]);
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO products (name, points_value) VALUES ('Classic Biscuits 500g', 10), ('Family Pack 1kg', 25)");
        $pdo->exec("INSERT INTO rewards (name, description, points_cost, stock) VALUES
          ('Free Classic Biscuits box','One free 500g box, collected from your retailer',50,100),
          ('Branded tote bag','Reusable cotton tote',120,40),
          ('Rs 500 discount voucher','Off your next bulk order',300,25)");
    }
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $host = env('DB_HOST', '127.0.0.1'); $name = env('DB_NAME', 'loyalty_rewards');
    $user = env('DB_USER', 'root');      $pass = env('DB_PASS', '');
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $opts);
    } catch (PDOException $e) {
        if (!str_contains($e->getMessage(), '1049')) throw $e;          // 1049 = database does not exist yet
        $srv = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, $opts);
        run_schema($srv, $name);
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $opts);
    }
    if (empty($_SESSION['db_ready'])) {                                   // once per browser session
        if (!$pdo->query("SHOW TABLES LIKE 'customers'")->fetchColumn()) run_schema($pdo, $name);
        seed_defaults($pdo);
        $_SESSION['db_ready'] = true;
    }
    return $pdo;
}

function error_hint(Throwable $e): string {
    $m = $e->getMessage();
    if (!is_file(__DIR__ . '/../.env'))
        return "No <code>.env</code> file was found. The app only reads <code>.env</code>, not <code>.env.example</code>. Copy <code>.env.example</code> to a new file named <code>.env</code>, put your settings in it, then reload.";
    if (str_contains($m, '2002') || stripos($m, 'refused') !== false || stripos($m, 'No such file') !== false)
        return "The app can't reach MySQL. Open the XAMPP Control Panel and start <b>MySQL</b>, then reload.";
    if (str_contains($m, '1045')) return "MySQL rejected the username or password. Check <code>DB_USER</code> and <code>DB_PASS</code> in your <code>.env</code> file.";
    if (str_contains($m, '1044')) return "This MySQL user is not allowed to create or use the database. Use <code>root</code> or grant access.";
    if (str_contains($m, 'CODE_PEPPER')) return "Set <code>CODE_PEPPER</code> in your <code>.env</code> file to a random string of 16+ characters.";
    return "Something unexpected went wrong. Set <code>APP_DEBUG=1</code> in <code>.env</code> to see the technical details.";
}
function service(): CodeService {
    return new CodeService(db(), env('CODE_PEPPER'), (int)env('MAX_FAILED_ATTEMPTS', '5'), (int)env('LOCKOUT_MINUTES', '15'));
}

if (PHP_SAPI !== 'cli') {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
    set_exception_handler(function (Throwable $e) {
        error_log('Unhandled: ' . $e->getMessage());
        http_response_code(500);
        page_header('Problem');
        echo "<div class='card wide'><h2>We hit a problem</h2><p>" . error_hint($e) . "</p>";
        if (env('APP_DEBUG') === '1') echo "<pre class='debug'>" . e($e->getMessage()) . "</pre>";
        echo "</div>"; page_footer();
    });
}

function field_error(array $errors, string $key): string {
    return isset($errors[$key]) ? "<small class='err'>" . e($errors[$key]) . "</small>" : '';
}
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function base_url(): string {
    // Works whether the app is in /loyalty-rewards/ or /loyalty-rewards/admin/
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    return str_ends_with($dir, '/admin') ? substr($dir, 0, -6) : $dir;
}
function redirect(string $path) { header('Location: ' . base_url() . $path); exit; }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400); exit('Invalid request token. Go back and try again.');
    }
}
function flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function require_customer(): array {
    if (empty($_SESSION['customer_id'])) redirect('/login.php');
    $st = db()->prepare('SELECT * FROM customers WHERE id=?');
    $st->execute([$_SESSION['customer_id']]);
    $c = $st->fetch();
    if (!$c || $c['blocked']) { session_destroy(); redirect('/login.php'); }
    return $c;
}
function require_admin(): array {
    if (empty($_SESSION['admin_id'])) redirect('/admin/login.php');
    $st = db()->prepare('SELECT id,email FROM admins WHERE id=?');
    $st->execute([$_SESSION['admin_id']]);
    $a = $st->fetch();
    if (!$a) { session_destroy(); redirect('/admin/login.php'); }
    return $a;
}

function page_header(string $title, string $area = 'customer'): void {
    $b = base_url(); $f = flash();
    echo "<!doctype html><html lang='en'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'>";
    echo "<title>" . e($title) . " · Boxwell Rewards</title>";
    echo "<link rel='preconnect' href='https://fonts.googleapis.com'><link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap' rel='stylesheet'>";
    echo "<link rel='stylesheet' href='{$b}/assets/style.css'></head><body><div class='bg'></div>";
    echo "<header class='topbar'><a class='brand' href='{$b}/'><span class='logo'>B</span>Boxwell<em>Rewards</em></a><nav>";
    $here = basename($_SERVER['SCRIPT_NAME'], '.php');
    $link = fn($p, $l, $key) => "<a href='{$b}{$p}' class='" . ($here === $key ? 'on' : '') . "'>{$l}</a>";
    if ($area === 'admin' && !empty($_SESSION['admin_id'])) {
        foreach (['index'=>'Dashboard','batches'=>'Code batches','purchases'=>'Purchases','rewards'=>'Rewards','claims'=>'Claims','customers'=>'Customers','fraud'=>'Fraud log'] as $k=>$l)
            echo $link("/admin/{$k}.php", $l, $k);
        echo "<a class='pill' href='{$b}/admin/logout.php'>Log out</a>";
    } elseif (!empty($_SESSION['customer_id'])) {
        echo $link('/redeem.php', 'My points', 'redeem') . $link('/purchases.php', 'My purchases', 'purchases') . $link('/rewards.php', 'Rewards', 'rewards') . "<a class='pill' href='{$b}/logout.php'>Log out</a>";
    } else {
        echo $link('/login.php', 'Log in', 'login') . "<a class='pill' href='{$b}/register.php'>Join free</a>";
    }
    echo "</nav></header><main>";
    if ($f) echo "<div class='flash {$f[1]}' role='alert'>" . e($f[0]) . "</div>";
}
function page_footer(): void { echo "</main><footer class='foot'>Boxwell Rewards · every box counts · <a href='" . base_url() . "/admin/login.php'>Owner login</a></footer></body></html>"; }
