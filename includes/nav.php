<?php
/** Shared navigation. Expects config/config.php already loaded. */
$base = base_path();
$user = current_user();
$cartCount = 0;
foreach (($_SESSION['cart'] ?? []) as $item) {
    $cartCount += (int)$item['quantity'];
}
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
    body { padding-top: 56px; }
    .navbar { background-color: chocolate; transition: background-color .3s ease; }
    .navbar:hover { background-color: #cc3700; }
    .navbar-nav .nav-link:hover, .navbar-brand:hover { color: #ffd700 !important; }
    .demo-banner { background: #fff3cd; border-bottom: 1px solid #ffe69c; padding: .45rem 1rem; font-size: .9rem; }
    .demo-banner form { display: inline; }
</style>
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand text-white" href="<?= e($base) ?>index.php">UIUCOS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link text-white" href="<?= e($base) ?>pages/userHome.php">Menu</a></li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= e($base) ?>pages/cart.php">
                        Cart<?php if ($cartCount > 0): ?> <span class="badge bg-light text-dark"><?= $cartCount ?></span><?php endif; ?>
                    </a>
                </li>
                <?php if ($user): ?>
                    <li class="nav-item"><a class="nav-link text-white" href="<?= e($base . role_home($user['role'])) ?>">Dashboard</a></li>
                    <?php if ($user['role'] === 'canteen_owner'): ?>
                        <li class="nav-item"><a class="nav-link text-white" href="<?= e($base) ?>pages/add_food.php">Add Food</a></li>
                        <li class="nav-item"><a class="nav-link text-white" href="<?= e($base) ?>pages/ownerOrders.php">Orders</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link text-white" href="<?= e($base) ?>pages/profile.php">Profile</a></li>
                    <li class="nav-item"><span class="nav-link text-white-50"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</span></li>
                    <li class="nav-item">
                        <form method="post" action="<?= e($base) ?>pages/logout.php" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-link nav-link text-white" title="Logout">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link text-white" href="<?= e($base) ?>pages/aboutUs.php">About Us</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="<?= e($base) ?>pages/login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2" href="<?= e($base) ?>pages/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php if (DEMO_MODE): ?>
<div class="demo-banner text-center">
    <strong>Live demo</strong> — explore instantly, no sign-up needed (demo data resets on redeploy):
    <?php foreach (demo_accounts() as $role => $demo): ?>
        <form method="post" action="<?= e($base) ?>pages/demo.php">
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <button type="submit" class="btn btn-sm btn-outline-dark ms-1">Explore as <?= e($demo['label']) ?></button>
        </form>
    <?php endforeach; ?>
    <span class="ms-2">Real account? <a href="<?= e($base) ?>pages/login.php">Login</a> · <a href="<?= e($base) ?>pages/register.php">Register</a></span>
</div>
<?php endif; ?>
<?php if ($flash = take_flash()): ?>
<div class="container mt-3">
    <div class="alert alert-<?= e($flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'danger')) ?>">
        <?= e($flash['message']) ?>
    </div>
</div>
<?php endif; ?>
