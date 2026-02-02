<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['sales','admin'])) {
    http_response_code(403);
    exit('Access denied');
}

/* ================= GET SALE ================= */
$sale_id = (int)($_GET['id'] ?? 0);
if ($sale_id <= 0) exit('Invalid sale ID');

$saleStmt = $conn->prepare("
    SELECT *, usd_to_ld_rate, print_enabled 
    FROM sales 
    WHERE id = ?
");
$saleStmt->execute([$sale_id]);
$sale = $saleStmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) exit('Sale not found');

/* ================= BLOCK PRINTING ================= */
if ((int)$sale['print_enabled'] === 0) {
    ?>
    <h2 style="text-align:center;color:red;margin-top:50px;">
        🚫 Printing Disabled by Admin
    </h2>
    <p style="text-align:center;">Contact administrator to enable printing.</p>
    <?php
    exit;
}

/* ================= ITEMS ================= */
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
<html>
<head>
<meta charset="UTF-8">
<title>Receipt #<?= $sale_id ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f4f7fb; padding:20px; }
.receipt { max-width:700px; margin:auto; background:#fff; padding:25px; border-radius:12px; }
table { width:100%; border-collapse:collapse; }
th,td { border:1px solid #ddd; padding:8px; text-align:center; }
th { background:#f3f4f6; }
</style>
</head>
<body>

<div class="receipt">
<h2 class="text-center">Receipt #<?= $sale_id ?></h2>

<p><b>Customer:</b> <?= htmlspecialchars($sale['customer_name']) ?></p>
<p><b>Date:</b> <?= $sale['created_at'] ?></p>

<table>
<thead>
<tr>
<th>#</th><th>Product</th><th>Qty</th><th>USD</th><th>Total USD</th>
</tr>
</thead>
<tbody>
<?php foreach ($items as $i => $it): ?>
<tr>
<td><?= $i+1 ?></td>
<td><?= htmlspecialchars($it['name']) ?></td>
<td><?= $it['qty'] ?></td>
<td>$<?= number_format($it['price'],2) ?></td>
<td>$<?= number_format($it['price']*$it['qty'],2) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
<tfoot>
<tr><th colspan="4">TOTAL USD</th><th>$<?= number_format($usdTotal,2) ?></th></tr>
<tr><th colspan="4">TOTAL LD</th><th>LD <?= number_format($ldTotal,2) ?></th></tr>
<tr><th colspan="4">PAID</th><th>LD <?= number_format($paidLD,2) ?></th></tr>
<tr><th colspan="4">BALANCE</th><th>LD <?= number_format($balanceLD,2) ?></th></tr>
</tfoot>
</table>

<p class="text-center mt-3">Thank you for your purchase</p>
</div>

<script>
window.print();
</script>

</body>
</html>
