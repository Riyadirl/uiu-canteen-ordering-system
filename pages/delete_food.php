<?php
require __DIR__ . '/../config/config.php';
$user = require_role(['canteen_owner', 'admin']);
$pdo = db();
$canteen = owner_canteen($pdo, $user['id']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete'])) {
    redirect('canteenOwnerHome.php');
}
csrf_check();
$foodId = (int)($_POST['id'] ?? 0);

// Only the owning canteen can delete its food; the image name comes from
// the database (never from the request), so no path traversal is possible.
$stmt = $pdo->prepare('SELECT * FROM food WHERE id = ? AND canteen_id = ?');
$stmt->execute([$foodId, $canteen['id']]);
$food = $stmt->fetch();
if ($food) {
    $pdo->prepare('DELETE FROM food WHERE id = ? AND canteen_id = ?')
        ->execute([$foodId, $canteen['id']]);
    $upload = APP_ROOT . '/assets/images/food/uploads/' . basename((string)$food['image']);
    if ($food['image'] !== '' && is_file($upload)) {
        unlink($upload); // uploaded images only; seeded photos are kept
    }
    flash('Food item deleted.');
} else {
    flash('Food item not found in your canteen.', 'warning');
}
redirect('canteenOwnerHome.php');
