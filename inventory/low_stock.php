<?php
require "../config/db.php";

/* ================= SESSION SAFETY ================= */
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= ACCESS CONTROL ================= */
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['inventory','admin'])) {
    http_response_code(403);
    exit("Access denied");
}

$name = $_SESSION['user']['name'] ?? 'Inventory User';

/* ================= FETCH LOW STOCK ================= */
$alerts = $conn->query("
    SELECT id, name, quantity, reorder_level
    FROM products
    WHERE quantity <= reorder_level
    ORDER BY quantity ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= FETCH SUPPLIERS ================= */
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

/* ================= CREATE PURCHASE ORDER ================= */
if (isset($_POST['create_po'])) {
    $supplier_id = intval($_POST['supplier_id']);
    if (!$supplier_id) {
        $error = "Please select a supplier.";
    } elseif (!$alerts) {
        $error = "No low stock products to create a purchase order.";
    } else {
        $conn->beginTransaction();
        $conn->prepare("INSERT INTO purchase_orders (supplier_id, status, created_at) VALUES (?, 'pending', NOW())")
             ->execute([$supplier_id]);
        $po_id = $conn->lastInsertId();

        foreach ($alerts as $product) {
            // You can adjust the quantity to order (e.g., reorder_level * 2)
            $order_qty = $product['reorder_level'] * 2 - $product['quantity'];
            if ($order_qty > 0) {
                $conn->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, qty) VALUES (?,?,?)")
                     ->execute([$po_id, $product['id'], $order_qty]);
            }
        }

        $conn->commit();
        header("Location: purchase_orders.php?msg=created");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Low Stock Alerts</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { font-family:'Inter',sans-serif; background:#f3f4f6; }
.sidebar { width:220px; height:100vh; position:fixed; background:#1f2937; padding-top:60px; }
.sidebar a { display:block; color:#fff; padding:12px 20px; text-decoration:none; margin-bottom:4px; border-radius:6px; }
.sidebar a:hover, .sidebar .active { background:#3b82f6; }
.topnav { height:60px; width:calc(100% - 220px); position:fixed; top:0; left:220px; background:#fff; display:flex; align-items:center; justify-content:space-between; padding:0 25px; border-bottom:1px solid #ddd; }
.content { margin-left:220px; margin-top:70px; padding:25px; }
.card { border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.table td, .table th { vertical-align:middle; }
@media(max-width:768px){
    .sidebar { left:-220px; position:fixed; transition:0.3s; }
    .sidebar.show { left:0; }
    .topnav { width:100%; left:0; padding:0 15px; }
    .content { margin-left:0; padding:15px; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
    <a href="products.php"><i class="fas fa-box me-2"></i> Products</a>
    <a href="suppliers.php"><i class="fas fa-truck me-2"></i> Suppliers</a>
    <a href="purchase_orders.php"><i class="fas fa-file-invoice me-2"></i> Purchase Orders</a>
    <a href="low_stock.php" class="active"><i class="fas fa-exclamation-triangle me-2"></i> Low Stock Alerts</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Top Navbar -->
<div class="topnav">
    <h5 class="m-0">Low Stock Alerts</h5>
    <div>Welcome, <b><?= htmlspecialchars($name) ?></b></div>
</div>

<!-- Content -->
<div class="content container-fluid">

    <!-- Error Message -->
    <?php if(!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Quick PO Form -->
    <?php if($alerts): ?>
    <div class="card p-3 mb-4">
        <h5>Create Purchase Order for Low Stock Products</h5>
        <form method="POST" class="row g-3 align-items-end">
            <div class="col-md-4">
                <select name="supplier_id" class="form-select" required>
                    <option value="">Select Supplier</option>
                    <?php foreach($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8">
                <button type="submit" name="create_po" class="btn btn-success"><i class="fa fa-plus-circle me-1"></i> Create PO for Low Stock</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Low Stock Table -->
    <div class="card p-3">
        <h5 class="mb-3">Products Below Reorder Level</h5>
        <?php if (!$alerts): ?>
            <div class="alert alert-success">All stock levels are healthy!</div>
        <?php else: ?>
            <div class="table-responsive">
            <table class="table table-striped table-bordered table-warning">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Current Stock</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $i => $a): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= htmlspecialchars($a['name']) ?></td>
                            <td><?= $a['quantity'] ?></td>
                            <td><?= $a['reorder_level'] ?></td>
                            <td>
                                <?php if($a['quantity'] <= 0): ?>
                                    <span class="badge bg-danger">Out of Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Low Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
