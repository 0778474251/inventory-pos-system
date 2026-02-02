<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'accountant') {
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['user']['name'] ?? 'Accountant');

/* ================= SALES SUMMARY ================= */
try {
    $stmt = $conn->query("
        SELECT 
            u.name,
            COUNT(s.id) AS total_sales,
            COALESCE(SUM(s.total),0) AS revenue
        FROM sales s
        INNER JOIN users u ON u.id = s.user_id
        GROUP BY u.id, u.name
        ORDER BY revenue DESC
    ");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $data = [];
}

/* ================= TOTALS ================= */
$total_users   = count($data);
$total_sales   = array_sum(array_column($data, 'total_sales'));
$total_revenue = array_sum(array_column($data, 'revenue'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Summary</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body {
    font-family: Inter, system-ui, sans-serif;
    background:#f4f6f9;
}

/* Sidebar */
.sidebar {
    width:220px;
    height:100vh;
    position:fixed;
    background:#111827;
    padding-top:65px;
}
.sidebar a {
    display:block;
    padding:12px 16px;
    margin:4px 10px;
    border-radius:8px;
    color:#e5e7eb;
    font-size:14px;
    text-decoration:none;
}
.sidebar a:hover,
.sidebar .active {
    background:#2563eb;
}

/* Topbar */
.topnav {
    position:fixed;
    left:220px;
    right:0;
    height:60px;
    background:#fff;
    border-bottom:1px solid #e5e7eb;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 20px;
    z-index:100;
}

/* Content */
.content {
    margin-left:220px;
    padding:80px 24px 24px;
}

/* Section */
.section-card {
    background:#fff;
    border-radius:14px;
    padding:20px;
    box-shadow:0 6px 18px rgba(0,0,0,.06);
    margin-bottom:24px;
}

/* Summary cards */
.summary-card {
    background:#f9fafb;
    border-radius:12px;
    padding:18px;
    text-align:center;
    height:100%;
}
.summary-card h6 {
    font-size:13px;
    color:#6b7280;
}
.summary-card p {
    font-size:22px;
    font-weight:700;
    margin:0;
}

/* Table */
.table thead th {
    background:#2563eb;
    color:#fff;
}
.table tbody tr:hover {
    background:#f1f5f9;
}

/* Responsive */
@media(max-width:992px){
    .sidebar { display:none; }
    .topnav { left:0; }
    .content { margin-left:0; }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-gauge me-2"></i> Dashboard</a>
    <a class="active"><i class="fas fa-chart-line me-2"></i> Sales Summary</a>
    <a href="stock_valuation.php"><i class="fas fa-boxes me-2"></i> Stock Valuation</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- TOPBAR -->
<div class="topnav">
    <strong>Sales Summary</strong>
    <div>
        <?= $name ?>
        <a href="../auth/logout.php" class="ms-3 text-decoration-none">Logout</a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">

<!-- SUMMARY -->
<div class="section-card">
    <div class="row g-3">
        <div class="col-md-4">
            <div class="summary-card">
                <h6>Total Users</h6>
                <p class="text-primary"><?= $total_users ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-card">
                <h6>Total Sales</h6>
                <p class="text-warning"><?= $total_sales ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-card">
                <h6>Total Revenue</h6>
                <p class="text-success">$<?= number_format($total_revenue,2) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- TABLE -->
<div class="section-card">
    <h6 class="mb-3 text-muted">Sales Performance by User</h6>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Sales Count</th>
                    <th>Total Revenue</th>
                    <th>Contribution</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($data): ?>
                <?php foreach ($data as $i => $row): 
                    $percent = $total_revenue > 0 ? ($row['revenue'] / $total_revenue) * 100 : 0;
                    $badge = $percent >= 30 ? 'success' : ($percent >= 15 ? 'warning' : 'secondary');
                ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= $row['total_sales'] ?></td>
                    <td>$<?= number_format($row['revenue'],2) ?></td>
                    <td>
                        <span class="badge bg-<?= $badge ?>">
                            <?= round($percent,1) ?>%
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center text-muted">No sales data available</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<a href="dashboard.php" class="btn btn-secondary">
    <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
</a>

</div>

</body>
</html>
