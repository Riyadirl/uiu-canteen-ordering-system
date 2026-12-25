<?php
require __DIR__ . '/../config/config.php';

if (current_user() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../' . role_home(current_user()['role']));
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Demo accounts only work while DEMO_MODE is on.
    $demoBlocked = $user && !empty($user['is_demo']) && !DEMO_MODE;
    if ($user && !$demoBlocked && password_verify($password, $user['password'])) {
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        login_user($user);
        flash('Welcome back, ' . $user['name'] . '.');
        redirect('../' . role_home($user['role']));
    }
    $error = 'Invalid email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — UIU Canteen</title>
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container" style="max-width:480px;margin-top:40px">
    <h2>Login</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="login.php">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" required
                   value="<?= e($email) ?>" autocomplete="email">
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control" required
                   autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>
    <p class="mt-3">Don't have an account? <a href="register.php">Register here</a></p>

    <?php if (DEMO_MODE): ?>
    <hr>
    <p class="text-muted">Live demo — explore without an account:</p>
    <?php foreach (demo_accounts() as $role => $demo): ?>
        <form method="post" action="demo.php" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <button type="submit" class="btn btn-sm btn-outline-dark me-1 mb-1">Explore as <?= e($demo['label']) ?></button>
        </form>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
