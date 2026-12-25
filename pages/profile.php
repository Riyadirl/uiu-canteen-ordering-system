<?php
require __DIR__ . '/../config/config.php';
$sessionUser = require_login();
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$sessionUser['id']]);
$user = $stmt->fetch();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';

    if (strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!preg_match('/^[0-9+\- ]{7,20}$/', $phone)) $errors[] = 'Please enter a valid phone number.';

    $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? AND id <> ?');
    $stmt->execute([$phone, $user['id']]);
    if ($stmt->fetch()) $errors[] = 'That phone number is used by another account.';

    $passwordHash = $user['password'];
    if ($new !== '') {
        if (!password_verify($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } else {
            $passwordHash = password_hash($new, PASSWORD_DEFAULT);
        }
    }

    if (!$errors) {
        $pdo->prepare('UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?')
            ->execute([$name, $phone, $passwordHash, $user['id']]);
        $_SESSION['user']['name'] = $name;
        flash('Profile updated successfully.');
        redirect('profile.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile — UIU Canteen</title>
    <link href="../assets/css/profile.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4" style="max-width:560px">
    <h2 class="text-center">My Profile</h2>
    <p class="text-muted text-center">
        <?= e($user['email']) ?> · University ID <?= e($user['user_id']) ?> · Role <?= e($user['role']) ?>
        <?php if (!empty($user['is_demo'])): ?>· <span class="badge bg-warning text-dark">Demo account</span><?php endif; ?>
    </p>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="profile.php">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input type="text" id="name" name="name" class="form-control" required value="<?= e($user['name']) ?>">
        </div>
        <div class="mb-3">
            <label for="phone" class="form-label">Phone</label>
            <input type="text" id="phone" name="phone" class="form-control" required value="<?= e($user['phone']) ?>">
        </div>
        <hr>
        <p class="text-muted">Change password (leave blank to keep current):</p>
        <div class="mb-3">
            <label for="current_password" class="form-label">Current Password</label>
            <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password">
        </div>
        <div class="mb-3">
            <label for="new_password" class="form-label">New Password</label>
            <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary w-100">Update Profile</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
