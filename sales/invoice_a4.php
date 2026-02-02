<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'sales') exit;

$sale_id = (int)($_GET['sale_id'] ?? 0);

/* ================= SALE ================= */
$stmt = $conn->prepare("SELECT * FROM sales WHERE id=?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$sale) exit;

/* ================= ITEMS ================= */
$items = $conn->prepare("
    SELECT p.name, si.qty, si.price
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id=?
");
$items->execute([$sale_id]);
$items = $items->fetchAll(PDO::FETCH_ASSOC);

/* ================= SETTINGS ================= */
$settings = $conn->query("SELECT key_name,value FROM settings")
                 ->fetchAll(PDO::FETCH_KEY_PAIR);

$system  = strtoupper($settings['system_name'] ?? 'HARDWARE CENTER');
$motto   = $settings['store_motto'] ?? '';
$address = $settings['store_address'] ?? '';
$phone   = $settings['store_phone'] ?? '';

/* ================= DATA ================= */
$customer = $sale['customer_name'] ?: 'Walk-in Customer';
$cashier  = $_SESSION['user']['name'] ?? 'Cashier';

$total    = (float)$sale['total'];
$discount = (float)($sale['discount'] ?? 0);
$paid     = (float)($sale['paid_amount'] ?? $total);
$net      = $total - $discount;
$balance  = $paid - $net;

/* ================= ASSETS ================= */
$logo = "uploads/logo_6970eb3e599562.64430192.jpg";
$sign = "uploads/signature_6970eb3e59e070.79271098.png";
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Invoice</title>

<style>
/* ================= PAGE SETUP ================= */
@page { size: A4; margin: 20mm; }

html, body {
    margin: 0;            /* Remove default margins */
    padding: 0;
    height: auto;         /* Prevent vertical centering */
    font-family: Arial, sans-serif;
    font-size: 12px;
    color: #000;
}

/* ===== HEADER ===== */
.header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-bottom:3px solid #2c6fb2;
    padding-bottom:10px;
}
.header img { height:70px; }
.company {
    text-align:right;
}
.company .name { font-size:20px; font-weight:bold; letter-spacing:1px; }
.company .motto { font-size:12px; color:#555; }
.company .info { font-size:11px; }

/* ===== TITLE ===== */
.title {
    text-align:center;
    margin:20px 0;
    font-size:18px;
    font-weight:bold;
    text-decoration:underline;
}

/* ===== META ===== */
.meta {
    display:flex;
    justify-content:space-between;
    margin-bottom:15px;
}
.meta div { font-size:12px; }

/* ===== TABLE ===== */
table {
    width:100%;
    border-collapse:collapse;
}
th, td {
    border:1px solid #000;
    padding:6px;
}
th {
    background:#f0f0f0;
    text-align:center;
}
td { vertical-align:top; }

.no   { width:5%; text-align:center; }
.qty  { width:8%; text-align:center; }
.item { width:22%; }
.desc { width:25%; }
.unit { width:15%; text-align:right; }
.amt  { width:15%; text-align:right; }

/* ===== TOTALS ===== */
.totals {
    width:40%;
    margin-left:auto;
    margin-top:15px;
}
.totals td {
    border:none;
    padding:4px;
}
.totals .label { text-align:right; }
.totals .value { text-align:right; font-weight:bold; }

/* ===== FOOTER ===== */
.note {
    margin-top:20px;
    font-size:11px;
}
.signature {
    margin-top:50px;
    display:flex;
    justify-content:space-between;
}
.sig-box {
    width:40%;
    text-align:center;
}
.sig-line {
    border-top:1px solid #000;
    margin-top:40px;
}
.sig-box img { height:40px; margin-bottom:5px; }
</style>
</head>

<body onload="window.print()">

<!-- HEADER -->
<div class="header">
    <img src="<?= $logo ?>">
    <div class="company">
        <div class="name"><?= $system ?></div>
        <div class="motto"><?= $motto ?></div>
        <div class="info"><?= $address ?></div>
        <div class="info">Tel: <?= $phone ?></div>
    </div>
</div>

<!-- TITLE -->
<div class="title">SALES INVOICE</div>

<!-- META -->
<div class="meta">
    <div>
        <strong>Invoice No:</strong> <?= str_pad($sale_id,6,'0',STR_PAD_LEFT) ?><br>
        <strong>Date:</strong> <?= date('d M Y', strtotime($sale['created_at'])) ?><br>
        <strong>Cashier:</strong> <?= strtoupper($cashier) ?>
    </div>
    <div>
        <strong>Customer:</strong><br>
        <?= strtoupper($customer) ?>
    </div>
</div>

<!-- TABLE -->
<table>
<thead>
<tr>
    <th class="no">No.</th>
    <th class="qty">Qty</th>
    <th class="item">Item</th>
    <th class="desc">Description</th>
    <th class="unit">Unit Price</th>
    <th class="amt">Amount</th>
</tr>
</thead>
<tbody>

<?php $n=1; foreach($items as $i): ?>
<tr>
    <td class="no"><?= $n++ ?></td>
    <td class="qty"><?= $i['qty'] ?></td>
    <td class="item"><?= strtoupper($i['name']) ?></td>
    <td class="desc">—</td>
    <td class="unit"><?= number_format($i['price'],2) ?></td>
    <td class="amt"><?= number_format($i['qty']*$i['price'],2) ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

<!-- TOTALS -->
<table class="totals">
<tr>
    <td class="label">TOTAL:</td>
    <td class="value"><?= number_format($total,2) ?></td>
</tr>
<?php if($discount > 0): ?>
<tr>
    <td class="label">DISCOUNT:</td>
    <td class="value">-<?= number_format($discount,2) ?></td>
</tr>
<?php endif; ?>
<tr>
    <td class="label">NET TOTAL:</td>
    <td class="value"><?= number_format($net,2) ?></td>
</tr>
<tr>
    <td class="label">AMOUNT PAID:</td>
    <td class="value"><?= number_format($paid,2) ?></td>
</tr>
<tr>
    <td class="label">BALANCE:</td>
    <td class="value"><?= number_format($balance,2) ?></td>
</tr>
</table>

<!-- FOOTER -->
<div class="note">
    <strong>Note:</strong> Goods once sold are not returnable.
</div>

<div class="signature">
    <div class="sig-box">
        <div class="sig-line"></div>
        Customer Signature
    </div>
    <div class="sig-box">
        <img src="<?= $sign ?>"><br>
        <div class="sig-line"></div>
        Authorized Signature
    </div>
</div>

</body>
</html>
