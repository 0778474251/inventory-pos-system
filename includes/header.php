<?php
$role = $_SESSION['user']['role'] ?? '';
$dashboardLink = match($role) {
    'admin' => '../admin/dashboard.php',
    'inventory' => '../inventory/dashboard.php',
    'sales' => '../sales/pos.php',
    'accountant' => '../accountant/dashboard.php',
    default => '../index.php'
};
?>

<div class="topnav" style="height:60px; background:#fff; border-bottom:1px solid #e5e7eb; padding:0 25px; display:flex; align-items:center; justify-content:space-between; position:fixed; width:calc(100% - 220px); left:220px;">
    <h4>Inventory System</h4>
    <div>
        <a href="<?= $dashboardLink ?>">Dashboard</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>
