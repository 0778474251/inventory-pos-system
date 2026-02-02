<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Only allow sales role
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'sales') {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'] ?? 'Sales';

// Determine current page for sidebar highlight
$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch KPIs
try {
    $todayOrders      = $conn->query("SELECT COUNT(*) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
    $monthRevenue     = $conn->query("SELECT SUM(paid_amount) FROM sales WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
    $totalPaid        = $conn->query("SELECT SUM(paid_amount) FROM sales")->fetchColumn();
    $totalOutstanding = $conn->query("SELECT SUM(total - paid_amount) FROM sales")->fetchColumn();
} catch(PDOException $e){
    $todayOrders = $monthRevenue = $totalPaid = $totalOutstanding = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { font-family:'Inter',sans-serif; background:#f0f2f5; margin:0; color:#333; }
a { text-decoration:none; }
.sidebar { width:220px; position:fixed; top:0; left:0; height:100%; background:#1e293b; color:#fff; padding-top:60px; z-index:999; }
.sidebar h4 { font-weight:600; font-size:16px; text-align:center; margin-bottom:20px; }
.sidebar a { display:block; padding:12px 18px; color:#cbd5e1; border-radius:8px; margin-bottom:5px; font-size:14px; transition:0.2s; }
.sidebar a.active, .sidebar a:hover { background:#3b82f6; color:#fff; }
.navbar-custom { height:60px; background:#2563eb; color:#fff; padding:0 20px; position:fixed; top:0; left:0; right:0; display:flex; align-items:center; justify-content:space-between; z-index:1000; font-size:14px; }
.navbar-custom button { color:#2563eb; }
.main-content { margin-left:220px; padding:80px 20px 20px; transition:0.3s; }
.kpi-row { display:flex; flex-wrap:wrap; gap:20px; }
.kpi-card { flex:1 1 220px; background:#fff; border-radius:12px; padding:25px; box-shadow:0 4px 12px rgba(0,0,0,0.1); display:flex; flex-direction:column; align-items:center; justify-content:center; transition:0.3s; text-align:center; }
.kpi-card:hover { transform:translateY(-5px); box-shadow:0 8px 25px rgba(0,0,0,0.15); }
.kpi-card i { font-size:36px; margin-bottom:15px; color:#2563eb; }
.kpi-card h5 { font-size:16px; font-weight:600; margin-bottom:10px; color:#111827; }
.kpi-card p { font-size:22px; font-weight:700; margin:0; }
.quick-links { display:flex; flex-wrap:wrap; gap:15px; margin-top:40px; }
.quick-links a { flex:1 1 200px; text-align:center; padding:15px; border-radius:10px; font-weight:500; transition:0.3s; display:flex; justify-content:center; align-items:center; gap:10px; color:#fff; }
.quick-links a:hover { transform:translateY(-3px); opacity:0.95; }
.btn-pos { background:#2563eb; }
.btn-submit { background:#16a34a; }
.btn-orders { background:#f59e0b; }
.btn-receipts { background:#0ea5e9; }
@media(max-width:768px){ .sidebar{left:-220px;} .sidebar.show{left:0;} .main-content{margin-left:0;} }
</style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar-custom">
    <div>
        <button class="btn btn-light d-md-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <span class="ms-2">Welcome, <?= htmlspecialchars($name) ?></span>
    </div>
</div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <h4>Sales Panel</h4>
    <a href="dashboard.php" class="<?= $currentPage=='dashboard.php'?'active':'' ?>"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
    <a href="pos.php" class="<?= $currentPage=='pos.php'?'active':'' ?>"><i class="fas fa-cash-register me-2"></i> POS</a>
    <a href="orders.php" class="<?= $currentPage=='orders.php'?'active':'' ?>"><i class="fas fa-shopping-cart me-2"></i> Orders</a>
    <a href="products.php" class="<?= $currentPage=='products.php'?'active':'' ?>"><i class="fas fa-boxes me-2"></i> Products</a>
    <a href="report.php" class="<?= $currentPage=='report.php'?'active':'' ?>"><i class="fas fa-chart-line me-2"></i> Reports</a>
    <a href="../auth/logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <h4>Sales Dashboard</h4>

    <div class="kpi-row mt-4">
        <div class="kpi-card">
            <i class="fas fa-shopping-cart"></i>
            <h5>Today's Orders</h5>
            <p><?= $todayOrders ?></p>
        </div>
        <div class="kpi-card">
            <i class="fas fa-dollar-sign"></i>
            <h5>This Month Revenue</h5>
            <p>$<?= number_format($monthRevenue ?? 0,2) ?></p>
        </div>
        <div class="kpi-card">
            <i class="fas fa-money-bill-wave"></i>
            <h5>Total Paid</h5>
            <p>$<?= number_format($totalPaid ?? 0,2) ?></p>
        </div>
        <div class="kpi-card">
            <i class="fas fa-exclamation-triangle"></i>
            <h5>Total Outstanding</h5>
            <p>$<?= number_format($totalOutstanding ?? 0,2) ?></p>
        </div>
    </div>

    <h4 class="mt-5">Sales Overview (Last 7 Days)</h4>
    <canvas id="salesChart" height="100"></canvas>

    <div class="quick-links">
        <a href="pos.php" class="btn-pos"><i class="fas fa-cash-register"></i> POS</a>
        <a href="submit_sale.php" class="btn-submit"><i class="fas fa-plus-circle"></i> Submit Sale</a>
        <a href="orders.php" class="btn-orders"><i class="fas fa-shopping-cart"></i> Orders</a>
        <a href="receipt.php" class="btn-receipts"><i class="fas fa-receipt"></i> Receipts</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar toggle
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');
sidebarToggle?.addEventListener('click', ()=>sidebar.classList.toggle('show'));

// Auto-refresh every 60s
setInterval(()=>{ location.reload(); },60000);

// Sales Chart
const ctx = document.getElementById('salesChart').getContext('2d');
fetch('sales_chart_data.php')
.then(res=>res.json())
.then(data=>{
    new Chart(ctx,{
        type:'line',
        data:{
            labels:data.labels,
            datasets:[
                {
                    label:'This Week Paid Revenue',
                    data:data.thisWeekPaid,
                    backgroundColor:'rgba(54,162,235,0.2)',
                    borderColor:'rgba(54,162,235,1)',
                    borderWidth:2,
                    tension:0.3,
                    fill:true
                },
                {
                    label:'Last Week Paid Revenue',
                    data:data.lastWeekPaid,
                    backgroundColor:'rgba(255,99,132,0.2)',
                    borderColor:'rgba(255,99,132,1)',
                    borderWidth:2,
                    tension:0.3,
                    fill:true
                }
            ]
        },
        options:{ responsive:true, plugins:{legend:{display:true}}, scales:{y:{beginAtZero:true}} }
    });
});
</script>
</body>
</html>
