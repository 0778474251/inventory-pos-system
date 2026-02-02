<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------------- SECURITY ---------------- */
$allowed_roles = ['admin', 'accountant'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'];

/* ---------------- DATE FILTERS ---------------- */
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

/* ---------------- SUMMARY TOTALS ---------------- */
$todayTotal = $conn->query("SELECT IFNULL(SUM(total),0) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$monthTotal = $conn->query("SELECT IFNULL(SUM(total),0) FROM sales WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
$allTotal = $conn->query("SELECT IFNULL(SUM(total),0) FROM sales")->fetchColumn();
$lastWeekTotal = $conn->query("SELECT IFNULL(SUM(total),0) FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();

/* ---------------- SALES BY CASHIER ---------------- */
$stmtCashiers = $conn->prepare("
    SELECT u.name, COUNT(s.id) sales_count, SUM(s.total) revenue
    FROM sales s
    JOIN users u ON s.user_id = u.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
    GROUP BY u.name
");
$stmtCashiers->execute([$from, $to]);
$cashiers = $stmtCashiers->fetchAll(PDO::FETCH_ASSOC);

/* ---------------- RECENT SALES ---------------- */
$stmtSales = $conn->prepare("
    SELECT s.id, s.total, s.created_at, u.name
    FROM sales s
    JOIN users u ON s.user_id = u.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
    ORDER BY s.created_at DESC
    LIMIT 20
");
$stmtSales->execute([$from, $to]);
$sales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
body{
    background:#f4f6f9;
    font-family:Inter,system-ui,sans-serif;
    overflow-x:hidden;
}

/* Sidebar */
.sidebar{
    width:230px;
    height:100vh;
    background:#1f2937;
    position:fixed;
    left:0; top:0;
    padding-top:70px;
}
.sidebar a{
    display:block;
    padding:12px 20px;
    color:#e5e7eb;
    text-decoration:none;
    border-radius:6px;
    margin:4px 10px;
}
.sidebar a:hover,
.sidebar .active{
    background:#3b82f6;
    color:#fff;
}

/* Topbar */
.topbar{
    height:60px;
    background:#fff;
    border-bottom:1px solid #e5e7eb;
    position:fixed;
    top:0;
    left:230px;
    right:0;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 25px;
    z-index:1000;
}

/* Content */
.content{
    margin-left:230px;
    margin-top:80px;
    padding:25px;
}

/* Cards */
.card{
    border:none;
    border-radius:14px;
    box-shadow:0 8px 20px rgba(0,0,0,.06);
}

/* Stat card */
.stat{
    display:flex;
    align-items:center;
    gap:15px;
}
.stat-icon{
    width:48px;
    height:48px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#fff;
}
.bg-blue{background:#3b82f6;}
.bg-green{background:#10b981;}
.bg-purple{background:#8b5cf6;}
.bg-orange{background:#f97316;}

/* Tables */
.table thead{
    background:#3b82f6;
    color:#fff;
}
.table td, .table th{
    vertical-align:middle;
    font-size:13px;
    padding:6px 8px;
}
.text-truncate{
    max-width:150px;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

/* Buttons */
.btn{
    border-radius:8px;
    font-weight:600;
}

/* Responsive adjustments */
@media(max-width:992px){
    .sidebar{width:100%; height:auto; position:relative;}
    .topbar{left:0; width:100%;}
    .content{margin-left:0; margin-top:70px; padding:15px;}
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-gauge me-2"></i> Dashboard</a>
    <a href="report.php" class="active"><i class="fas fa-file-invoice me-2"></i> Reports</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- TOPBAR -->
<div class="topbar">
    <h5 class="mb-0">Sales Report</h5>
    <div>
        Welcome, <strong><?= htmlspecialchars($name) ?></strong>
        <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger ms-3">Logout</a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">

    <!-- SUMMARY CARDS 4 PER ROW -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card p-3">
                <div class="stat">
                    <div class="stat-icon bg-blue"><i class="fas fa-calendar-day"></i></div>
                    <div>
                        <small>Today</small>
                        <h5>$<?= number_format($todayTotal,2) ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card p-3">
                <div class="stat">
                    <div class="stat-icon bg-green"><i class="fas fa-calendar"></i></div>
                    <div>
                        <small>This Month</small>
                        <h5>$<?= number_format($monthTotal,2) ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card p-3">
                <div class="stat">
                    <div class="stat-icon bg-purple"><i class="fas fa-coins"></i></div>
                    <div>
                        <small>All Time</small>
                        <h5>$<?= number_format($allTotal,2) ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card p-3">
                <div class="stat">
                    <div class="stat-icon bg-orange"><i class="fas fa-clock"></i></div>
                    <div>
                        <small>Last 7 Days</small>
                        <h5>$<?= number_format($lastWeekTotal,2) ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card p-3">
                <form class="row g-2">
                    <div class="col-md-4 col-12">
                        <label>From</label>
                        <input type="date" name="from" value="<?= $from ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 col-12">
                        <label>To</label>
                        <input type="date" name="to" value="<?= $to ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 col-12 d-flex align-items-end">
                        <button class="btn btn-primary w-100 btn-sm">
                            <i class="fas fa-filter me-1"></i> Apply Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- SALES BY CASHIER -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card p-3">
                <h5>Sales by Cashier</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Cashier</th>
                                <th>Sales</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach($cashiers as $c): ?>
                            <tr>
                                <td class="text-truncate"><?= htmlspecialchars($c['name']) ?></td>
                                <td><?= $c['sales_count'] ?></td>
                                <td>$<?= number_format($c['revenue'],2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- RECENT SALES -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card p-3">
                <h5>Recent Sales</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>Sale #</th>
                                <th>Cashier</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th width="100">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach($sales as $s): ?>
                            <tr>
                                <td>#<?= $s['id'] ?></td>
                                <td class="text-truncate"><?= htmlspecialchars($s['name']) ?></td>
                                <td><?= date("d M Y h:i A", strtotime($s['created_at'])) ?></td>
                                <td>$<?= number_format($s['total'],2) ?></td>
                                <td>
                                    <a href="sale_view.php?id=<?= $s['id'] ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                       <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
