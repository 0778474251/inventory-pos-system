<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ADMIN ONLY */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'] ?? 'Admin';

/* Filters */
$filterProduct  = trim($_GET['product'] ?? '');
$filterCustomer = trim($_GET['customer'] ?? '');
$filterDateFrom = trim($_GET['date_from'] ?? '');
$filterDateTo   = trim($_GET['date_to'] ?? '');

/* SQL to fetch sale items */
$sql = "
    SELECT 
        s.id AS sale_id,
        s.customer_name,
        s.created_at,
        p.name AS product_name,
        si.qty,
        si.price AS selling_price,
        p.purchased_price
    FROM sale_items si
    JOIN sales s ON s.id = si.sale_id
    JOIN products p ON p.id = si.product_id
    WHERE 1
";

$params = [];

if ($filterProduct !== '')  { $sql .= " AND p.name LIKE ?";         $params[] = "%$filterProduct%"; }
if ($filterCustomer !== '') { $sql .= " AND s.customer_name LIKE ?"; $params[] = "%$filterCustomer%"; }
if ($filterDateFrom !== '') { $sql .= " AND s.created_at >= ?";      $params[] = $filterDateFrom." 00:00:00"; }
if ($filterDateTo !== '')   { $sql .= " AND s.created_at <= ?";      $params[] = $filterDateTo." 23:59:59"; }

$sql .= " ORDER BY s.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================== KPIs ================== */
$totalOrders  = count(array_unique(array_column($sales, 'sale_id')));
$totalItems   = array_sum(array_column($sales, 'qty'));
$totalRevenue = array_sum(array_map(fn($s)=> $s['selling_price'] * $s['qty'], $sales));
$totalCost    = array_sum(array_map(fn($s)=> $s['purchased_price'] * $s['qty'], $sales));
$totalProfit  = $totalRevenue - $totalCost;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profit Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f3f4f6;font-family:'Inter',sans-serif;}
.sidebar{width:220px;height:100vh;position:fixed;background:#1f2937;padding-top:70px;}
.sidebar a{display:block;padding:14px 18px;color:#e5e7eb;text-decoration:none;font-size:14px;}
.sidebar a.active,.sidebar a:hover{background:#3b82f6;color:#fff;}
.topnav{height:60px;position:fixed;left:220px;right:0;background:#fff;border-bottom:1px solid #e5e7eb;display:flex;justify-content:flex-end;align-items:center;padding:0 25px;z-index:1000;}
.content{margin-left:220px;margin-top:80px;padding:25px;}
.card{border-radius:14px;box-shadow:0 6px 18px rgba(0,0,0,.06);border:none;margin-bottom:20px;text-align:center;}
.kpi{font-size:22px;font-weight:700;}
.table th,.table td{border:1px solid #d1d5db;}
.table-striped>tbody>tr:nth-of-type(odd){background-color:#f9fafb;}
.badge-profit{background:#10b981;color:#fff;}
.badge-loss{background:#ef4444;color:#fff;}
.profit-title{background:#3b82f6;color:#fff;padding:12px 20px;border-radius:8px 8px 0 0;margin-bottom:20px;}
@media(max-width:992px){.sidebar{display:none;}.topnav{left:0;}.content{margin-left:0;}}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
<a href="dashboard.php">Dashboard</a>
<a href="profit_report.php" class="active">Profit Report</a>
<a href="../auth/logout.php">Logout</a>
</div>

<!-- Topnav -->
<div class="topnav">
<div>Welcome, <strong><?= htmlspecialchars($name) ?></strong></div>
</div>

<div class="content">

<!-- Profit Report Title Ribbon -->
<div class="profit-title">
<h4 class="mb-0">📊 Profit Report</h4>
</div>

<!-- KPI Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-2"><div class="card p-4"><div>Total Orders</div><div class="kpi"><?= $totalOrders ?></div></div></div>
    <div class="col-md-2"><div class="card p-4"><div>Items Sold</div><div class="kpi"><?= $totalItems ?></div></div></div>
    <div class="col-md-2"><div class="card p-4"><div>Total Revenue</div><div class="kpi">$<?= number_format($totalRevenue,2) ?></div></div></div>
    <div class="col-md-2"><div class="card p-4"><div>Total Cost</div><div class="kpi">$<?= number_format($totalCost,2) ?></div></div></div>
    <div class="col-md-2"><div class="card p-4"><div>Total Profit</div><div class="kpi"><?= $totalProfit>=0?'<span class="badge-profit">$'.number_format($totalProfit,2).'</span>':'<span class="badge-loss">$'.number_format($totalProfit,2).'</span>' ?></div></div></div>
</div>

<!-- Filters -->
<div class="card p-4 mb-4">
<form method="GET" class="row g-3">
    <div class="col-md-3"><label>Product</label><input type="text" name="product" value="<?= htmlspecialchars($filterProduct) ?>" class="form-control"></div>
    <div class="col-md-3"><label>Customer</label><input type="text" name="customer" value="<?= htmlspecialchars($filterCustomer) ?>" class="form-control"></div>
    <div class="col-md-2"><label>From</label><input type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>" class="form-control"></div>
    <div class="col-md-2"><label>To</label><input type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
</form>
</div>

<!-- Sales Table -->
<div class="card p-4">
<table class="table table-striped table-bordered">
<thead class="table-light">
<tr>
    <th>Date</th><th>Sale ID</th><th>Customer</th><th>Product</th>
    <th>Qty</th><th>Selling</th><th>Cost</th><th>Total Profit</th>
</tr>
</thead>
<tbody>
<?php 
$totalQty = 0;
$totalRev = 0;
$totalCst = 0;
$totalPrf = 0;

foreach($sales as $s): 
    $itemRevenue = $s['selling_price'] * $s['qty'];
    $itemCost    = $s['purchased_price'] * $s['qty'];
    $itemProfit  = $itemRevenue - $itemCost;

    $totalQty += $s['qty'];
    $totalRev += $itemRevenue;
    $totalCst += $itemCost;
    $totalPrf += $itemProfit;
?>
<tr>
    <td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
    <td>#<?= $s['sale_id'] ?></td>
    <td><?= htmlspecialchars($s['customer_name']) ?></td>
    <td><?= htmlspecialchars($s['product_name']) ?></td>
    <td><?= $s['qty'] ?></td>
    <td>$<?= number_format($itemRevenue,2) ?></td>
    <td>$<?= number_format($itemCost,2) ?></td>
    <td><?= $itemProfit>=0?'<span class="badge-profit">$'.number_format($itemProfit,2).'</span>':'<span class="badge-loss">$'.number_format($itemProfit,2).'</span>' ?></td>
</tr>
<?php endforeach; ?>
<!-- Total Row -->
<tr class="table-light fw-bold">
    <td colspan="4" class="text-end">TOTAL</td>
    <td><?= $totalQty ?></td>
    <td>$<?= number_format($totalRev,2) ?></td>
    <td>$<?= number_format($totalCst,2) ?></td>
    <td><?= $totalPrf>=0?'<span class="badge-profit">$'.number_format($totalPrf,2).'</span>':'<span class="badge-loss">$'.number_format($totalPrf,2).'</span>' ?></td>
</tr>
</tbody>
</table>
</div>

</div>
</body>
</html>
