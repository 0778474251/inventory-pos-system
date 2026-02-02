<?php
require "../config/db.php";

// Start session only if none exists
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'accountant') {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'] ?? 'Accountant';

/* ================= FETCH RECENT SALES ================= */
try {
    $stmt = $conn->prepare("
        SELECT 
            id,
            customer_name,
            total,
            paid_amount,
            balance,
            usd_to_ld_rate,
            status,
            created_at
        FROM sales
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sales = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Recent Sales</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
body {
    background:#f0f2f5;
    font-family: 'Inter', sans-serif;
}

/* Layout */
.container-box {
    margin-left:220px;
    padding:25px;
    margin-top:70px;
}

/* Table */
.table {
    background:#fff;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 6px 20px rgba(0,0,0,.08);
}
.table thead {
    background:#1f2937;
    color:#fff;
}
.badge {
    padding:6px 10px;
    border-radius:8px;
}

/* Sidebar */
.sidebar {
    width:220px;
    height:100vh;
    position:fixed;
    top:0;
    left:0;
    background:#1f2937;
    padding-top:60px;
}
.sidebar a {
    display:block;
    padding:12px 20px;
    color:#fff;
    text-decoration:none;
}
.sidebar a:hover,
.sidebar .active {
    background:#3b82f6;
}
</style>
</head>
<body>

<!-- ================= SIDEBAR ================= -->
<div class="sidebar">
    <a href="dashboard.php">
        <i class="fas fa-arrow-left me-2"></i> Dashboard
    </a>
    <a href="recent_sales.php" class="active">
        <i class="fas fa-clock me-2"></i> Recent Sales
    </a>
    <a href="sales_summary.php">
        <i class="fas fa-chart-line me-2"></i> Sales Summary
    </a>
    <a href="../auth/logout.php">
        <i class="fas fa-sign-out-alt me-2"></i> Logout
    </a>
</div>

<!-- ================= CONTENT ================= -->
<div class="container-box">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>
            <i class="fas fa-receipt me-2"></i> Recent Sales
        </h3>
        <span class="text-muted">Welcome, <?= htmlspecialchars($name) ?></span>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Total (LD)</th>
                    <th>Paid (LD)</th>
                    <th>Balance (LD)</th>
                    <th>Paid (USD)</th>
                    <th>Balance (USD)</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$sales): ?>
                <tr>
                    <td colspan="10" class="text-center text-muted">
                        No sales records found
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($sales as $row): ?>
                    <?php
                        // Calculate USD dynamically using usd_to_ld_rate
                        $rate = $row['usd_to_ld_rate'] > 0 ? $row['usd_to_ld_rate'] : 200; // default 200 LD/USD
                        $paid_usd = $row['paid_amount'] / $rate;
                        $balance_usd = $row['balance'] / $rate;
                    ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['customer_name']) ?></td>
                        <td><?= number_format($row['total'], 2) ?></td>
                        <td><?= number_format($row['paid_amount'], 2) ?></td>
                        <td class="<?= $row['balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= number_format($row['balance'], 2) ?>
                        </td>
                        <td><?= number_format($paid_usd, 2) ?></td>
                        <td class="<?= $balance_usd > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= number_format($balance_usd, 2) ?>
                        </td>
                        <td>
                            <?php if ($row['balance'] <= 0): ?>
                                <span class="badge bg-success">PAID</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">PENDING</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date("M d, Y H:i", strtotime($row['created_at'])) ?></td>
                        <td>
                            <a href="view_sale.php?id=<?= $row['id'] ?>" 
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
