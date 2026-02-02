<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'sales') exit;

$sale_id = (int)($_GET['sale_id'] ?? 0);

/* SALE */
$sale = $conn->prepare("SELECT * FROM sales WHERE id=?");
$sale->execute([$sale_id]);
$sale = $sale->fetch(PDO::FETCH_ASSOC);
if (!$sale) exit;

/* ITEMS */
$items = $conn->prepare("
    SELECT p.name, si.qty, si.price
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id=?
");
$items->execute([$sale_id]);
$items = $items->fetchAll(PDO::FETCH_ASSOC);

/* SETTINGS */
$settings = $conn->query("SELECT key_name,value FROM settings")
                 ->fetchAll(PDO::FETCH_KEY_PAIR);

$system  = strtoupper($settings['system_name'] ?? 'HARDWARE CENTER');
$address = $settings['store_address'] ?? '';
$phone   = $settings['store_phone'] ?? '';
$motto   = $settings['store_motto'] ?? '';

$logo = "uploads/logo_6970eb3e599562.64430192.jpg";
$sign = "uploads/signature_6970eb3e59e070.79271098.png";

$customer = $sale['customer_name'] ?: 'Walk-in Customer';
$cashier  = $_SESSION['user']['name'];

$total    = (float)$sale['total'];
$discount = (float)$sale['discount'];
$paid     = (float)($sale['paid_amount'] ?? $total);
$net      = $total - $discount;
$balance  = $paid - $net;

/* QR DATA */
$qrData = urlencode("Receipt:$sale_id | Total:$net | Date:".$sale['created_at']);
$qrImg  = "https://api.qrserver.com/v1/create-qr-code/?size=90x90&data=$qrData";
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page{size:58mm auto;margin:0}
body{font-family:Courier New,monospace;font-size:8px;margin:0;padding:4px}
.center{text-align:center}
.bold{font-weight:bold}
hr{border:0;border-top:1px solid #000;margin:3px 0}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #000;padding:1px;height:12px}
th{background:#eee}
.no{width:6%;text-align:center}
.qty{width:8%;text-align:center}
.item{width:26%}
.desc{width:20%}
.unit{width:16%;text-align:right}
.amt{width:24%;text-align:right}
</style>
</head>

<body onload="window.print()">

<div class="center">
    <img src="<?= $logo ?>" height="26"><br>
    <div class="bold"><?= $system ?></div>
    <div><?= $motto ?></div>
    <div><?= $address ?></div>
    <div><?= $phone ?></div>
</div>

<hr>

<div>Receipt: <?= str_pad($sale_id,6,'0',STR_PAD_LEFT) ?></div>
<div>Date: <?= date('d M Y',strtotime($sale['created_at'])) ?></div>
<div>Cashier: <?= $cashier ?></div>
<div>Customer: <b><?= strtoupper($customer) ?></b></div>

<hr>

<table>
<thead>
<tr>
<th class="no">No</th><th class="qty">Qty</th>
<th class="item">Item</th><th class="desc">Desc</th>
<th class="unit">U/P</th><th class="amt">Amt</th>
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

<tr><td colspan="5"><b>TOTAL</b></td><td class="amt"><?= number_format($total,2) ?></td></tr>

<?php if($discount>0): ?>
<tr><td colspan="5"><b>DISCOUNT</b></td><td class="amt">-<?= number_format($discount,2) ?></td></tr>
<?php endif; ?>

<tr><td colspan="5"><b>NET</b></td><td class="amt"><?= number_format($net,2) ?></td></tr>
<tr><td colspan="5"><b>PAID</b></td><td class="amt"><?= number_format($paid,2) ?></td></tr>
<tr><td colspan="5"><b>BALANCE</b></td><td class="amt"><?= number_format($balance,2) ?></td></tr>

</tbody>
</table>

<div class="center" style="margin-top:4px">
    <img src="<?= $qrImg ?>"><br>
    Goods once sold are not returnable
</div>

<div style="display:flex;justify-content:space-between;margin-top:6px">
    <div style="width:45%;text-align:center">
        <div style="border-top:1px solid #000"></div>Customer
    </div>
    <div style="width:45%;text-align:center">
        <img src="<?= $sign ?>" height="16"><br>
        <div style="border-top:1px solid #000"></div>Authorized
    </div>
</div>

</body>
</html>
