<?php
require __DIR__ . '/../config/config.php';
$user = require_role(['canteen_owner', 'admin']);
$pdo = db();
$canteen = owner_canteen($pdo, $user['id']);

/* Owner moves orders pending -> preparing -> ready (or cancels pending). */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $next = $_POST['next_status'] ?? '';
    $allowed = ['preparing' => 'pending', 'ready' => 'preparing', 'cancelled' => 'pending'];
    if (isset($allowed[$next])) {
        // Order must contain at least one item from this canteen.
        $stmt = $pdo->prepare(
            'SELECT o.status FROM orders o
             JOIN order_items oi ON oi.order_id = o.id
             JOIN food f ON f.id = oi.food_id
             WHERE o.id = ? AND f.canteen_id = ? LIMIT 1'
        );
        $stmt->execute([$orderId, $canteen['id']]);
        $status = $stmt->fetchColumn();
        if ($status === $allowed[$next]) {
            if ($next === 'cancelled') {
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
            } else {
                $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$next, $orderId]);
            }
            flash('Order #' . $orderId . ' is now ' . $next . '.');
        } else {
            flash('That order cannot move to ' . $next . ' from its current status.', 'warning');
        }
    }
    redirect('ownerOrders.php');
}

$stmt = $pdo->prepare(
    'SELECT DISTINCT o.*, u.name AS customer_name, u.phone AS customer_phone
     FROM orders o
     JOIN users u ON u.id = o.user_id
     JOIN order_items oi ON oi.order_id = o.id
     JOIN food f ON f.id = oi.food_id
     WHERE f.canteen_id = ?
     ORDER BY o.id DESC'
);
$stmt->execute([$canteen['id']]);
$orders = $stmt->fetchAll();
$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Canteen Orders — UIU Canteen</title>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2>Orders for <?= e($canteen['canteen_name']) ?></h2>
    <?php if (!$orders): ?><p class="text-muted">No orders yet.</p><?php endif; ?>
    <?php foreach ($orders as $order): ?>
        <?php $itemsStmt->execute([$order['id']]); $items = $itemsStmt->fetchAll(); ?>
        <div class="card mb-3">
            <div class="card-body">
                <h5>Order <a href="order.php?id=<?= (int)$order['id'] ?>">#<?= (int)$order['id'] ?></a>
                    <span class="badge bg-secondary"><?= e(ucwords(str_replace('_', ' ', $order['status']))) ?></span></h5>
                <p class="mb-1"><?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>) ·
                    <?= e($order['location']) ?> · <?= e(date('F j, g:i a', strtotime($order['order_date']))) ?> ·
                    <strong><?= e(money($order['total_price'])) ?></strong></p>
                <ul class="mb-2">
                    <?php foreach ($items as $item): ?>
                        <li><?= e($item['foodname']) ?> × <?= (int)$item['quantity'] ?> — <?= e(money($item['price'] * $item['quantity'])) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php
                $actions = [];
                if ($order['status'] === 'pending') $actions = ['preparing' => 'Start Preparing', 'cancelled' => 'Cancel Order'];
                if ($order['status'] === 'preparing') $actions = ['ready' => 'Mark Ready for Delivery'];
                foreach ($actions as $next => $label):
                ?>
                <form method="post" action="ownerOrders.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <input type="hidden" name="next_status" value="<?= e($next) ?>">
                    <button type="submit" class="btn btn-sm <?= $next === 'cancelled' ? 'btn-outline-danger' : 'btn-primary' ?>">
                        <?= e($label) ?></button>
                </form>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
