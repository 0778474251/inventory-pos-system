<?php
declare(strict_types=1);
require_once __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$userName = htmlspecialchars($_SESSION['user']['name'], ENT_QUOTES, 'UTF-8');

/* ================= FETCH SALES ================= */
$stmt = $conn->query("
    SELECT 
        id,
        customer_name,
        paid_amount,
        usd_to_ld_rate,
        created_at
    FROM sales
    WHERE usd_to_ld_rate IS NOT NULL
    ORDER BY usd_to_ld_rate DESC, created_at DESC
");
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= GROUP BY RATE ================= */
$grouped = [];
foreach ($sales as $s) {
    $rate = (float)$s['usd_to_ld_rate'];
    if ($rate <= 0) continue;
    $grouped[$rate][] = $s;
}

/* ================= PREPARE CHART DATA ================= */
$chartRates = [];
$chartTotals = [];
foreach ($grouped as $rate => $rows) {
    $sum = 0.0;
    foreach ($rows as $r) {
        $sum += (float)$r['paid_amount'];
    }
    $chartRates[]  = (string)$rate;
    $chartTotals[] = $sum;
}

/* ================= HELPERS ================= */
function money(float $v): string {
    return number_format($v, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Report by Exchange Rate</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* ====== BODY & CONTAINER ====== */
body { background:#f4f6f9; font-family:Inter,sans-serif; margin:0; }
.sidebar { width:220px; position:fixed; top:0; left:0; bottom:0; background:#111827; padding-top:20px; overflow-y:auto; }
.sidebar a { display:block; color:#fff; padding:12px 20px; text-decoration:none; margin:5px 10px; border-radius:6px; }
.sidebar a:hover, .sidebar a.active { background:#2563eb; color:#fff; }
.main { margin-left:240px; padding:20px; }

/* ====== HEADER ====== */
.header { background:#fff; padding:20px 25px; border-radius:14px; margin-bottom:25px; box-shadow:0 6px 18px rgba(0,0,0,.05); display:flex; justify-content:space-between; align-items:center; }

/* ====== RATE CARD ====== */
.rate-card { background:#fff; border-radius:16px; padding:20px; margin-bottom:25px; box-shadow:0 6px 18px rgba(0,0,0,.08); }
.rate-badge { background:#2563eb; color:#fff; padding:8px 18px; border-radius:50px; font-size:16px; font-weight:700; display:inline-block; margin-bottom:15px; }

/* ====== SUMMARY ====== */
.summary { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:15px; margin-bottom:15px; }
.summary div { background:#f1f5f9; border-radius:12px; padding:12px; text-align:center; }
.summary h4 { margin:0; font-size:20px; font-weight:700; }

/* ====== TABLE ====== */
.table { background:#fff; border-radius:12px; overflow:hidden; }
thead { background:#1e293b; color:#fff; }
</style>
</head>

<body>

<!-- ====== SIDEBAR ====== -->
<div class="sidebar">
    <h4 class="text-white px-3">Admin Panel</h4>
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="sale_report_rate.php" class="active"><i class="fa fa-chart-bar"></i> Sales by Rate</a>
    <a href="../auth/logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- ====== MAIN CONTENT ====== -->
<div class="main">

    <!-- HEADER -->
    <div class="header">
        <div>
            <h3 class="mb-0">Sales Report by Exchange Rate</h3>
            <small class="text-muted">Welcome, <?= $userName ?></small>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fa fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- CHART -->
    <?php if ($grouped): ?>
    <div class="rate-card mb-4">
        <h5 class="mb-3">Sales Comparison by Exchange Rate (LD)</h5>
        <canvas id="rateChart" height="120"></canvas>
    </div>
    <?php else: ?>
    <div class="alert alert-warning">No sales data available.</div>
    <?php endif; ?>

    <!-- RATES & TABLES -->
    <?php foreach ($grouped as $rate => $rows):

        $totalLD = 0.0;
        $totalUSD = 0.0;
        foreach ($rows as $r) {
            $paid = (float)$r['paid_amount'];
            $totalLD  += $paid;
            $totalUSD += $paid / $rate;
        }
    ?>
    <div class="rate-card">

        <!-- RATE HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="sale_report_rate_view.php?rate=<?= $rate ?>" class="rate-badge text-decoration-none">
                USD → LD <?= money((float)$rate) ?>
            </a>
            <div>
                <a href="export_sales_by_rate.php?rate=<?= $rate ?>&type=excel" class="btn btn-success btn-sm">
                    <i class="fa fa-file-excel"></i> Excel
                </a>
            </div>
        </div>

        <!-- SUMMARY -->
        <div class="summary">
            <div>
                <p>Total Sales</p>
                <h4><?= count($rows) ?></h4>
            </div>
            <div>
                <p>Total Paid (LD)</p>
                <h4>LD <?= money($totalLD) ?></h4>
            </div>
            <div>
                <p>Total Paid (USD)</p>
                <h4>$ <?= money($totalUSD) ?></h4>
            </div>
        </div>

        <!-- TABLE -->
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Paid (LD)</th>
                    <th>Paid (USD)</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><?= htmlspecialchars($r['customer_name']) ?></td>
                    <td>LD <?= money((float)$r['paid_amount']) ?></td>
                    <td>$ <?= money((float)$r['paid_amount'] / $rate) ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($r['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>
    <?php endforeach; ?>

</div>

<!-- ====== CHART JS ====== -->
<script>
const ctx = document.getElementById('rateChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartRates) ?>,
            datasets: [{
                label: 'Total Sales (LD)',
                data: <?= json_encode($chartTotals) ?>,
                backgroundColor: '#2563eb'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true },
                x: { title: { display: true, text: 'Exchange Rate (USD → LD)' } }
            }
        }
    });
}
</script>

</body>
</html>
