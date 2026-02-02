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

/* ================= RATE VALIDATION ================= */
$rate = isset($_GET['rate']) ? (float)$_GET['rate'] : 0;
if ($rate <= 0) die("Invalid rate supplied.");

/* ================= FETCH SALES ================= */
$stmt = $conn->prepare("
    SELECT *
    FROM sales
    WHERE usd_to_ld_rate = ?
    ORDER BY created_at DESC
");
$stmt->execute([$rate]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= HELPERS ================= */
function money($v): string {
    return number_format((float)$v, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales at USD → LD <?= money($rate) ?></title>

<!-- Bootstrap & FontAwesome -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
body { background:#f4f6f9; font-family:Inter,sans-serif; }
.sidebar { height:100vh; background:#1e293b; color:#fff; padding-top:20px; position:fixed; width:220px; }
.sidebar a { color:#fff; text-decoration:none; display:block; padding:12px 20px; border-radius:8px; margin:4px 12px; }
.sidebar a:hover, .sidebar a.active { background:#2563eb; }
.content { margin-left:240px; padding:20px; }
.card { border-radius:14px; margin-bottom:20px; }
thead { background:#1e293b; color:#fff; }
.sale-header { cursor:pointer; }
.sale-items { display:none; }
.badge { font-size:1rem; }
</style>

<script>
function toggleItems(id) {
    const el = document.getElementById('items-' + id);
    el.style.display = (el.style.display === 'none' ? 'table-row-group' : 'none');
}
</script>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h4 class="text-center mb-4">Admin Panel</h4>
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="sale_report_rate.php" class="active"><i class="fa fa-chart-bar"></i> Sales Reports</a>
    <a href="products.php"><i class="fa fa-box"></i> Products</a>
    <a href="categories.php"><i class="fa fa-tags"></i> Categories</a>
    <a href="../auth/logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN CONTENT -->
<div class="content">

    <!-- HEADER -->
    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">Sales at USD → LD <?= money($rate) ?></h4>
                <small class="text-muted">Rate locked at time of sale | Welcome, <?= $userName ?></small>
            </div>
            <a href="sale_report_rate.php" class="btn btn-outline-secondary">
                ← Back
            </a>
        </div>
    </div>

    <?php if (!$sales): ?>
        <div class="alert alert-warning">No sales found for this rate.</div>
    <?php else: ?>
        <?php foreach ($sales as $s): ?>
            <?php
            // Fetch sale items
            $stmtItems = $conn->prepare("
                SELECT si.*, p.name AS product_name
                FROM sale_items si
                LEFT JOIN products p ON si.product_id = p.id
                WHERE si.sale_id = ?
            ");
            $stmtItems->execute([(int)$s['id']]);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            // Compute totals
            $totalLD = 0.0;
            $totalUSD = 0.0;
            foreach ($items as $it) {
                $lineTotal = (float)$it['price'] * (int)$it['qty'];
                $totalUSD += $lineTotal;
                $totalLD  += $lineTotal * (float)$s['usd_to_ld_rate'];
            }
            ?>
            <div class="card shadow-sm">
                <div class="card-body sale-header d-flex justify-content-between align-items-center" onclick="toggleItems(<?= (int)$s['id'] ?>)">
                    <div>
                        <strong>Sale #<?= (int)$s['id'] ?></strong> — Customer: <?= htmlspecialchars($s['customer_name']) ?>
                        <small class="text-muted">| <?= date('M d, Y h:i A', strtotime($s['created_at'])) ?></small>
                    </div>
                    <div>
                        <span class="badge bg-primary">LD <?= money((float)$s['paid_amount']) ?></span>
                        <span class="badge bg-success">$ <?= money((float)$s['paid_amount'] / (float)$s['usd_to_ld_rate']) ?></span>
                        <i class="fa fa-chevron-down ms-2"></i>
                    </div>
                </div>

                <!-- SALE ITEMS TABLE -->
                <table class="table table-striped mb-0 sale-items" id="items-<?= (int)$s['id'] ?>">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price (USD)</th>
                            <th>Total (USD)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $it): ?>
                        <tr>
                            <td><?= $idx+1 ?></td>
                            <td><?= htmlspecialchars($it['product_name']) ?></td>
                            <td><?= (int)$it['qty'] ?></td>
                            <td>$ <?= money((float)$it['price']) ?></td>
                            <td>$ <?= money((float)$it['price'] * (int)$it['qty']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="4" class="text-end"><strong>Total:</strong></td>
                            <td><strong>$ <?= money($totalUSD) ?></strong></td>
                        </tr>
                    </tbody>
                </table>

                <!-- EXPORT BUTTONS -->
                <div class="p-3 d-flex justify-content-end gap-2">
                    <a href="export_sale.php?sale_id=<?= (int)$s['id'] ?>&type=excel" class="btn btn-success btn-sm">
                        <i class="fa fa-file-excel"></i> Excel
                    </a>
                    <a href="export_sale.php?sale_id=<?= (int)$s['id'] ?>&type=pdf" class="btn btn-danger btn-sm">
                        <i class="fa fa-file-pdf"></i> PDF
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

</body>
</html>
