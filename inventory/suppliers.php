<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'inventory') {
    exit("Access denied");
}

$name = $_SESSION['user']['name'] ?? 'Inventory';

// Add supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("
        INSERT INTO suppliers (name, phone, email, created_at)
        VALUES (?,?,?,NOW())
    ");
    $stmt->execute([
        trim($_POST['name']),
        trim($_POST['phone']),
        trim($_POST['email'])
    ]);
    header("Location: suppliers.php");
    exit;
}

// Fetch suppliers
$suppliers = $conn->query("
    SELECT * FROM suppliers
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Suppliers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body { background:#f3f4f6; font-family:Inter,sans-serif; }
.sidebar {
    width:220px; height:100vh; position:fixed;
    background:#1f2937; padding-top:60px;
}
.sidebar a {
    color:#fff; display:block; padding:12px 20px;
    text-decoration:none; border-radius:8px; margin-bottom:4px;
}
.sidebar a:hover, .sidebar .active { background:#3b82f6; }

.topnav {
    height:60px; position:fixed; left:220px;
    width:calc(100% - 220px); background:#fff;
    display:flex; align-items:center; justify-content:space-between;
    padding:0 25px; border-bottom:1px solid #ddd;
}

.content { margin-left:220px; margin-top:80px; padding:20px; }
.card { border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,.08); }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-gauge me-2"></i>Dashboard</a>
    <a href="products.php"><i class="fa fa-box me-2"></i>Products</a>
    <a href="purchase_orders.php"><i class="fa fa-file-invoice me-2"></i>Purchase Orders</a>
    <a href="suppliers.php" class="active"><i class="fa fa-users me-2"></i>Suppliers</a>
    <a href="../auth/logout.php"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
</div>

<!-- Top Nav -->
<div class="topnav">
    <h5 class="m-0">Suppliers</h5>
    <div>Welcome, <b><?= htmlspecialchars($name) ?></b></div>
</div>

<!-- Content -->
<div class="content container-fluid">

<!-- Add Supplier -->
<div class="card mb-4 p-4">
<h5 class="mb-3"><i class="fa fa-user-plus me-2"></i>Add Supplier</h5>

<form method="POST" class="row g-3">
<div class="col-md-4">
<label class="form-label">Supplier Name</label>
<input name="name" class="form-control" required>
</div>

<div class="col-md-4">
<label class="form-label">Phone</label>
<input name="phone" class="form-control">
</div>

<div class="col-md-4">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-control">
</div>

<div class="col-12">
<button class="btn btn-success">
    <i class="fa fa-save me-1"></i> Save Supplier
</button>
</div>
</form>
</div>

<!-- Suppliers Table -->
<div class="card p-4">
<h5 class="mb-3"><i class="fa fa-list me-2"></i>Suppliers List</h5>

<table class="table table-hover align-middle">
<thead class="table-light">
<tr>
<th>#</th>
<th>Name</th>
<th>Phone</th>
<th>Email</th>
</tr>
</thead>
<tbody>
<?php foreach ($suppliers as $i => $s): ?>
<tr>
<td><?= $i + 1 ?></td>
<td><?= htmlspecialchars($s['name']) ?></td>
<td><?= htmlspecialchars($s['phone'] ?? '-') ?></td>
<td><?= htmlspecialchars($s['email'] ?? '-') ?></td>
</tr>
<?php endforeach; ?>

<?php if (!$suppliers): ?>
<tr>
<td colspan="4" class="text-center text-muted">No suppliers added yet</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
