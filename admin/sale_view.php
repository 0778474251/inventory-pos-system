<?php
require __DIR__ . "/../config/db.php";

/* ================= SESSION ================= */
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user'])) {
    header("Location: ../auth/login.php");
    exit;
}

/* ================= VALIDATE ID ================= */
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid sale ID");
}

/* ================= FETCH SALE ================= */
$stmt = $conn->prepare("
    SELECT
        s.*,
        u.name AS cashier
    FROM sales s
    JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    die("Sale not found");
}

/* ================= FETCH SALE ITEMS ================= */
$itemStmt = $conn->prepare("
    SELECT *
    FROM sale_items
    WHERE sale_id = ?
");
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= HELPERS ================= */
function money($n) {
    return number_format((float)$n, 2);
}

/* ================= CALCULATIONS ================= */
$rate = (float)$sale['usd_to_ld_rate'];

$paid_usd    = $rate > 0 ? $sale['paid_amount'] / $rate : 0;
$balance_usd = $rate > 0 ? $sale['balance'] / $rate : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sale #<?= $sale['id'] ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f3f4f6; }
.card {
    max-width:900px;
    margin:40px auto;
    border-radius:14px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
}
</style>
</head>

<body>

<div class="card p-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between mb-3">
        <h4>Sale Details</h4>
        <span class="badge bg-<?= $sale['status']==='PAID' ? 'success' : 'warning' ?>">
            <?= htmlspecialchars($sale['status']) ?>
        </span>
    </div>

    <!-- SALE INFO -->
    <table class="table table-sm">
        <tr><th>Sale ID</th><td>#<?= $sale['id'] ?></td></tr>
        <tr><th>Date</th><td><?= date("m/d/Y g:i A", strtotime($sale['created_at'])) ?></td></tr>
        <tr><th>Cashier</th><td><?= htmlspecialchars($sale['cashier']) ?></td></tr>
        <tr><th>Customer</th><td><?= htmlspecialchars($sale['customer_name']) ?></td></tr>
        <tr><th>Exchange Rate</th><td>1 USD = <?= money($rate) ?> LD</td></tr>
    </table>

    <hr>

    <!-- TOTALS -->
    <table class="table table-bordered mb-4">
        <thead class="table-light">
            <tr>
                <th></th>
                <th>USD</th>
                <th>LD</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>Total</th>
                <td>$<?= money($sale['total_usd']) ?></td>
                <td>LD <?= money($sale['total_ld']) ?></td>
            </tr>
            <tr>
                <th>Paid</th>
                <td>$<?= money($paid_usd) ?></td>
                <td>LD <?= money($sale['paid_amount']) ?></td>
            </tr>
            <tr>
                <th>Balance</th>
                <td>$<?= money($balance_usd) ?></td>
                <td>LD <?= money($sale['balance']) ?></td>
            </tr>
            <tr>
                <th>Discount</th>
                <td colspan="2">LD <?= money($sale['discount']) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- SALE ITEMS -->
    <h5 class="mb-3">Sold Items</h5>
    <table class="table table-striped table-bordered">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Product ID</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Currency</th>
                <th>Line Total</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $i = 1;
        $itemsTotalUSD = 0;
        $itemsTotalLD  = 0;

        foreach ($items as $item):
            $lineTotal = $item['qty'] * $item['price'];

            if ($item['currency'] === 'USD') {
                $itemsTotalUSD += $lineTotal;
                $itemsTotalLD  += $lineTotal * $rate;
            } else {
                $itemsTotalLD  += $lineTotal;
                $itemsTotalUSD += $rate > 0 ? $lineTotal / $rate : 0;
            }
        ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= $item['product_id'] ?></td>
                <td><?= $item['qty'] ?></td>
                <td><?= money($item['price']) ?></td>
                <td><?= $item['currency'] ?></td>
                <td>
                    <?= $item['currency'] === 'USD' ? '$' : 'LD ' ?>
                    <?= money($lineTotal) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>

        <tfoot class="table-light">
            <tr>
                <th colspan="5" class="text-end">Items Total</th>
                <th>
                    $<?= money($itemsTotalUSD) ?><br>
                    <small>LD <?= money($itemsTotalLD) ?></small>
                </th>
            </tr>
        </tfoot>
    </table>

    <!-- ACTIONS -->
    <div class="text-end mt-4">
        <a href="sale_report.php" class="btn btn-secondary">Back</a>
        <button onclick="window.print()" class="btn btn-primary">Print</button>
    </div>

</div>

</body>
</html>
