<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'accountant') {
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['user']['name'] ?? 'Accountant');

/* ================= FETCH KPIs ================= */
try {
    // LD KPIs
    $stmtLD = $conn->query("SELECT 
        SUM(total_ld) AS totalRevenueLD,
        SUM(paid_amount) AS totalPaidLD,
        SUM(balance) AS totalBalanceLD,
        COUNT(*) AS salesCount
        FROM sales
    ");
    $ldData = $stmtLD->fetch(PDO::FETCH_ASSOC);

    $totalRevenueLD = (float)($ldData['totalRevenueLD'] ?? 0);
    $totalPaidLD    = (float)($ldData['totalPaidLD'] ?? 0);
    $totalBalanceLD = (float)($ldData['totalBalanceLD'] ?? 0);
    $salesCount     = (int)($ldData['salesCount'] ?? 0);

    // USD KPIs
    $stmtUSD = $conn->query("SELECT 
        SUM(total_usd) AS totalRevenueUSD,
        SUM(total_usd - paid_amount / usd_to_ld_rate) AS totalBalanceUSD,
        SUM(paid_amount / usd_to_ld_rate) AS totalPaidUSD
        FROM sales
    ");
    $usdData = $stmtUSD->fetch(PDO::FETCH_ASSOC);

    $totalRevenueUSD = (float)($usdData['totalRevenueUSD'] ?? 0);
    $totalPaidUSD    = (float)($usdData['totalPaidUSD'] ?? 0);
    $totalBalanceUSD = (float)($usdData['totalBalanceUSD'] ?? 0);

    // Recent Transactions (last 5 sales)
    $stmtRecent = $conn->query("SELECT id, customer_name, total_ld, total_usd, status, created_at FROM sales ORDER BY created_at DESC LIMIT 5");
    $recentSales = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $totalRevenueLD = $totalPaidLD = $totalBalanceLD = 0;
    $totalRevenueUSD = $totalPaidUSD = $totalBalanceUSD = 0;
    $salesCount = 0;
    $recentSales = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Accountant Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body { background:#f4f6f9; font-family: Inter, system-ui, sans-serif; }

/* Sidebar */
.sidebar { width:220px; height:100vh; position:fixed; background:#111827; padding-top:65px; }
.sidebar a { display:block; padding:10px 16px; margin:4px 10px; border-radius:8px; color:#e5e7eb; font-size:14px; text-decoration:none; }
.sidebar a:hover, .sidebar .active { background:#2563eb; }

/* Topbar */
.topnav { position:fixed; left:220px; right:0; height:60px; background:#fff; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; padding:0 20px; z-index:100; }

/* Content */
.content { margin-left:220px; padding:80px 24px 24px; }

/* Section Card */
.section-card { background:#fff; border-radius:14px; padding:18px; box-shadow:0 6px 18px rgba(0,0,0,.05); margin-bottom:24px; }

/* KPI Cards */
.kpi { background:#f9fafb; border-radius:12px; padding:16px; text-align:center; height:100%; }
.kpi h6 { font-size:13px; color:#6b7280; margin-bottom:6px; }
.kpi p { font-size:18px; font-weight:700; margin:0; }

/* Table */
.table thead { background:#e2e8f0; }
.table td, .table th { vertical-align:middle; }

/* Responsive */
@media(max-width:992px){ .sidebar {display:none;} .topnav {left:0;} .content {margin-left:0;} }
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a class="active"><i class="fas fa-gauge me-2"></i> Dashboard</a>
    <a href="recent_sales.php"><i class="fas fa-clock me-2"></i> Recent Sales</a>
    <a href="sales_summary.php"><i class="fas fa-chart-line me-2"></i> Sales Summary</a>
    <a href="sales_financial_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Financial Report</a>
    <a href="stock_valuation.php"><i class="fas fa-boxes me-2"></i> Stock Valuation</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- TOP BAR -->
<div class="topnav">
    <strong>Accountant Dashboard</strong>
    <div>
        <?= $name ?>
        <a href="../auth/logout.php" class="ms-3 text-decoration-none">Logout</a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">

<!-- LD SECTION -->
<div class="section-card">
    <h6 class="mb-3 text-muted">Liberian Dollar (LD)</h6>
    <div class="row g-3">
        <div class="col-md-3"><div class="kpi"><h6>Invoiced</h6><p class="text-primary"><?= number_format($totalRevenueLD,2) ?></p></div></div>
        <div class="col-md-3"><div class="kpi"><h6>Paid</h6><p class="text-success"><?= number_format($totalPaidLD,2) ?></p></div></div>
        <div class="col-md-3"><div class="kpi"><h6>Outstanding</h6><p class="text-danger"><?= number_format($totalBalanceLD,2) ?></p></div></div>
        <div class="col-md-3"><div class="kpi"><h6>Total Sales</h6><p class="text-warning"><?= $salesCount ?></p></div></div>
    </div>
</div>

<!-- USD SECTION -->
<div class="section-card">
    <h6 class="mb-3 text-muted">United States Dollar (USD)</h6>
    <div class="row g-3">
        <div class="col-md-4"><div class="kpi"><h6>Invoiced</h6><p class="text-primary">$<?= number_format($totalRevenueUSD,2) ?></p></div></div>
        <div class="col-md-4"><div class="kpi"><h6>Paid</h6><p class="text-success">$<?= number_format($totalPaidUSD,2) ?></p></div></div>
        <div class="col-md-4"><div class="kpi"><h6>Outstanding</h6><p class="text-danger">$<?= number_format($totalBalanceUSD,2) ?></p></div></div>
    </div>
</div>

<!-- RECENT TRANSACTIONS -->
<div class="section-card">
    <h6 class="mb-3 text-muted">Recent Transactions</h6>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Total LD</th>
                    <th>Total USD</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentSales): ?>
                    <?php foreach ($recentSales as $sale): ?>
                    <tr>
                        <td><?= $sale['id'] ?></td>
                        <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                        <td><?= number_format($sale['total_ld'],2) ?></td>
                        <td>$<?= number_format($sale['total_usd'],2) ?></td>
                        <td><?= strtoupper($sale['status']) ?></td>
                        <td><?= date('d M Y H:i', strtotime($sale['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center">No transactions found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- QUICK ACTIONS -->
<div class="section-card">
    <h6 class="mb-3 text-muted">Quick Actions</h6>
    <div class="row g-3">
        <div class="col-md-4"><a href="sales_summary.php" class="btn btn-primary w-100"><i class="fas fa-chart-line me-1"></i> Sales Summary</a></div>
        <div class="col-md-4"><a href="sales_financial_report.php" class="btn btn-success w-100"><i class="fas fa-file-invoice-dollar me-1"></i> Financial Report</a></div>
        <div class="col-md-4"><a href="stock_valuation.php" class="btn btn-secondary w-100"><i class="fas fa-boxes me-1"></i> Stock Valuation</a></div>
    </div>
</div>

</div>
</body>
</html>
