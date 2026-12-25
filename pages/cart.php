<?php
require __DIR__ . '/../config/config.php';
$pdo = db();
$_SESSION['cart'] = $_SESSION['cart'] ?? [];

/* ---- cart mutations (POST + CSRF; the old GET remove link is gone) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['update_quantity'])) {
        $foodId = (int)$_POST['food_id'];
        $qty = (int)$_POST['quantity'];
        if ($qty <= 0) {
            unset($_SESSION['cart'][$foodId]);
        } elseif (isset($_SESSION['cart'][$foodId])) {
            $stmt = $pdo->prepare('SELECT quantity FROM food WHERE id = ?');
            $stmt->execute([$foodId]);
            $stock = (int)($stmt->fetchColumn() ?: 0);
            $_SESSION['cart'][$foodId]['quantity'] = min($qty, max($stock, 0));
            if ($qty > $stock) {
                flash('Only ' . $stock . ' available — quantity adjusted.', 'warning');
            }
        }
        redirect('cart.php');
    }

    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int)$_POST['food_id']]);
        redirect('cart.php');
    }

    if (isset($_POST['confirm_order'])) {
        $user = require_login(); // guests keep their cart, log in, then check out
        if (empty($_SESSION['cart'])) {
            flash('Your cart is empty.', 'warning');
            redirect('userHome.php');
        }
        $location = trim($_POST['location'] ?? '');
        if ($location === '') {
            flash('Please enter a delivery location on campus.', 'warning');
            redirect('cart.php');
        }

        try {
            $pdo->beginTransaction();
            $total = 0.0;
            $lines = [];
            foreach ($_SESSION['cart'] as $foodId => $item) {
                // Re-read price/stock server-side — never trust session prices.
                $stmt = $pdo->prepare('SELECT * FROM food WHERE id = ?');
                $stmt->execute([(int)$foodId]);
                $food = $stmt->fetch();
                if (!$food) {
                    throw new RuntimeException('An item in your cart no longer exists.');
                }
                $qty = (int)$item['quantity'];
                if ($qty < 1 || $qty > (int)$food['quantity']) {
                    throw new RuntimeException('Not enough stock for ' . $food['foodname'] . '.');
                }
                $total += (float)$food['price'] * $qty;
                $lines[] = [$food, $qty];
            }

            $pdo->prepare('INSERT INTO orders (user_id, total_price, status, location) VALUES (?, ?, ?, ?)')
                ->execute([$user['id'], $total, 'pending', $location]);
            $orderId = (int)$pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, food_id, foodname, price, quantity) VALUES (?, ?, ?, ?, ?)');
            $decrement = $pdo->prepare('UPDATE food SET quantity = quantity - ? WHERE id = ? AND quantity >= ?');
            foreach ($lines as [$food, $qty]) {
                $insertItem->execute([$orderId, $food['id'], $food['foodname'], $food['price'], $qty]);
                $decrement->execute([$qty, $food['id'], $qty]);
                if ($decrement->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed while ordering. Please try again.');
                }
            }
            $pdo->commit();
            unset($_SESSION['cart']);
            flash('Order #' . $orderId . ' placed successfully.');
            redirect('order.php?id=' . $orderId);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash($ex->getMessage(), 'danger');
            redirect('cart.php');
        }
    }
}

$total = 0.0;
foreach ($_SESSION['cart'] as $item) {
    $total += (float)$item['price'] * (int)$item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart — UIU Canteen</title>
    <link rel="stylesheet" href="../assets/css/cart.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2>Your Cart</h2>
    <?php if (empty($_SESSION['cart'])): ?>
        <div class="text-center my-5">
            <img src="../assets/images/icons/empty-cart.png" alt="Empty cart" style="max-width:180px">
            <p class="mt-3 text-muted">Your cart is empty.</p>
            <a href="userHome.php" class="btn btn-primary">Browse Menu</a>
        </div>
    <?php else: ?>
    <table class="table table-bordered align-middle">
        <thead><tr><th>Food</th><th>Image</th><th>Price</th><th>Quantity</th><th>Total</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($_SESSION['cart'] as $foodId => $item): ?>
            <tr>
                <td><?= e($item['foodname']) ?></td>
                <td><img src="<?= e(food_image_url($item)) ?>" alt="<?= e($item['foodname']) ?>" style="width:90px;border-radius:10px"></td>
                <td><?= e(money($item['price'])) ?></td>
                <td>
                    <form method="post" action="cart.php" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="food_id" value="<?= (int)$foodId ?>">
                        <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="0" class="form-control" style="width:80px">
                        <button type="submit" name="update_quantity" value="1" class="btn btn-outline-primary btn-sm">Update</button>
                    </form>
                </td>
                <td><?= e(money($item['price'] * $item['quantity'])) ?></td>
                <td>
                    <form method="post" action="cart.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="food_id" value="<?= (int)$foodId ?>">
                        <button type="submit" name="remove" value="1" class="btn btn-danger btn-sm">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="text-end fs-5"><strong>Total: <?= e(money($total)) ?></strong></p>

    <form method="post" action="cart.php" class="mt-4">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="location" class="form-label">Delivery location on campus</label>
            <input type="text" name="location" id="location" class="form-control"
                   placeholder="e.g. UIU Main Building, Level 3" required>
        </div>
        <?php if (current_user()): ?>
            <button type="submit" name="confirm_order" value="1" class="btn btn-success btn-lg float-end"
                    onclick="return confirm('Confirm order?')">Confirm Order</button>
        <?php else: ?>
            <p class="text-muted">Checkout needs an account — your cart is saved while you
                <a href="login.php">log in</a> or <a href="register.php">register</a>
                <?php if (DEMO_MODE): ?>, or use a one-click demo account above<?php endif; ?>.</p>
            <a href="login.php" class="btn btn-success btn-lg float-end">Login to Checkout</a>
        <?php endif; ?>
    </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
