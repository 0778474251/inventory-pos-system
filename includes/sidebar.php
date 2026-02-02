<?php
$role = $_SESSION['user']['role'] ?? '';
$base = "/inventory-system"; // root path of your project
?>

<div class="sidebar" style="width:220px; position:fixed; height:100vh; background:#1f2937; padding-top:60px;">
    <?php if ($role === 'admin'): ?>
        <a href="<?= $base ?>/admin/dashboard.php" class="text-white d-block p-3">Dashboard</a>
        <a href="<?= $base ?>/admin/users.php" class="text-white d-block p-3">Users</a>
        <a href="<?= $base ?>/admin/products.php" class="text-white d-block p-3">Products</a>
    <?php elseif ($role === 'inventory'): ?>
        <a href="<?= $base ?>/inventory/dashboard.php" class="text-white d-block p-3">Dashboard</a>
        <a href="<?= $base ?>/inventory/products.php" class="text-white d-block p-3">Products</a>
    <?php elseif ($role === 'sales'): ?>
        <a href="<?= $base ?>/sales/dashboard.php" class="text-white d-block p-3">Dashboard</a>
        <a href="<?= $base ?>/sales/pos.php" class="text-white d-block p-3">POS</a>
        <a href="<?= $base ?>/sales/orders.php" class="text-white d-block p-3">Orders</a>
        <a href="<?= $base ?>/sales/receipt.php" class="text-white d-block p-3">Receipt</a> <!-- Added link -->
    <?php elseif ($role === 'accountant'): ?>
        <a href="<?= $base ?>/accountant/dashboard.php" class="text-white d-block p-3">Dashboard</a>
        <a href="<?= $base ?>/accountant/reports.php" class="text-white d-block p-3">Reports</a>
    <?php endif; ?>
    <a href="<?= $base ?>/auth/logout.php" class="text-white d-block p-3">Logout</a>
</div>
