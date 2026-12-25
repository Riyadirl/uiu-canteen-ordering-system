<?php
require __DIR__ . '/config/config.php';
$pdo = db();
$foods = $pdo->query(
    'SELECT f.*, c.canteen_name FROM food f JOIN canteen c ON c.id = f.canteen_id ORDER BY f.id LIMIT 8'
)->fetchAll();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU Canteen Ordering System</title>
    <link rel="stylesheet" href="./assets/css/landing.css">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>

<div class="bg" style="min-height:52vh;display:flex;align-items:center;justify-content:center;text-align:center;color:#fff">
    <div class="content px-3">
        <h1>UIU Canteen Ordering System</h1>
        <p class="vision">Seamless canteen experience — browse the menu, order, and track delivery on campus.</p>
        <p>
            <a href="./pages/userHome.php" class="btn btn-light btn-lg me-2">Browse Full Menu</a>
            <?php if (!$user): ?>
                <a href="./pages/login.php" class="btn btn-outline-light btn-lg me-2">Login</a>
                <a href="./pages/register.php" class="btn btn-warning btn-lg">Register</a>
            <?php else: ?>
                <a href="./<?= e(role_home($user['role'])) ?>" class="btn btn-warning btn-lg">Go to My Dashboard</a>
            <?php endif; ?>
        </p>
        <?php if (DEMO_MODE && !$user): ?>
        <p class="mt-3">Just looking? Explore the whole project instantly — student, owner, admin and delivery views:</p>
        <p>
            <?php foreach (demo_accounts() as $role => $demo): ?>
                <form method="post" action="./pages/demo.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="role" value="<?= e($role) ?>">
                    <button type="submit" class="btn btn-dark btn-sm me-1 mb-1">Explore as <?= e($demo['label']) ?></button>
                </form>
            <?php endforeach; ?>
        </p>
        <?php endif; ?>
    </div>
</div>

<div class="container my-5">
    <h2 class="text-center mb-4">Today's Menu</h2>
    <div class="row">
        <?php foreach ($foods as $food): ?>
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="card h-100 shadow-sm">
                <img src="<?= e(food_image_url($food)) ?>" class="card-img-top" alt="<?= e($food['foodname']) ?>"
                     style="height:150px;object-fit:cover">
                <div class="card-body">
                    <h5 class="card-title"><?= e($food['foodname']) ?></h5>
                    <p class="card-text text-muted small"><?= e($food['description']) ?></p>
                    <p class="mb-1"><strong><?= e(money($food['price'])) ?></strong>
                        <span class="text-muted small">· <?= e($food['canteen_name']) ?> · <?= (int)$food['quantity'] ?> available</span></p>
                    <form method="post" action="./pages/userHome.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$food['id'] ?>">
                        <button type="submit" name="cbtn" value="1" class="btn btn-primary btn-sm"
                            <?= (int)$food['quantity'] <= 0 ? 'disabled' : '' ?>>
                            <?= (int)$food['quantity'] <= 0 ? 'Sold Out' : 'Add to Cart' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="text-center"><a href="./pages/userHome.php" class="btn btn-outline-dark">See Full Menu</a></p>

    <div class="row text-center mt-5">
        <div class="col-md-3"><h4>Students</h4><p>Browse, cart, checkout and track your order status.</p></div>
        <div class="col-md-3"><h4>Canteen Owners</h4><p>Manage your menu, stock and incoming orders.</p></div>
        <div class="col-md-3"><h4>Delivery</h4><p>See ready orders and mark deliveries complete.</p></div>
        <div class="col-md-3"><h4>Admin</h4><p>Overview of users, foods, orders and revenue.</p></div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
