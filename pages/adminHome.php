<?php
require __DIR__ . '/../config/config.php';
$admin = require_role(['admin']);
$pdo = db();

/* Admin actions: change a user's role, or force an order status. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['set_role'])) {
        $targetId = (int)$_POST['user_id'];
        $role = $_POST['role'] ?? '';
        if ($targetId === $admin['id']) {
            flash('You cannot change your own role.', 'warning');
        } elseif (in_array($role, ['for_order', 'canteen_owner', 'delivery_man', 'admin'], true)) {
            $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $targetId]);
            flash('User role updated to ' . $role . '.');
        }
    }
    if (isset($_POST['set_order_status'])) {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['pending', 'preparing', 'ready', 'out_for_delivery', 'completed', 'cancelled'], true)) {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')
                ->execute([$status, (int)$_POST['order_id']]);
            flash('Order status updated.');
        }
    }
    redirect('adminHome.php');
}

$stats = [
    'Users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Food items' => (int)$pdo->query('SELECT COUNT(*) FROM food')->fetchColumn(),
    'Orders' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'Revenue (completed)' => money($pdo->query(
        "SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status = 'completed'")->fetchColumn()),
    'Active orders' => (int)$pdo->query(
        "SELECT COUNT(*) FROM orders WHERE status IN ('pending','preparing','ready','out_for_delivery')")->fetchColumn(),
];
$users = $pdo->query('SELECT id, name, user_id, email, phone, role, is_demo, created_at FROM users ORDER BY id')->fetchAll();
$orders = $pdo->query(
    'SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 50'
)->fetchAll();
$foods = $pdo->query(
    'SELECT f.*, c.canteen_name FROM food f JOIN canteen c ON c.id = f.canteen_id ORDER BY f.id'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — UIU Canteen</title>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>
<div class="container my-4">
    <h2>Admin Dashboard</h2>
    <div class="row mb-4">
        <?php foreach ($stats as $label => $value): ?>
        <div class="col-md-2 col-6 mb-2">
            <div class="card text-center shadow-sm"><div class="card-body">
                <div class="fs-4 fw-bold"><?= e($value) ?></div>
                <div class="text-muted small"><?= e($label) ?></div>
            </div></div>
        </div>
        <?php endforeach; ?>
    </div>

    <h3>Users</h3>
    <table class="table table-bordered align-middle">
        <thead><tr><th>ID</th><th>Name</th><th>University ID</th><th>Email</th><th>Phone</th><th>Role</th><th>Change Role</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['name']) ?><?php if (!empty($u['is_demo'])): ?> <span class="badge bg-warning text-dark">demo</span><?php endif; ?></td>
                <td><?= e($u['user_id']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['phone']) ?></td>
                <td><?= e($u['role']) ?></td>
                <td>
                    <?php if ((int)$u['id'] !== $admin['id']): ?>
                    <form method="post" action="adminHome.php" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <select name="role" class="form-select form-select-sm">
                            <?php foreach (['for_order', 'canteen_owner', 'delivery_man', 'admin'] as $role): ?>
                                <option value="<?= e($role) ?>" <?= $u['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="set_role" value="1" class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                    <?php else: ?><span class="text-muted small">you</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3 class="mt-5">Recent Orders</h3>
    <table class="table table-bordered align-middle">
        <thead><tr><th>Order</th><th>Customer</th><th>Location</th><th>Total</th><th>Status</th><th>Set Status</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><a href="order.php?id=<?= (int)$order['id'] ?>">#<?= (int)$order['id'] ?></a></td>
                <td><?= e($order['customer_name']) ?></td>
                <td><?= e($order['location']) ?></td>
                <td><?= e(money($order['total_price'])) ?></td>
                <td><?= e(ucwords(str_replace('_', ' ', $order['status']))) ?></td>
                <td>
                    <form method="post" action="adminHome.php" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <select name="status" class="form-select form-select-sm">
                            <?php foreach (['pending', 'preparing', 'ready', 'out_for_delivery', 'completed', 'cancelled'] as $status): ?>
                                <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="set_order_status" value="1" class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="6" class="text-center text-muted">No orders yet.</td></tr><?php endif; ?>
        </tbody>
    </table>

    <h3 class="mt-5">Menu Overview</h3>
    <table class="table table-bordered align-middle">
        <thead><tr><th>Food</th><th>Canteen</th><th>Price</th><th>Stock</th></tr></thead>
        <tbody>
        <?php foreach ($foods as $food): ?>
            <tr>
                <td><?= e($food['foodname']) ?></td>
                <td><?= e($food['canteen_name']) ?></td>
                <td><?= e(money($food['price'])) ?></td>
                <td><?= (int)$food['quantity'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
