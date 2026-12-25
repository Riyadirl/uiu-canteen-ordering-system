<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/upload.php';
$user = require_role(['canteen_owner', 'admin']);
$pdo = db();
$canteen = owner_canteen($pdo, $user['id']);

$foodId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM food WHERE id = ? AND canteen_id = ?');
$stmt->execute([$foodId, $canteen['id']]);
$food = $stmt->fetch();
if (!$food) {
    http_response_code(404);
    exit('Food item not found in your canteen. <a href="canteenOwnerHome.php">Back</a>');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $foodname = trim($_POST['foodname'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');

    if ($foodname === '') $errors[] = 'Food name is required.';
    if (!is_numeric($price) || (float)$price < 0) $errors[] = 'Price must be a number (0 or more).';
    if (!preg_match('/^\d+$/', $quantity)) $errors[] = 'Quantity must be a whole number.';

    $image = $food['image'];
    if (!$errors) {
        try {
            $uploaded = store_food_image($_FILES['image'] ?? []);
            if ($uploaded !== null) {
                $image = $uploaded;
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
    if (!$errors) {
        $pdo->prepare(
            'UPDATE food SET foodname = ?, image = ?, description = ?, price = ?, quantity = ?
             WHERE id = ? AND canteen_id = ?'
        )->execute([$foodname, $image, $description, (float)$price, (int)$quantity, $foodId, $canteen['id']]);
        flash('Food item updated.');
        redirect('canteenOwnerHome.php');
    }
    $food = array_merge($food, ['foodname' => $foodname, 'description' => $description,
                                'price' => $price, 'quantity' => $quantity]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Food — UIU Canteen</title>
    <link href="../assets/css/add_food.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4" style="max-width:640px">
    <h2 class="text-center">Edit Food Details</h2>
    <p class="text-center"><img src="<?= e(food_image_url($food)) ?>" alt="<?= e($food['foodname']) ?>"
        style="width:180px;height:120px;object-fit:cover;border-radius:10px"></p>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="edit_food.php?id=<?= (int)$food['id'] ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$food['id'] ?>">
        <div class="mb-3">
            <label for="foodname" class="form-label">Food Name</label>
            <input type="text" name="foodname" id="foodname" class="form-control" required value="<?= e($food['foodname']) ?>">
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Replace Image (optional, JPG/PNG/GIF/WebP, max 2 MB)</label>
            <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"><?= e($food['description']) ?></textarea>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price (tk)</label>
            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control" required value="<?= e($food['price']) ?>">
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity in Stock</label>
            <input type="number" min="0" name="quantity" id="quantity" class="form-control" required value="<?= e($food['quantity']) ?>">
        </div>
        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
