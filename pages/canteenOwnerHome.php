<?php
require __DIR__ . '/../config/config.php';
$user = require_role(['canteen_owner', 'admin']);
$pdo = db();
$canteen = owner_canteen($pdo, $user['id']);

$stmt = $pdo->prepare('SELECT * FROM food WHERE canteen_id = ? ORDER BY id');
$stmt->execute([$canteen['id']]);
$foods = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM orders o
     JOIN order_items oi ON oi.order_id = o.id
     JOIN food f ON f.id = oi.food_id
     WHERE f.canteen_id = ? AND o.status IN ('pending','preparing','ready')"
);
$stmt->execute([$canteen['id']]);
$activeOrders = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard — UIU Canteen</title>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2><?= e($canteen['canteen_name']) ?></h2>
    <p class="text-muted"><?= count($foods) ?> menu items · <?= $activeOrders ?> active order line(s)</p>
    <p>
        <a href="add_food.php" class="btn btn-success">Add Food</a>
        <a href="ownerOrders.php" class="btn btn-primary">Manage Orders</a>
    </p>
    <table class="table table-bordered align-middle">
        <thead><tr><th>Image</th><th>Name</th><th>Description</th><th>Price</th><th>Stock</th><th>Operation</th></tr></thead>
        <tbody>
        <?php foreach ($foods as $food): ?>
            <tr>
                <td><img src="<?= e(food_image_url($food)) ?>" alt="<?= e($food['foodname']) ?>" style="width:90px;height:70px;object-fit:cover;border-radius:8px"></td>
                <td><?= e($food['foodname']) ?></td>
                <td class="text-muted small"><?= e($food['description']) ?></td>
                <td><?= e(money($food['price'])) ?></td>
                <td><?= (int)$food['quantity'] ?></td>
                <td class="text-nowrap">
                    <a href="edit_food.php?id=<?= (int)$food['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                    <form method="post" action="delete_food.php" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$food['id'] ?>">
                        <button type="submit" name="delete" value="1" class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this food item?')">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$foods): ?>
            <tr><td colspan="6" class="text-center text-muted">No food items yet. <a href="add_food.php">Add your first item</a></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
