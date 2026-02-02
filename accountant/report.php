<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['accountant','admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'] ?? 'User';

/* ================= DATE FILTER ================= */
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');

try {

    /* ================= SUMMARY ================= */
    $stmt = $conn->prepare("
        SELECT 
            COUNT(id) AS total_sales,
            SUM(total_usd) AS total_usd,
            SUM(total_ld) AS total_ld,
            SUM(paid_usd)  AS paid_usd,
            SUM(paid_ld)   AS paid_ld
        FROM sales
        WHERE DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$from, $to]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $summary['owed_usd'] = $summary['total_usd'] - $summary['paid_usd'];
    $summary['owed_ld']  = $summary['total_ld']  - $summary['paid_ld'];

    /* ================= ORDERS ================= */
    $stmt = $conn->prepare("
        SELECT 
            id,
            created_at,
            total_usd,
            total_ld,
            paid_usd,
            paid_ld
        FROM sales
        WHERE DATE(created_at) BETWEEN ? AND ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$from, $to]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $summary = [
        'total_sales'=>0,
        'total_usd'=>0,'total_ld'=>0,
        'paid_usd'=>0,'paid_ld'=>0,
        'owed_usd'=>0,'owed_ld'=>0
    ];
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Financial Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f8fafc}
.card{border-radius:12px}
</style>
</head>
<body>

<div class="container-fluid p-4">

<h3 class="mb-4">Sales Financial Report</h3>

<form class="row g-3 mb-4">
    <div class="col-md-3">
        <label>From</label>
        <input type="date" class="form-control" name="from" value="<?= $from ?>">
    </div>
    <div class="col-md-3">
        <label>To</label>
        <input type="date" class="form-control" name="to" value="<?= $to ?>">
    </div>
    <div class="col-md-2 align-self-end">
        <button class="btn btn-primary w-100">Filter</button>
    </div>
</form>

<!-- ================= SUMMARY ================= -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card p-3">
            <small>Total Orders</small>
            <h4><?= $summary['total_sales'] ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <small>Total Sales</small>
            <h4>$<?= number_format($summary['total_usd'],2) ?> | <?= number_format($summary['total_ld'],2) ?> LD</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 text-success">
            <small>Total Paid</small>
            <h4>$<?= number_format($summary['paid_usd'],2) ?> | <?= number_format($summary['paid_ld'],2) ?> LD</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 text-danger">
            <small>Total Owed</small>
            <h4>$<?= number_format($summary['owed_usd'],2) ?> | <?= number_format($summary['owed_ld'],2) ?> LD</h4>
        </div>
    </div>
</div>

<!-- ================= ORDER BREAKDOWN ================= -->
<div class="card p-4">
<h5 class="mb-3">Order Payment Breakdown</h5>

<table class="table table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>Order #</th>
    <th>Date</th>
    <th>Total (USD)</th>
    <th>Paid (USD)</th>
    <th>Owed (USD)</th>
    <th>Total (LD)</th>
    <th>Paid (LD)</th>
    <th>Owed (LD)</th>
    <th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach($orders as $o):
    $owed_usd = $o['total_usd'] - $o['paid_usd'];
    $owed_ld  = $o['total_ld']  - $o['paid_ld'];

    if ($owed_usd <= 0 && $owed_ld <= 0) {
        $status = "<span class='badge bg-success'>Paid</span>";
    } elseif ($o['paid_usd'] > 0 || $o['paid_ld'] > 0) {
        $status = "<span class='badge bg-warning'>Partial</span>";
    } else {
        $status = "<span class='badge bg-danger'>Owing</span>";
    }
?>
<tr>
    <td>#<?= $o['id'] ?></td>
    <td><?= date('Y-m-d', strtotime($o['created_at'])) ?></td>
    <td>$<?= number_format($o['total_usd'],2) ?></td>
    <td>$<?= number_format($o['paid_usd'],2) ?></td>
    <td class="text-danger">$<?= number_format($owed_usd,2) ?></td>
    <td><?= number_format($o['total_ld'],2) ?> LD</td>
    <td><?= number_format($o['paid_ld'],2) ?> LD</td>
    <td class="text-danger"><?= number_format($owed_ld,2) ?> LD</td>
    <td><?= $status ?></td>
</tr>
<?php endforeach; ?>

<?php if(empty($orders)): ?>
<tr><td colspan="9" class="text-center text-muted">No sales found</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>
</body>
</html>
