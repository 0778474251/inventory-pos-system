<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Only sales user allowed
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'sales') {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'];
$user_id = $_SESSION['user']['id'];

// Date filters
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// ===================
// Sales Summary
// ===================
$todayTotal = $conn->prepare("SELECT IFNULL(SUM(total),0) FROM sales WHERE user_id=? AND DATE(created_at)=CURDATE()");
$todayTotal->execute([$user_id]);
$todayTotal = $todayTotal->fetchColumn();

$monthTotal = $conn->prepare("SELECT IFNULL(SUM(total),0) FROM sales WHERE user_id=? AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())");
$monthTotal->execute([$user_id]);
$monthTotal = $monthTotal->fetchColumn();

$allTotal = $conn->prepare("SELECT IFNULL(SUM(total),0) FROM sales WHERE user_id=?");
$allTotal->execute([$user_id]);
$allTotal = $allTotal->fetchColumn();

// Additional KPIs
$todayOrders = $conn->prepare("SELECT COUNT(*) FROM sales WHERE user_id=? AND DATE(created_at)=CURDATE()");
$todayOrders->execute([$user_id]);
$todayOrders = $todayOrders->fetchColumn();

$weekOrders = $conn->prepare("SELECT COUNT(*) FROM sales WHERE user_id=? AND YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)");
$weekOrders->execute([$user_id]);
$weekOrders = $weekOrders->fetchColumn();

$monthOrders = $conn->prepare("SELECT COUNT(*) FROM sales WHERE user_id=? AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())");
$monthOrders->execute([$user_id]);
$monthOrders = $monthOrders->fetchColumn();

// ===================
// Recent Sales
// ===================
$stmtSales = $conn->prepare("
    SELECT id, total, created_at
    FROM sales
    WHERE user_id=? AND DATE(created_at) BETWEEN ? AND ?
    ORDER BY created_at DESC
    LIMIT 20
");
$stmtSales->execute([$user_id, $from, $to]);
$sales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Sales Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
/* Base */
body, html { margin:0; padding:0; font-family:'Inter',sans-serif; background:#f0f2f5; height:100%; }
h4,h5 { margin:0; font-weight:600; }
a { text-decoration:none; }

/* Sidebar */
.sidebar { position:fixed; left:0; top:0; width:220px; height:100%; background:#1f2937; padding-top:60px; overflow-y:auto; transition:.3s; z-index:1000; }
.sidebar a { display:block; color:#e5e7eb; padding:12px 20px; margin:5px 10px; border-radius:8px; transition:.2s; }
.sidebar a:hover, .sidebar a.active { background:#3b82f6; color:#fff; }
.sidebar i { margin-right:10px; }

/* Topnav */
.topnav { position:fixed; top:0; left:220px; right:0; height:60px; background:#fff; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; padding:0 25px; z-index:1001; }
.topnav h4 { color:#111827; }
.topnav div { display:flex; align-items:center; gap:15px; }

/* Content */
.content { margin-left:220px; margin-top:70px; padding:25px; min-height:calc(100vh - 70px); display:flex; flex-direction:column; gap:25px; }

/* KPI Cards */
.kpi-cards { display:flex; flex-wrap:wrap; gap:20px; }
.kpi-card { flex:1 1 200px; background:#fff; border-radius:12px; padding:20px; display:flex; align-items:center; gap:15px; box-shadow:0 6px 20px rgba(0,0,0,0.05); transition:.3s; cursor:pointer; }
.kpi-card:hover { box-shadow:0 8px 25px rgba(0,0,0,0.1); }
.kpi-card .icon { width:50px; height:50px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:20px; }
.bg-blue{ background:#3b82f6; }
.bg-green{ background:#10b981; }
.bg-purple{ background:#8b5cf6; }
.bg-yellow{ background:#facc15; }

/* Filter Card */
.filter-card { background:#fff; border-radius:12px; padding:20px; box-shadow:0 4px 15px rgba(0,0,0,0.05); }

/* Sales Table */
.table thead th { background:#3b82f6; color:#fff; font-weight:600; font-size:14px; }
.table td { font-size:13px; }
.table-striped tbody tr:nth-of-type(odd){ background-color:#f9fafb; }

/* Responsive */
@media(max-width:768px){
    .sidebar{ left:-220px; }
    .sidebar.show{ left:0; }
    .topnav{ left:0; width:100%; padding:0 15px; }
    .content{ margin-left:0; padding:15px; }
    .kpi-cards{ flex-direction:column; }
    .kpi-card{ max-width:100%; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <a href="pos.php"><i class="fas fa-cash-register"></i> POS</a>
    <a href="report.php" class="active"><i class="fas fa-chart-line"></i> My Sales</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- Topnav -->
<div class="topnav">
    <button class="btn btn-light d-md-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
    <h4>My Sales Dashboard</h4>
    <div>Welcome, <strong><?= htmlspecialchars($name) ?></strong></div>
</div>

<!-- Content -->
<div class="content">

    <!-- KPI Cards -->
    <div class="kpi-cards">
        <div class="kpi-card">
            <div class="icon bg-blue"><i class="fas fa-calendar-day"></i></div>
            <div>
                <small>Today Orders</small>
                <h5><?= $todayOrders ?></h5>
            </div>
        </div>
        <div class="kpi-card">
            <div class="icon bg-green"><i class="fas fa-calendar-week"></i></div>
            <div>
                <small>This Week Orders</small>
                <h5><?= $weekOrders ?></h5>
            </div>
        </div>
        <div class="kpi-card">
            <div class="icon bg-yellow"><i class="fas fa-calendar-alt"></i></div>
            <div>
                <small>This Month Orders</small>
                <h5><?= $monthOrders ?></h5>
            </div>
        </div>
        <div class="kpi-card">
            <div class="icon bg-purple"><i class="fas fa-dollar-sign"></i></div>
            <div>
                <small>Today Revenue</small>
                <h5>$<?= number_format($todayTotal,2) ?></h5>
            </div>
        </div>
        <div class="kpi-card">
            <div class="icon bg-green"><i class="fas fa-wallet"></i></div>
            <div>
                <small>This Month Revenue</small>
                <h5>$<?= number_format($monthTotal,2) ?></h5>
            </div>
        </div>
        <div class="kpi-card">
            <div class="icon bg-purple"><i class="fas fa-coins"></i></div>
            <div>
                <small>All Time Revenue</small>
                <h5>$<?= number_format($allTotal,2) ?></h5>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filter-card">
        <form class="row g-3" method="get">
            <div class="col-md-3 col-sm-6">
                <label>From</label>
                <input type="date" name="from" value="<?= $from ?>" class="form-control">
            </div>
            <div class="col-md-3 col-sm-6">
                <label>To</label>
                <input type="date" name="to" value="<?= $to ?>" class="form-control">
            </div>
            <div class="col-md-3 col-sm-6 d-flex align-items-end">
                <button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Apply Filter</button>
            </div>
        </form>
    </div>

    <!-- Recent Sales Table -->
    <div class="card p-3">
        <h5 class="mb-3">Recent Sales</h5>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Sale ID</th>
                        <th>Date</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($sales): ?>
                        <?php foreach($sales as $s): ?>
                            <tr>
                                <td>#<?= $s['id'] ?></td>
                                <td><?= date("d M Y h:i A", strtotime($s['created_at'])) ?></td>
                                <td>$<?= number_format($s['total'],2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-center">No sales found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');
sidebarToggle?.addEventListener('click', ()=>sidebar.classList.toggle('show'));
</script>
</body>
</html>
