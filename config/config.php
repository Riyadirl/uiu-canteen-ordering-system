<?php
/**
 * UIU Canteen Ordering System — application bootstrap.
 *
 * Data layer: PDO. SQLite by default (zero setup, auto-created + seeded),
 * MySQL when DB_DSN is set, e.g.
 *   DB_DSN=mysql:host=localhost;dbname=uiucos;charset=utf8mb4
 *   DB_USER=root DB_PASS=secret
 *
 * DEMO_MODE (default: on) enables one-click demo accounts for the live
 * showcase. Set DEMO_MODE=false for a real deployment: demo buttons and
 * demo logins are disabled server-side, only real register/login remain.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('DEMO_MODE', filter_var(getenv('DEMO_MODE') ?: 'true', FILTER_VALIDATE_BOOLEAN));

/* ---------------------------------------------------------------- session */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
    ]);
    session_start();
}

/* ---------------------------------------------------------------- helpers */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return number_format((float)$amount, 2) . ' tk';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid or expired form token. Please go back and try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Relative prefix back to app root, for pages/ vs root scripts. */
function base_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return str_contains($script, '/pages/') ? '../' : '';
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Please log in to continue.', 'warning');
        redirect(base_path() . 'pages/login.php');
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('403 — This area is for ' . e(implode(' / ', $roles)) . ' accounts. '
            . '<a href="' . e(base_path()) . 'pages/login.php">Switch account</a>');
    }
    return $user;
}

function role_home(string $role): string
{
    return match ($role) {
        'canteen_owner' => 'pages/canteenOwnerHome.php',
        'admin' => 'pages/adminHome.php',
        'delivery_man' => 'pages/dHome.php',
        default => 'pages/userHome.php',
    };
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'is_demo' => !empty($user['is_demo']),
    ];
    $_SESSION['user_id'] = (int)$user['id']; // legacy key
    unset($_SESSION['csrf']);
    csrf_token();
}

/* ---------------------------------------------------------------- database */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = getenv('DB_DSN') ?: '';
    if ($dsn !== '') {
        $pdo = new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASS') ?: null);
    } else {
        $path = getenv('DB_PATH') ?: APP_ROOT . '/data/app.sqlite';
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    migrate_and_seed($pdo);
    return $pdo;
}

function migrate_and_seed(PDO $pdo): void
{
    $mysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $pk = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $ts = $mysql ? 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP' : "TEXT DEFAULT (datetime('now'))";

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $pk,
        name VARCHAR(100) NOT NULL,
        user_id VARCHAR(30) NOT NULL UNIQUE,
        email VARCHAR(120) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL UNIQUE,
        role VARCHAR(30) NOT NULL DEFAULT 'for_order',
        gender VARCHAR(10) NOT NULL DEFAULT 'male',
        password VARCHAR(255) NOT NULL,
        is_demo INTEGER NOT NULL DEFAULT 0,
        created_at $ts
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS canteen (
        id $pk,
        canteen_name VARCHAR(100) NOT NULL,
        owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        created_at $ts
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS food (
        id $pk,
        foodname VARCHAR(100) NOT NULL,
        image VARCHAR(255) NOT NULL DEFAULT '',
        description TEXT NOT NULL DEFAULT '',
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        quantity INTEGER NOT NULL DEFAULT 0,
        canteen_id INTEGER NOT NULL REFERENCES canteen(id) ON DELETE CASCADE,
        created_at $ts
    )");
    // orders / order_items were used by the original code but missing from
    // the shipped SQL dump — created here so checkout actually works.
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id $pk,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        order_date $ts,
        total_price DECIMAL(10,2) NOT NULL DEFAULT 0,
        status VARCHAR(30) NOT NULL DEFAULT 'pending',
        location VARCHAR(255) NOT NULL DEFAULT '',
        delivery_man_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id $pk,
        order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
        food_id INTEGER NULL REFERENCES food(id) ON DELETE SET NULL,
        foodname VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        quantity INTEGER NOT NULL
    )");

    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $demo = [
        // name, university id, email, phone, role, gender, demo password
        ['Demo Student', 'DEMO-STUDENT', 'student@demo.uiu.ac.bd', '01700000001', 'for_order', 'male', 'DemoStudent123!'],
        ['Demo Canteen Owner', 'DEMO-OWNER', 'owner@demo.uiu.ac.bd', '01700000002', 'canteen_owner', 'female', 'DemoOwner123!'],
        ['Demo Admin', 'DEMO-ADMIN', 'admin@demo.uiu.ac.bd', '01700000003', 'admin', 'male', 'DemoAdmin123!'],
        ['Demo Delivery', 'DEMO-DELIVERY', 'delivery@demo.uiu.ac.bd', '01700000004', 'delivery_man', 'male', 'DemoDelivery123!'],
    ];
    $insertUser = $pdo->prepare(
        'INSERT INTO users (name, user_id, email, phone, role, gender, password, is_demo)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $ids = [];
    foreach ($demo as [$name, $uid, $email, $phone, $role, $gender, $password]) {
        $insertUser->execute([$name, $uid, $email, $phone, $role, $gender,
            password_hash($password, PASSWORD_DEFAULT)]);
        $ids[$role] = (int)$pdo->lastInsertId();
    }

    $pdo->prepare('INSERT INTO canteen (canteen_name, owner_id) VALUES (?, ?)')
        ->execute(['Olympia Canteen', $ids['canteen_owner']]);
    $canteenId = (int)$pdo->lastInsertId();

    // Menu seeded with the food photos already in the repo.
    $menu = [
        ['Chicken Biryani (Half Kacchi)', '2-half-kacchi-scaled.webp', 'Fragrant kacchi biryani with tender chicken and potato.', 220, 40],
        ['Morog Polao Combo', 'Morog-Pulao-Combo_2000x.webp', 'Classic morog polao with egg and salad.', 200, 35],
        ['Chicken Shawarma', 'chicken-shawarma.jpg', 'Grilled chicken wrap with garlic sauce.', 150, 50],
        ['Cheese Pizza', 'Eq_it-na_pizza-margherita_sep2005_sml.jpg', 'Wood-fired style cheese pizza, personal size.', 250, 25],
        ['Vegetable Singara', 'Vegetable_Singara.png', 'Crispy singara with spiced vegetable filling.', 30, 100],
        ['Classic Hot Dog', 'classic-hot-dog-with-ketchup-mustard-sauce-isolated-white-background_123827-29747.avif', 'Hot dog with ketchup and mustard.', 120, 45],
        ['Dark Chocolate Cone', 'Dark chocolate cone_0.webp', 'Dark chocolate ice-cream cone.', 80, 60],
        ['Canteen Special Thali', '83740315.jpg', 'Rice, chicken curry, dal and vegetables.', 180, 30],
        ['Evening Snacks Platter', 'images.jpg', 'Assorted fried snacks for sharing.', 160, 28],
        ['Chef Special of the Day', 'ef9bba676ac73c9f727db77d40d07ddf.jpg', 'Ask the counter — rotates daily.', 190, 20],
    ];
    $insertFood = $pdo->prepare(
        'INSERT INTO food (foodname, image, description, price, quantity, canteen_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($menu as $item) {
        $insertFood->execute([...$item, $canteenId]);
    }

    // One sample order so owner/admin/delivery dashboards have real data.
    $pdo->prepare('INSERT INTO orders (user_id, total_price, status, location) VALUES (?, ?, ?, ?)')
        ->execute([$ids['for_order'], 370, 'ready', 'UIU Main Building, Level 3']);
    $orderId = (int)$pdo->lastInsertId();
    $foodId = (int)$pdo->query('SELECT id FROM food ORDER BY id LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO order_items (order_id, food_id, foodname, price, quantity) VALUES (?, ?, ?, ?, ?)')
        ->execute([$orderId, $foodId, 'Chicken Biryani (Half Kacchi)', 220, 1]);
    $pdo->prepare('INSERT INTO order_items (order_id, food_id, foodname, price, quantity) VALUES (?, ?, ?, ?, ?)')
        ->execute([$orderId, null, 'Chicken Shawarma', 150, 1]);
}

/** Demo accounts available for one-click exploration (DEMO_MODE only). */
function demo_accounts(): array
{
    return [
        'for_order' => ['label' => 'Demo Student', 'email' => 'student@demo.uiu.ac.bd'],
        'canteen_owner' => ['label' => 'Canteen Owner', 'email' => 'owner@demo.uiu.ac.bd'],
        'admin' => ['label' => 'Admin', 'email' => 'admin@demo.uiu.ac.bd'],
        'delivery_man' => ['label' => 'Delivery', 'email' => 'delivery@demo.uiu.ac.bd'],
    ];
}

function owner_canteen(PDO $pdo, int $ownerId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM canteen WHERE owner_id = ? ORDER BY id LIMIT 1');
    $stmt->execute([$ownerId]);
    $canteen = $stmt->fetch();
    if (!$canteen) {
        // First visit: give the owner a canteen so the flow never dead-ends.
        $pdo->prepare('INSERT INTO canteen (canteen_name, owner_id) VALUES (?, ?)')
            ->execute(['My Canteen', $ownerId]);
        $stmt->execute([$ownerId]);
        $canteen = $stmt->fetch();
    }
    return $canteen ?: null;
}

function food_image_url(array $food): string
{
    $image = basename((string)($food['image'] ?? ''));
    if ($image !== '' && is_file(APP_ROOT . '/assets/images/food/1/' . $image)) {
        return base_path() . 'assets/images/food/1/' . rawurlencode($image);
    }
    if ($image !== '' && is_file(APP_ROOT . '/assets/images/food/uploads/' . $image)) {
        return base_path() . 'assets/images/food/uploads/' . rawurlencode($image);
    }
    return base_path() . 'assets/images/canteen.jpg';
}
