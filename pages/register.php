<?php
require __DIR__ . '/../config/config.php';

$values = ['name' => '', 'user_id' => '', 'email' => '', 'phone' => '', 'gender' => 'male'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($values) as $field) {
        $values[$field] = trim($_POST[$field] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (strlen($values['name']) < 2) $errors[] = 'Please enter your full name.';
    if (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $values['user_id'])) $errors[] = 'University ID must be 3–30 letters, numbers or dashes.';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+\- ]{7,20}$/', $values['phone'])) $errors[] = 'Please enter a valid phone number.';
    if (!in_array($values['gender'], ['male', 'female'], true)) $errors[] = 'Please select a gender.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR phone = ? OR user_id = ?');
        $stmt->execute([$values['email'], $values['phone'], $values['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email, phone or university ID already exists.';
        } else {
            // Public registration is always a student account. Owner /
            // delivery / admin roles are granted by an admin — allowing
            // self-selected privileged roles was a security hole.
            $pdo->prepare(
                'INSERT INTO users (name, user_id, email, phone, role, gender, password, is_demo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
            )->execute([
                $values['name'], $values['user_id'], $values['email'], $values['phone'],
                'for_order', $values['gender'], password_hash($password, PASSWORD_DEFAULT),
            ]);
            flash('Registration successful. Please log in.');
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — UIU Canteen</title>
    <link rel="stylesheet" href="../assets/css/register.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container" style="max-width:560px;margin-top:40px">
    <h2>Register</h2>
    <p class="text-muted">Create your student account to order from campus canteens.
       Canteen owner / delivery accounts are approved by the admin.</p>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
    <form method="post" action="register.php">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" id="name" name="name" class="form-control" required value="<?= e($values['name']) ?>">
        </div>
        <div class="mb-3">
            <label for="user_id" class="form-label">University ID</label>
            <input type="text" id="user_id" name="user_id" class="form-control" required value="<?= e($values['user_id']) ?>">
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" required value="<?= e($values['email']) ?>">
        </div>
        <div class="mb-3">
            <label for="phone" class="form-label">Phone</label>
            <input type="text" id="phone" name="phone" class="form-control" required value="<?= e($values['phone']) ?>">
        </div>
        <div class="mb-3">
            <label for="gender" class="form-label">Gender</label>
            <select id="gender" name="gender" class="form-select">
                <option value="male" <?= $values['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= $values['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password (min. 8 characters)</label>
            <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password">
        </div>
        <div class="mb-3">
            <label for="password_confirm" class="form-label">Confirm Password</label>
            <input type="password" id="password_confirm" name="password_confirm" class="form-control" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary w-100">Register</button>
    </form>
    <p class="mt-3">Already have an account? <a href="login.php">Login here</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
