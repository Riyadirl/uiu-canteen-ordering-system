<?php require __DIR__ . '/../config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — UIU Canteen Ordering System</title>
    <style>
        .about-title { color: chocolate; font-size: 2.5rem; font-weight: bold; }
        .about-description { font-size: 1.15rem; line-height: 1.6; }
        .contact-section { background-color: #f1f1f1; padding: 2rem; border-radius: .5rem; }
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-5">
    <h1 class="about-title">About Us</h1>
    <p class="about-description">
        Welcome to the UIU Canteen Ordering System — a platform that streamlines food ordering
        and delivery within United International University. Students browse canteen menus, build
        a cart and track their order; canteen owners manage food items, stock and incoming
        orders; delivery staff see ready orders and complete deliveries; and admins oversee
        users, menu and orders from one dashboard.
    </p>
    <p class="about-description">
        Our mission is a seamless canteen experience: less time queueing, clearer order status,
        and a menu that is always up to date.
    </p>
    <p>
        <a href="userHome.php" class="btn btn-primary">Browse the Menu</a>
        <?php if (!current_user()): ?>
            <a href="register.php" class="btn btn-warning">Create an Account</a>
        <?php endif; ?>
    </p>
    <div class="contact-section mt-4">
        <h2>Contact</h2>
        <p class="mb-0">UIU Campus, Madani Avenue, Dhaka, Bangladesh</p>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
