<?php
require __DIR__ . "/../config/db.php";

/* ================= SESSION ================= */
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user'])) {
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['user']['name'], ENT_QUOTES, 'UTF-8');
$role = $_SESSION['user']['role'];

/* ================= HELPERS ================= */
function money($n) {
    return number_format((float)$n, 2);
}

/* ================= SUMMARY FUNCTION ================= */
function getSummary(PDO $conn, string $where = '1=1'): array {
    $stmt = $conn->query("
        SELECT
            COALESCE(SUM(total_ld),0)      AS total_ld,
            COALESCE(SUM(total_usd),0)     AS total_usd,
            COALESCE(SUM(paid_amount),0)   AS paid_ld,
            COALESCE(SUM(balance),0)       AS balance_ld
        FROM sales
        WHERE $where
    ");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $row['paid_usd']    = $row['total_usd'] - ($row['balance_ld'] / 200);
    $row['balance_usd'] = $row['balance_ld'] / 200;

    return $row;
}

/* ================= FETCH SUMMARY ================= */
$today     = getSummary($conn, "DATE(created_at)=CURDATE()");
$thisMonth = getSummary(
    $conn,
    "MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())"
);
$allTime   = getSummary($conn);

/* ================= SALES BY CASHIER ================= */
$cashiers = $conn->query("
    SELECT
        u.name AS cashier,
        COUNT(s.id) AS total_sales,
        SUM(s.total_ld) AS total_ld,
        SUM(s.total_usd) AS total_usd,
        SUM(s.paid_amount) AS paid_ld,
        SUM(s.balance) AS balance_ld
    FROM sales s
    JOIN users u ON u.id = s.user_id
    GROUP BY u.id
    ORDER BY total_ld DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= RECENT SALES ================= */
$recentSales = $conn->query("
    SELECT
        s.id,
        u.name AS cashier,
        s.customer_name,
        s.created_at,
        s.total_ld,
        s.total_usd,
        s.paid_amount,
        s.balance,
        s.status
    FROM sales s
    JOIN users u ON u.id = s.user_id
    ORDER BY s.id DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f3f4f6; }
.sidebar {
    width:230px;
    height:100vh;
    position:fixed;
    background:#111827;
    padding-top:70px;
}
.sidebar a {
    display:block;
    padding:12px 20px;
    color:#e5e7eb;
    text-decoration:none;
    margin:6px 12px;
    border-radius:8px;
}
.sidebar a:hover,
.sidebar .active { background:#2563eb; color:#fff; }
.topbar {
    height:70px;
    position:fixed;
    left:230px;
    width:calc(100% - 230px);
    background:#fff;
    border-bottom:1px solid #e5e7eb;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 25px;
}
.content {
    margin-left:230px;
    margin-top:90px;
    padding:25px;
}
.card {
    border-radius:14px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php">Dashboard</a>
    <a href="sale_report.php" class="active">Sales Report</a>
    <a href="../auth/logout.php">Logout</a>
</div>

<!-- Topbar -->
<div class="topbar">
    <h5>Sales Report</h5>
    <span>Welcome, <strong><?= $name ?></strong></span>
</div>

<!-- Content -->
<div class="content container-fluid">

<!-- SUMMARY -->
<div class="row g-4 mb-4">
<?php
$blocks = [
    ["Today", $today],
    ["This Month", $thisMonth],
    ["All Time", $allTime],
];
foreach ($blocks as [$title, $s]):
?>
<div class="col-md-4">
<div class="card p-3 text-white bg-primary">
<h6><?= $title ?></h6>
<p>Total: $<?= money($s['total_usd']) ?> / LD <?= money($s['total_ld']) ?></p>
<p>Paid: LD <?= money($s['paid_ld']) ?></p>
<p>Balance: LD <?= money($s['balance_ld']) ?></p>
</div>
</div>
<?php endforeach; ?>
</div>

<!-- SALES BY CASHIER -->
<div class="card mb-4 p-3">
<h5>Sales by Cashier</h5>
<table class="table table-bordered table-sm">
<thead>
<tr>
<th>Cashier</th>
<th>Sales</th>
<th>Total</th>
<th>Paid</th>
<th>Balance</th>
</tr>
</thead>
<tbody>
<?php foreach ($cashiers as $c): ?>
<tr>
<td><?= htmlspecialchars($c['cashier']) ?></td>
<td><?= $c['total_sales'] ?></td>
<td>$<?= money($c['total_usd']) ?><br><small>LD <?= money($c['total_ld']) ?></small></td>
<td>LD <?= money($c['paid_ld']) ?></td>
<td>LD <?= money($c['balance_ld']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<!-- RECENT SALES -->
<div class="card p-3">
<h5>Recent Sales</h5>
<table class="table table-striped table-sm align-middle">
<thead>
<tr>
<th>ID</th>
<th>Cashier</th>
<th>Customer</th>
<th>Date</th>
<th>Total</th>
<th>Paid</th>
<th>Balance</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($recentSales as $r): ?>
<tr>
<td><?= $r['id'] ?></td>
<td><?= htmlspecialchars($r['cashier']) ?></td>
<td><?= htmlspecialchars($r['customer_name']) ?></td>
<td><?= date("m/d/Y g:i A", strtotime($r['created_at'])) ?></td>
<td>$<?= money($r['total_usd']) ?><br><small>LD <?= money($r['total_ld']) ?></small></td>
<td>LD <?= money($r['paid_amount']) ?></td>
<td>LD <?= money($r['balance']) ?></td>
<td>
    <span class="badge bg-<?= $r['status']==='PAID' ? 'success' : 'warning' ?>">
        <?= $r['status'] ?>
    </span>
</td>
<td>
    <a href="sale_view.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">
        View
    </a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
</body>
</html>
