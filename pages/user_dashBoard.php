<?php
require __DIR__ . '/../config/config.php';
$user = require_role(['for_order', 'admin']);
$pdo = db();

/* Student can cancel a still-pending order (stock is restored). */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    csrf_check();
    $orderId = (int)$_POST['order_id'];
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stmt->execute([$orderId, $user['id']]);
    $order = $stmt->fetch();
    if ($order && $order['status'] === 'pending') {
        $pdo->beginTransaction();
        $items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $restore = $pdo->prepare('UPDATE food SET quantity = quantity + ? WHERE id = ?');
        foreach ($items->fetchAll() as $item) {
            if ($item['food_id']) {
                $restore->execute([(int)$item['quantity'], (int)$item['food_id']]);
            }
        }
        $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$orderId]);
        $pdo->commit();
        flash('Order #' . $orderId . ' cancelled and stock restored.');
    } else {
        flash('Only pending orders can be cancelled.', 'warning');
    }
    redirect('user_dashBoard.php');
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();
$badge = ['pending' => 'warning', 'preparing' => 'info', 'ready' => 'primary',
          'out_for_delivery' => 'secondary', 'completed' => 'success', 'cancelled' => 'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — UIU Canteen</title>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2>Your Order History</h2>
    <?php if (!$orders): ?>
        <p class="text-muted">You have not placed any orders yet. <a href="userHome.php">Browse the menu</a></p>
    <?php else: ?>
    <table class="table table-bordered text-center align-middle">
        <thead><tr><th>Order</th><th>Date</th><th>Location</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><a href="order.php?id=<?= (int)$order['id'] ?>">#<?= (int)$order['id'] ?></a></td>
                <td><?= e(date('F j, Y, g:i a', strtotime($order['order_date']))) ?></td>
                <td><?= e($order['location']) ?></td>
                <td><?= e(money($order['total_price'])) ?></td>
                <td><span class="badge bg-<?= e($badge[$order['status']] ?? 'secondary') ?>">
                    <?= e(ucwords(str_replace('_', ' ', $order['status']))) ?></span></td>
                <td>
                    <?php if ($order['status'] === 'pending'): ?>
                    <form method="post" action="user_dashBoard.php" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <button type="submit" name="cancel" value="1" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Cancel this order?')">Cancel</button>
                    </form>
                    <?php endif; ?>
                    <a href="order.php?id=<?= (int)$order['id'] ?>" class="btn btn-outline-primary btn-sm">Details</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
