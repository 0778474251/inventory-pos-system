<?php
ini_set('display_errors',1);
error_reporting(E_ALL);

require __DIR__ . "/../config/db.php";

if (session_status()===PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','sales'])) {
    exit("Unauthorized");
}

/* ================= SALE ================= */
$sale_id = (int)($_GET['id'] ?? 0);
if ($sale_id <= 0) exit("Invalid Sale ID");

$saleStmt = $conn->prepare("
    SELECT s.*, u.name AS cashier_name, s.print_enabled
    FROM sales s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
");
$saleStmt->execute([$sale_id]);
$sale = $saleStmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) exit("Sale not found");

/* ================= BLOCK PRINT ================= */
if ((int)$sale['print_enabled'] === 0) {
    ?>
    <h2 style="text-align:center;color:red;margin-top:50px;">
        🚫 Printing Disabled by Admin
    </h2>
    <?php
    exit;
}

/* ================= SETTINGS ================= */
$stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
$stmt->execute();
$usd_to_ld = (float)($stmt->fetchColumn() ?: 185);

/* ================= ITEMS ================= */
$itemStmt = $conn->prepare("
    SELECT p.name, p.description, si.qty, si.price, si.currency
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id = ?
");
$itemStmt->execute([$sale_id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= TOTALS ================= */
$usdTotal = 0;
$ldTotal  = 0;

foreach ($items as &$it) {
    $it['amountUSD'] = $it['price'] * $it['qty'];
    $it['amountLD']  = $it['amountUSD'] * $usd_to_ld;
    $usdTotal += $it['amountUSD'];
    $ldTotal  += $it['amountLD'];
}

$paidLD    = $sale['paid_amount'];
$balanceLD = $sale['balance'];

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Receipt</title>
<style>
@page { margin:10mm; }
body { font-family:Arial; font-size:11px; }
.receipt { border:1px solid #000; padding:6mm; }
table { width:100%; border-collapse:collapse; }
th,td { border:1px solid #000; padding:3px; text-align:center; }
</style>
</head>
<body onload="window.print(); setTimeout(()=>window.close(),800);">

<div class="receipt">
<h3 style="text-align:center">SALES RECEIPT</h3>

<table>
<thead>
<tr>
<th>#</th><th>Qty</th><th>Item</th><th>USD</th><th>LD</th>
</tr>
</thead>
<tbody>
<?php $n=1; foreach($items as $it): ?>
<tr>
<td><?= $n++ ?></td>
<td><?= $it['qty'] ?></td>
<td><?= htmlspecialchars($it['name']) ?></td>
<td><?= number_format($it['amountUSD'],2) ?></td>
<td><?= number_format($it['amountLD'],2) ?></td>
</tr>
<?php endforeach; ?>
<tr><th colspan="3">TOTAL</th><th><?= number_format($usdTotal,2) ?></th><th><?= number_format($ldTotal,2) ?></th></tr>
<tr><th colspan="3">PAID</th><th></th><th><?= number_format($paidLD,2) ?></th></tr>
<tr><th colspan="3">BALANCE</th><th></th><th><?= number_format($balanceLD,2) ?></th></tr>
</tbody>
</table>

<p style="text-align:center;margin-top:8px;">Goods once sold are not returnable</p>
</div>

</body>
</html>
