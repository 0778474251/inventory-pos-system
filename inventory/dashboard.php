<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

$allowed_roles = ['admin','inventory'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    exit("Access denied");
}

$name = $_SESSION['user']['name'] ?? 'Inventory User';

// ===================
// Fetch Dashboard Stats
// ===================
$total_products = $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$low_stock = $conn->query("SELECT COUNT(*) FROM products WHERE quantity <= reorder_level")->fetchColumn();
$total_suppliers = $conn->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$total_pos = $conn->query("SELECT COUNT(*) FROM purchase_orders")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inventory Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { background:#f3f4f6; font-family:'Inter',sans-serif; margin:0; }
.sidebar { width:220px; height:100vh; position:fixed; background:#1f2937; padding-top:60px; }
.sidebar a { color:#fff; display:block; padding:12px 20px; text-decoration:none; margin-bottom:4px; border-radius:8px; }
.sidebar a:hover, .sidebar .active { background:#3b82f6; }
.topnav { height:60px; width:calc(100% - 220px); position:fixed; left:220px; background:#fff; display:flex; justify-content:space-between; align-items:center; padding:0 25px; border-bottom:1px solid #ddd; z-index:1000; }
.content { margin-left:220px; margin-top:70px; padding:20px; }
.card { border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,.08); text-align:center; padding:20px; transition:0.3s; }
.card:hover { transform:translateY(-5px); box-shadow:0 8px 20px rgba(0,0,0,.15); }
.card i { font-size:36px; margin-bottom:10px; }
@media(max-width:768px){ .sidebar{ display:none; } .topnav{ width:100%; left:0; padding:0 15px; } .content{ margin-left:0; } }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
    <a href="products.php"><i class="fas fa-box me-2"></i>Products</a>
    <a href="purchase_orders.php"><i class="fas fa-file-invoice me-2"></i>Purchase Orders</a>
    <a href="receive_po.php"><i class="fas fa-truck me-2"></i>Receive Orders</a>
    <a href="low_stock.php"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alerts</a>
    <a href="suppliers.php"><i class="fas fa-users me-2"></i>Suppliers</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
</div>

<!-- Top Navbar -->
<div class="topnav">
    <h5 class="m-0">Inventory Dashboard</h5>
    <div>Welcome, <b><?= htmlspecialchars($name) ?></b></div>
</div>

<!-- Content -->
<div class="content container-fluid">
    <div class="row g-4">

        <!-- Total Products -->
        <div class="col-md-3">
            <a href="products.php" style="text-decoration:none;">
                <div class="card bg-white">
                    <i class="fas fa-box text-primary"></i>
                    <h6>Total Products</h6>
                    <h3><?= $total_products ?></h3>
                </div>
            </a>
        </div>

        <!-- Low Stock -->
        <div class="col-md-3">
            <a href="low_stock.php" style="text-decoration:none;">
                <div class="card bg-white">
                    <i class="fas fa-exclamation-triangle text-warning"></i>
                    <h6>Low Stock Items</h6>
                    <h3><?= $low_stock ?></h3>
                </div>
            </a>
        </div>

        <!-- Suppliers -->
        <div class="col-md-3">
            <a href="suppliers.php" style="text-decoration:none;">
                <div class="card bg-white">
                    <i class="fas fa-users text-success"></i>
                    <h6>Total Suppliers</h6>
                    <h3><?= $total_suppliers ?></h3>
                </div>
            </a>
        </div>

        <!-- Purchase Orders -->
        <div class="col-md-3">
            <a href="purchase_orders.php" style="text-decoration:none;">
                <div class="card bg-white">
                    <i class="fas fa-file-invoice text-danger"></i>
                    <h6>Purchase Orders</h6>
                    <h3><?= $total_pos ?></h3>
                </div>
            </a>
        </div>

    </div>

    <!-- Quick Links -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card p-4">
                <h5>Quick Actions</h5>
                <div class="d-flex flex-wrap gap-3 mt-3">
                    <a href="products.php" class="btn btn-primary"><i class="fas fa-box me-1"></i> Manage Products</a>
                    <a href="purchase_orders.php" class="btn btn-success"><i class="fas fa-file-invoice me-1"></i> Create PO</a>
                    <a href="receive_po.php" class="btn btn-warning text-dark"><i class="fas fa-truck me-1"></i> Receive Orders</a>
                    <a href="low_stock.php" class="btn btn-danger"><i class="fas fa-exclamation-triangle me-1"></i> Low Stock Alerts</a>
                    <a href="suppliers.php" class="btn btn-info text-dark"><i class="fas fa-users me-1"></i> Manage Suppliers</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
