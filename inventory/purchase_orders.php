<?php
require "../config/db.php";

/* ================= SESSION SAFETY ================= */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ================= ACCESS CONTROL ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'inventory') {
    http_response_code(403);
    exit("Access denied");
}

$name = $_SESSION['user']['name'] ?? 'Inventory User';

/* ================= FETCH DATA ================= */
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$products = $conn->query("SELECT * FROM products ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$orders = $conn->query("
    SELECT po.id, po.status, po.created_at, po.received_at, s.name AS supplier_name
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.id
    ORDER BY po.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= CREATE PURCHASE ORDER ================= */
if (isset($_POST['create_po'])) {
    $supplier_id = intval($_POST['supplier_id']);
    $conn->beginTransaction();
    $conn->prepare("INSERT INTO purchase_orders (supplier_id,status,created_at) VALUES (?, 'pending', NOW())")
         ->execute([$supplier_id]);
    $po_id = $conn->lastInsertId();

    foreach ($_POST['product_id'] as $i => $pid) {
        $qty = intval($_POST['qty'][$i]);
        if ($qty > 0) {
            $conn->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, qty) VALUES (?,?,?)")
                 ->execute([$po_id, $pid, $qty]);
        }
    }
    $conn->commit();
    header("Location: purchase_orders.php?msg=created");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Purchase Orders</title>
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
    <a href="purchase_orders.php" class="active"><i class="fas fa-file-invoice me-2"></i> Purchase Orders</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Top Navbar -->
<div class="topnav">
    <h5 class="m-0">Purchase Orders</h5>
    <div>Welcome, <b><?= htmlspecialchars($name) ?></b></div>
</div>

<!-- Content -->
<div class="content container-fluid">

    <!-- Alert Messages -->
    <?php if(isset($_GET['msg'])): ?>
        <?php if($_GET['msg']=='created'): ?>
            <div class="alert alert-success">Purchase order created successfully!</div>
        <?php elseif($_GET['msg']=='received'): ?>
            <div class="alert alert-success">Purchase order received successfully!</div>
        <?php elseif($_GET['msg']=='already_received'): ?>
            <div class="alert alert-info">This purchase order was already received.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5>Purchase Orders</h5>
        <!-- Button trigger modal -->
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createPO">
            <i class="fa fa-plus-circle me-1"></i> Create New PO
        </button>
    </div>

    <!-- Purchase Orders Table -->
    <div class="card p-3 mb-4">
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Supplier</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Received At</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($orders): ?>
                    <?php foreach($orders as $o): ?>
                    <tr>
                        <td><?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['supplier_name']) ?></td>
                        <td>
                            <?php if($o['status']=='pending'): ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php else: ?>
                                <span class="badge bg-success">Received</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $o['created_at'] ?></td>
                        <td><?= $o['received_at'] ?? '-' ?></td>
                        <td class="text-center">
                            <?php if($o['status']=='pending'): ?>
                                <a href="receive_po.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-success">
                                    <i class="fa fa-check me-1"></i> Receive
                                </a>
                            <?php else: ?>
                                <button class="btn btn-sm btn-secondary" disabled>Received</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center">No purchase orders found</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Create Purchase Order -->
<div class="modal fade" id="createPO" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Purchase Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <select name="supplier_id" class="form-select" required>
                                <option value="">Select Supplier</option>
                                <?php foreach($suppliers as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <?php foreach($products as $p): ?>
                            <div class="col-md-2 mb-2">
                                <label class="form-label"><?= htmlspecialchars($p['name']) ?></label>
                                <input type="hidden" name="product_id[]" value="<?= $p['id'] ?>">
                                <input type="number" name="qty[]" class="form-control" placeholder="Qty" min="0">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button name="create_po" class="btn btn-success"><i class="fa fa-plus-circle me-1"></i> Create Purchase Order</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
