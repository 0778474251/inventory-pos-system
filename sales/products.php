<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------- ACCESS CONTROL ---------- */
$allowed_roles = ['admin', 'inventory', 'sales'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    header("Location: ../auth/login.php");
    exit;
}

$userRole = $_SESSION['user']['role'];
$name     = $_SESSION['user']['name'] ?? 'User';

/* ---------- FETCH ALL PRODUCTS ---------- */
$stmt = $conn->prepare("
    SELECT 
        p.id,
        p.name,
        p.quantity,
        pc.name AS category,
        cur.code AS currency
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN currencies cur ON p.currency_id = cur.id
    ORDER BY p.name ASC
");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Products & Stock Alerts</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
*{box-sizing:border-box}
html,body{width:100%;overflow-x:hidden;background:#f4f6f9}

/* SIDEBAR */
.sidebar{
    width:220px;
    position:fixed;
    top:0;left:0;bottom:0;
    background:#1f2937;
    padding-top:60px;
}
.sidebar a{
    display:block;
    padding:12px 18px;
    margin:4px 10px;
    color:#fff;
    text-decoration:none;
    border-radius:6px;
    font-size:14px;
}
.sidebar a:hover,
.sidebar .active{background:#2563eb}

/* TOPBAR */
.topbar{
    height:60px;
    position:fixed;
    top:0;
    left:220px;
    right:0;
    background:#fff;
    border-bottom:1px solid #ddd;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 20px;
    z-index:1000;
}

/* CONTENT */
.content{
    margin-left:220px;
    padding:80px 20px 20px;
}

/* TABLE */
.table-responsive{overflow-x:auto}
.table{width:100%}
.table th,.table td{white-space:nowrap;font-size:14px}

/* STATUS COLORS */
.ok{color:#15803d;font-weight:600}
.low{color:#b45309;font-weight:600}
.critical{color:#b91c1c;font-weight:700}

/* MOBILE */
@media(max-width:992px){
    .sidebar{display:none}
    .topbar{left:0}
    .content{margin-left:0}
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="products.php">📦 Products</a>
    <!-- <a class="active" href="stock_alerts.php">⚠️ Stock Alerts</a> -->
    <a href="../auth/logout.php">🚪 Logout</a>
</div>

<!-- TOP BAR -->
<div class="topbar">
    <h6 class="mb-0">📦 Products & Stock Status</h6>
    <div>Welcome, <strong><?= htmlspecialchars($name) ?></strong></div>
</div>

<!-- CONTENT -->
<div class="content">

<!-- DESKTOP TABLE -->
<div class="card d-none d-md-block">
<div class="card-body">
<h6 class="mb-3">All Products</h6>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>Product</th>
    <th>Category</th>
    <th>Qty</th>
    <th>Currency</th>
    <th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach($products as $p): 
    if ($p['quantity'] <= 2) {
        $status = 'CRITICAL';
        $class  = 'critical';
    } elseif ($p['quantity'] <= 5) {
        $status = 'LOW';
        $class  = 'low';
    } else {
        $status = 'OK';
        $class  = 'ok';
    }
?>
<tr>
    <td><?= $p['id'] ?></td>
    <td><?= htmlspecialchars($p['name']) ?></td>
    <td><?= htmlspecialchars($p['category'] ?: 'N/A') ?></td>
    <td><?= $p['quantity'] ?></td>
    <td><?= htmlspecialchars($p['currency'] ?: 'N/A') ?></td>
    <td class="<?= $class ?>"><?= $status ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
</div>

<!-- MOBILE CARDS -->
<div class="d-md-none">
<?php foreach($products as $p): 
    if ($p['quantity'] <= 2) {
        $badge = 'bg-danger';
        $status = 'CRITICAL';
    } elseif ($p['quantity'] <= 5) {
        $badge = 'bg-warning text-dark';
        $status = 'LOW';
    } else {
        $badge = 'bg-success';
        $status = 'OK';
    }
?>
<div class="card p-3 mb-3">
    <h6><?= htmlspecialchars($p['name']) ?></h6>
    <small class="text-muted">ID: <?= $p['id'] ?></small>
    <hr>
    <p><strong>Category:</strong> <?= htmlspecialchars($p['category'] ?: 'N/A') ?></p>
    <p><strong>Qty:</strong> <?= $p['quantity'] ?></p>
    <p><strong>Currency:</strong> <?= htmlspecialchars($p['currency'] ?: 'N/A') ?></p>
    <span class="badge <?= $badge ?>"><?= $status ?></span>
</div>
<?php endforeach; ?>
</div>

</div>
</body>
</html>
