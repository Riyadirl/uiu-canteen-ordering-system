<?php
require __DIR__ . '/../config/config.php';

/**
 * One-click demo exploration (DEMO_MODE only). Logs into a seeded demo
 * account through the same session/role system as real login — it is not
 * an auth bypass: only the four flagged demo accounts can be entered,
 * and only while DEMO_MODE is on.
 */
if (!DEMO_MODE) {
    http_response_code(403);
    exit('Demo mode is disabled. Please use the real login.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}
csrf_check();

$role = $_POST['role'] ?? '';
$accounts = demo_accounts();
if (!isset($accounts[$role])) {
    flash('Unknown demo role.', 'danger');
    redirect('../index.php');
}

$stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_demo = 1 AND role = ?');
$stmt->execute([$accounts[$role]['email'], $role]);
$user = $stmt->fetch();
if (!$user) {
    flash('Demo account is not available right now.', 'danger');
    redirect('../pages/login.php');
}

login_user($user);
flash('You are exploring as ' . $accounts[$role]['label'] . ' (demo). Real register/login remain available anytime.');
redirect('../' . role_home($role));
