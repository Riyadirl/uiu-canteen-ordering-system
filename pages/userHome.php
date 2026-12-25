<?php
require __DIR__ . '/../config/config.php';
$pdo = db();

/* Add to cart — works for guests too; login is only needed at checkout. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cbtn'])) {
    csrf_check();
    $foodId = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM food WHERE id = ?');
    $stmt->execute([$foodId]);
    $food = $stmt->fetch();
    if ($food && (int)$food['quantity'] > 0) {
        $current = $_SESSION['cart'][$foodId]['quantity'] ?? 0;
        $_SESSION['cart'][$foodId] = [
            'foodname' => $food['foodname'],
            'price' => (float)$food['price'],
            'canteen_id' => (int)$food['canteen_id'],
            'image' => $food['image'],
            'quantity' => min($current + 1, (int)$food['quantity']),
        ];
        flash($food['foodname'] . ' added to cart.');
    } else {
        flash('That item is sold out.', 'warning');
    }
    redirect('userHome.php');
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT f.*, c.canteen_name FROM food f JOIN canteen c ON c.id = f.canteen_id
         WHERE f.foodname LIKE ? OR f.description LIKE ? ORDER BY f.foodname'
    );
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like]);
    $foods = $stmt->fetchAll();
} else {
    $foods = $pdo->query(
        'SELECT f.*, c.canteen_name FROM food f JOIN canteen c ON c.id = f.canteen_id ORDER BY f.id'
    )->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu — UIU Canteen</title>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2 class="text-center">Canteen Menu</h2>
    <p class="text-center text-muted">Browse freely — no login needed. Log in (or use a demo account) only when you check out.</p>
    <form method="get" class="row justify-content-center mb-4">
        <div class="col-md-6 d-flex gap-2">
            <input type="search" name="q" class="form-control" placeholder="Search food…" value="<?= e($search) ?>">
            <button class="btn btn-dark" type="submit">Search</button>
            <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="userHome.php">Clear</a><?php endif; ?>
        </div>
    </form>

    <?php if (!$foods): ?>
        <p class="text-center text-muted">No food items found<?= $search ? ' for “' . e($search) . '”' : '' ?>.</p>
    <?php endif; ?>

    <div class="row">
        <?php foreach ($foods as $food): ?>
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="card h-100 shadow-sm">
                <img src="<?= e(food_image_url($food)) ?>" class="card-img-top" alt="<?= e($food['foodname']) ?>"
                     style="height:150px;object-fit:cover">
                <div class="card-body">
                    <h5 class="card-title"><?= e($food['foodname']) ?></h5>
                    <p class="card-text text-muted small"><?= e($food['description']) ?></p>
                    <p class="mb-2"><strong><?= e(money($food['price'])) ?></strong>
                        <span class="text-muted small">· <?= e($food['canteen_name']) ?> · <?= (int)$food['quantity'] ?> available</span></p>
                    <form method="post" action="userHome.php" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$food['id'] ?>">
                        <button type="submit" name="cbtn" value="1" class="btn btn-primary btn-sm"
                            <?= (int)$food['quantity'] <= 0 ? 'disabled' : '' ?>>
                            <?= (int)$food['quantity'] <= 0 ? 'Sold Out' : 'Add to Cart' ?>
                        </button>
                    </form>
                    <a href="cart.php" class="btn btn-outline-secondary btn-sm">View Cart</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
