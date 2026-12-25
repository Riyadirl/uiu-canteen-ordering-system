<?php
require __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = db();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT o.*, u.name AS customer_name, u.phone AS customer_phone
     FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?'
);
$stmt->execute([$orderId]);
$order = $stmt->fetch();

// Students see only their own orders; staff roles see all.
if (!$order || ($user['role'] === 'for_order' && (int)$order['user_id'] !== $user['id'])) {
    http_response_code(404);
    exit('Order not found. <a href="user_dashBoard.php">Back to my orders</a>');
}

$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= (int)$order['id'] ?> — UIU Canteen</title>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4" style="max-width:760px">
    <h2>Order #<?= (int)$order['id'] ?></h2>
    <p>
        <strong>Status:</strong> <?= e(ucwords(str_replace('_', ' ', $order['status']))) ?><br>
        <strong>Placed:</strong> <?= e(date('F j, Y, g:i a', strtotime($order['order_date']))) ?><br>
        <strong>Customer:</strong> <?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>)<br>
        <strong>Delivery location:</strong> <?= e($order['location']) ?>
    </p>
    <table class="table table-bordered">
        <thead><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= e($item['foodname']) ?></td>
                <td><?= e(money($item['price'])) ?></td>
                <td><?= (int)$item['quantity'] ?></td>
                <td><?= e(money($item['price'] * $item['quantity'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="3" class="text-end">Total</th><th><?= e(money($order['total_price'])) ?></th></tr></tfoot>
    </table>
    <a href="<?= e(role_home($user['role'])) ?>" class="btn btn-outline-dark">Back to Dashboard</a>
    <a href="userHome.php" class="btn btn-primary">Order More</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
