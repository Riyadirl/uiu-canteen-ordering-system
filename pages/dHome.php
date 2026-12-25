<?php
require __DIR__ . '/../config/config.php';
$user = require_role(['delivery_man', 'admin']);
$pdo = db();

/* Delivery flow: ready -> out_for_delivery (claim) -> completed. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $orderId = (int)($_POST['order_id'] ?? 0);
    if (isset($_POST['claim'])) {
        $stmt = $pdo->prepare(
            "UPDATE orders SET status = 'out_for_delivery', delivery_man_id = ?
             WHERE id = ? AND status = 'ready'"
        );
        $stmt->execute([$user['id'], $orderId]);
        flash($stmt->rowCount() === 1
            ? 'Order #' . $orderId . ' claimed — out for delivery.'
            : 'That order is no longer available to claim.',
            $stmt->rowCount() === 1 ? 'success' : 'warning');
    }
    if (isset($_POST['complete'])) {
        $stmt = $pdo->prepare(
            "UPDATE orders SET status = 'completed'
             WHERE id = ? AND status = 'out_for_delivery' AND delivery_man_id = ?"
        );
        $stmt->execute([$orderId, $user['id']]);
        flash($stmt->rowCount() === 1
            ? 'Order #' . $orderId . ' delivered. Thank you!'
            : 'Only your claimed, in-progress deliveries can be completed.',
            $stmt->rowCount() === 1 ? 'success' : 'warning');
    }
    redirect('dHome.php');
}

$stmt = $pdo->prepare(
    "SELECT o.*, u.name AS customer_name, u.phone AS customer_phone
     FROM orders o JOIN users u ON u.id = o.user_id
     WHERE o.status = 'ready'
        OR (o.status = 'out_for_delivery' AND o.delivery_man_id = ?)
     ORDER BY o.id"
);
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();
$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM orders WHERE status = 'completed' AND delivery_man_id = ?");
$stmt->execute([$user['id']]);
$completedCount = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Dashboard — UIU Canteen</title>
    <link rel="stylesheet" href="../assets/css/dHome.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2>Delivery List</h2>
    <p class="text-muted">Ready orders waiting for pickup, plus your in-progress deliveries.
       Completed by you: <strong><?= $completedCount ?></strong></p>

    <?php if (!$orders): ?>
        <p class="text-muted">No deliveries waiting right now. When a canteen marks an order
           “ready”, it will appear here.</p>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <?php $itemsStmt->execute([$order['id']]); $items = $itemsStmt->fetchAll(); ?>
        <div class="card mb-3">
            <div class="card-body">
                <h5>Order <a href="order.php?id=<?= (int)$order['id'] ?>">#<?= (int)$order['id'] ?></a>
                    <span class="badge bg-<?= $order['status'] === 'ready' ? 'primary' : 'secondary' ?>">
                        <?= e(ucwords(str_replace('_', ' ', $order['status']))) ?></span></h5>
                <p class="mb-1">
                    <strong>Deliver to:</strong> <?= e($order['location']) ?><br>
                    <strong>Customer:</strong> <?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>) ·
                    <strong>Amount:</strong> <?= e(money($order['total_price'])) ?> ·
                    <?= e(date('F j, g:i a', strtotime($order['order_date']))) ?>
                </p>
                <ul class="mb-2">
                    <?php foreach ($items as $item): ?>
                        <li><?= e($item['foodname']) ?> × <?= (int)$item['quantity'] ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($order['status'] === 'ready'): ?>
                <form method="post" action="dHome.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <button type="submit" name="claim" value="1" class="btn btn-primary">Pick Up &amp; Deliver</button>
                </form>
                <?php else: ?>
                <form method="post" action="dHome.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <button type="submit" name="complete" value="1" class="btn btn-success"
                            onclick="return confirm('Mark this delivery complete?')">Delivery Complete</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
