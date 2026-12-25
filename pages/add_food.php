<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/upload.php';
$user = require_role(['canteen_owner', 'admin']);
$pdo = db();
$canteen = owner_canteen($pdo, $user['id']);
$errors = [];
$values = ['foodname' => '', 'description' => '', 'price' => '', 'quantity' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($values) as $field) {
        $values[$field] = trim($_POST[$field] ?? '');
    }
    if ($values['foodname'] === '') $errors[] = 'Food name is required.';
    if (!is_numeric($values['price']) || (float)$values['price'] < 0) $errors[] = 'Price must be a number (0 or more).';
    if (!preg_match('/^\d+$/', $values['quantity'])) $errors[] = 'Quantity must be a whole number.';

    $image = '';
    if (!$errors) {
        try {
            $image = store_food_image($_FILES['image'] ?? []) ?? '';
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
    if (!$errors) {
        $pdo->prepare(
            'INSERT INTO food (foodname, image, description, price, quantity, canteen_id) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$values['foodname'], $image, $values['description'],
                    (float)$values['price'], (int)$values['quantity'], $canteen['id']]);
        flash('Food item added successfully.');
        redirect('canteenOwnerHome.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Food — UIU Canteen</title>
    <link href="../assets/css/add_food.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4" style="max-width:640px">
    <h2 class="text-center">Add New Food Item</h2>
    <p class="text-muted text-center">For <?= e($canteen['canteen_name']) ?></p>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="add_food.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="foodname" class="form-label">Food Name</label>
            <input type="text" name="foodname" id="foodname" class="form-control" required value="<?= e($values['foodname']) ?>">
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Food Image (JPG/PNG/GIF/WebP, max 2 MB, optional)</label>
            <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"><?= e($values['description']) ?></textarea>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price (tk)</label>
            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control" required value="<?= e($values['price']) ?>">
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity in Stock</label>
            <input type="number" min="0" name="quantity" id="quantity" class="form-control" required value="<?= e($values['quantity']) ?>">
        </div>
        <button type="submit" class="btn btn-primary w-100">Add Food</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
