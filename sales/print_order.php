<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
// Only allow sales or admin
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['sales','admin'])) {
    http_response_code(403);
    exit('Access denied');
}

/* ================= SALE ID ================= */
$sale_id = (int)($_GET['id'] ?? 0);
if ($sale_id <= 0) {
    exit('Invalid sale ID');
}

/* ================= FETCH SALE ================= */
$saleStmt = $conn->prepare("
    SELECT *, print_enabled, usd_to_ld_rate
    FROM sales
    WHERE id = ?
");
$saleStmt->execute([$sale_id]);
$sale = $saleStmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    exit('Sale not found');
}

/* ================= PRINT PERMISSION CHECK ================= */
if ((int)$sale['print_enabled'] === 0) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Printing Disabled</title>
        <style>
            body{
                display:flex;
                align-items:center;
                justify-content:center;
                height:100vh;
                font-family:Arial, sans-serif;
                background:#f4f6f9;
            }
            .box{
                background:#fff;
                padding:40px;
                border-radius:12px;
                box-shadow:0 4px 20px rgba(0,0,0,0.15);
                text-align:center;
            }
        </style>
    </head>
    <body>
        <div class="box">
            <h2 style="color:red;">❌ Printing Disabled</h2>
            <p>This receipt cannot be printed.</p>
            <p><strong>Reason:</strong> Admin has disabled printing for this sale.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/* ================= FETCH ITEMS ================= */
$itemStmt = $conn->prepare("
    SELECT p.name, p.description, si.qty, si.price
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id = ?
");
$itemStmt->execute([$sale_id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= TOTALS ================= */
$usdTotal = 0;
$ldTotal  = 0;

foreach ($items as $i) {
    $lineUSD = $i['price'] * $i['qty'];
    $usdTotal += $lineUSD;
    $ldTotal  += $lineUSD * $sale['usd_to_ld_rate'];
}

$paidLD    = $sale['paid_amount'];
$balanceLD = $sale['balance'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt #<?= $sale_id ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: Arial, sans-serif; background: #f4f7fb; padding: 20px; }
.receipt {
    max-width: 700px;
    margin: auto;
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}
.receipt h2 { text-align:center; margin-bottom: 20px; }
.receipt table { width:100%; border-collapse: collapse; margin-bottom: 20px; }
.receipt table th,
.receipt table td {
    border:1px solid #ddd;
    padding:8px;
    text-align:center;
}
.receipt table th { background:#f3f4f6; }
.total-row td { font-weight:600; }
.text-right { text-align:right; }
</style>
</head>
<body>

<div class="receipt">
    <h2>Receipt #<?= $sale_id ?></h2>

    <p><strong>Customer:</strong> <?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in') ?></p>
    <p><strong>Date:</strong> <?= date('Y-m-d H:i:s', strtotime($sale['created_at'])) ?></p>
    <p><strong>Salesperson ID:</strong> <?= (int)$sale['user_id'] ?></p>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Description</th>
                <th>Qty</th>
                <th>Unit Price (USD)</th>
                <th>Line Total (USD)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $index => $i): ?>
            <tr>
                <td><?= $index + 1 ?></td>
                <td><?= htmlspecialchars($i['name']) ?></td>
                <td><?= htmlspecialchars($i['description']) ?></td>
                <td><?= (int)$i['qty'] ?></td>
                <td>$<?= number_format($i['price'], 2) ?></td>
                <td>$<?= number_format($i['price'] * $i['qty'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="5" class="text-right">Total (USD)</td>
                <td>$<?= number_format($usdTotal, 2) ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="5" class="text-right">
                    Total (LD @ <?= number_format($sale['usd_to_ld_rate'],2) ?>)
                </td>
                <td>LD <?= number_format($ldTotal, 2) ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="5" class="text-right">Paid (LD)</td>
                <td>LD <?= number_format($paidLD, 2) ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="5" class="text-right">Balance (LD)</td>
                <td>LD <?= number_format($balanceLD, 2) ?></td>
            </tr>
        </tfoot>
    </table>

    <p style="text-align:center;">Thank you for your purchase!</p>
</div>

<script>
window.print();
</script>

</body>
</html>
