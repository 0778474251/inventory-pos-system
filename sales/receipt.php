<?php
ini_set('display_errors',1);
error_reporting(E_ALL);

require __DIR__ . "/../config/db.php";

if (session_status()===PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','sales'])) {
    exit("Unauthorized");
}

/* ================= GET SALE ID ================= */
$sale_id = (int)($_GET['id'] ?? 0);
if ($sale_id <= 0) exit("Invalid Sale ID");

/* ================= FETCH SETTINGS ================= */
try {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $stmt->execute();
    $defaultRate = (float)($stmt->fetchColumn() ?: 185);
} catch(PDOException $e){
    $defaultRate = 185;
}

/* ================= FETCH SALE ================= */
$saleStmt = $conn->prepare("
    SELECT s.*, u.name AS cashier_name
    FROM sales s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
");
$saleStmt->execute([$sale_id]);
$sale = $saleStmt->fetch(PDO::FETCH_ASSOC);
if (!$sale) exit("Sale not found");

/* ================= SALE RATE ================= */
$usd_to_ld = $sale['usd_to_ld_rate'] ?: $defaultRate;

/* ================= FETCH ITEMS ================= */
$itemStmt = $conn->prepare("
    SELECT p.name, p.description, si.qty, si.price, si.currency
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id = ?
");
$itemStmt->execute([$sale_id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= CALCULATIONS ================= */
$usdTotal = 0;
$ldTotal  = 0;

foreach ($items as &$it) {
    if ($it['currency'] === 'USD') {
        $it['amountUSD'] = $it['price'] * $it['qty'];
        $it['amountLD']  = $it['amountUSD'] * $usd_to_ld;
    } else {
        $it['amountLD']  = $it['price'] * $it['qty'];
        $it['amountUSD'] = round($it['amountLD'] / $usd_to_ld, 2);
    }
    $usdTotal += $it['amountUSD'];
    $ldTotal  += $it['amountLD'];
}

/* ================= PAYMENTS ================= */
$paidUSD    = $sale['paid_amount'] / $usd_to_ld;
$paidLD     = $sale['paid_amount'];
$balanceUSD = max($usdTotal - $paidUSD, 0);
$balanceLD  = max($ldTotal - $paidLD, 0);

/* ================= META ================= */
$cashier    = $sale['cashier_name'] ?: 'Cashier';
$customer   = $sale['customer_name'] ?: 'Walk-in Customer';
$created_at = date('d M Y H:i', strtotime($sale['created_at']));

$logo      = 'uploads/logo_6974cbc0bddc9.jpg';
$signature = 'uploads/signature_6974cbc0be6e5.png';

/* ================= RECEIPT BOX ================= */
function receiptBox(string $title, array $items, array $data, bool $black=false) {
    extract($data);
    ob_start(); ?>
    <div class="receipt-box <?= $black ? 'black' : 'color' ?>">
        <!-- Watermark -->
        <div class="watermark">
            <img src="<?= htmlspecialchars($logo) ?>" alt="Watermark">
        </div>

        <div class="header">
            <img src="<?= htmlspecialchars($logo) ?>" class="logo" <?= $black ? 'style="filter:grayscale(100%)"' : '' ?> >
            <div class="store-info">
                <div class="name">ESTON HARDWARE CENTER</div>
                <div>General Merchandise & Electrical Fixture</div>
                <div>Marshall Road, Lower Margibi County</div>
                <div>Cell: 0777-570-126 / 0778-548-885</div>
            </div>
        </div>

        <div class="divider"></div>

        <div class="receipt-title"><?= strtoupper($title) ?></div>

        <div class="receipt-info">
            Receipt #: <b><?= str_pad($sale_id, 6, '0', STR_PAD_LEFT) ?></b><br>
            Date: <?= $created_at ?><br>
            Cashier: <?= strtoupper(htmlspecialchars($cashier)) ?><br>
            Customer: <b><?= strtoupper(htmlspecialchars($customer)) ?></b>
        </div>

        <div class="divider"></div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Qty</th>
                    <th>Description</th>
                    <th>Unit (USD)</th>
                    <th>USD Amt</th>
                    <th>LD Amt</th>
                </tr>
            </thead>
            <tbody>
            <?php $n=1; foreach ($items as $it): ?>
                <tr>
                    <td><?= $n++ ?></td>
                    <td><?= (int)$it['qty'] ?></td>
                    <td>
                        <b><?= strtoupper(htmlspecialchars($it['name'])) ?></b><br>
                        <small><?= htmlspecialchars($it['description']) ?></small>
                    </td>
                    <td><?= number_format($it['price'],2) ?> <?= $it['currency'] ?></td>
                    <td><?= number_format($it['amountUSD'],2) ?></td>
                    <td><?= number_format($it['amountLD'],2) ?></td>
                </tr>
            <?php endforeach; ?>

            <tr class="total">
                <td colspan="4">TOTAL</td>
                <td><?= number_format($usdTotal,2) ?></td>
                <td><?= number_format($ldTotal,2) ?></td>
            </tr>

            <tr class="paid">
                <td colspan="4">PAID</td>
                <td><?= number_format($paidUSD,2) ?></td>
                <td><?= number_format($paidLD,2) ?></td>
            </tr>

            <tr class="balance">
                <td colspan="4">BALANCE</td>
                <td><?= number_format($balanceUSD,2) ?></td>
                <td><?= number_format($balanceLD,2) ?></td>
            </tr>

            <tr class="rate">
                <td colspan="6">USD → LD Rate used: <b><?= number_format($usd_to_ld, 2) ?></b></td>
            </tr>
            </tbody>
        </table>

        <div class="footer">Goods once sold are not returnable</div>

        <div class="signatures">
            <div class="sign-block">
                <div class="line"></div>
                <div>Customer</div>
            </div>
            <div class="sign-block">
                <img src="<?= htmlspecialchars($signature) ?>" class="signature" <?= $black ? 'style="filter:grayscale(100%)"' : '' ?> >
                <div class="line"></div>
                <div>Authorized</div>
            </div>
        </div>
    </div>
<?php return ob_get_clean(); }
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Receipt</title>
<style>
@page { size:A4; margin:10mm; }
body { font-family:Arial; font-size:11px; margin:0; }

/* Print area with dashed cut line */
.print-area { display:grid; grid-template-columns:1fr 1fr; gap:8mm; position:relative; }
.print-area::before {
    content: "";
    position: absolute;
    top:0;
    bottom:0;
    left:50%;
    border-left: 2px dashed #000;
    z-index:1;
}

/* Base Receipt */
.receipt-box { border:1px solid #000; padding:6px; display:flex; flex-direction:column; border-radius:6px; background:#fff; position:relative; z-index:2; }
.header { display:flex; gap:6px; }
.logo { max-height:45px; }
.store-info { font-size:10px; line-height:1.1; }
.name { font-weight:bold; font-size:13px; color:#1f2937; }
.divider { height:1px; background:#000; margin:3px 0; }
.receipt-title { text-align:center; font-weight:bold; margin:4px 0; font-size:14px; }
table { width:100%; border-collapse:collapse; margin-top:4px; font-size:10px; }
th, td { border:1px solid #000; padding:3px; text-align:center; }
th { background:#e2e8f0; color:#1f2937; }
.total td { background:#dbeafe; font-weight:bold; }
.paid td { background:#dcfce7; font-weight:bold; }
.balance td { background:#fee2e2; font-weight:bold; color:#b91c1c; }
.rate td { background:#f3f4f6; font-weight:bold; text-align:center; color:#1f2937; }

.footer { text-align:center; margin-top:6px; font-weight:bold; font-size:10px; color:#1f2937; }

.signatures { display:flex; justify-content:space-between; margin-top:6px; }
.sign-block { display:flex; flex-direction:column; align-items:center; }
.sign-block .line { border-top:1px solid #000; width:120px; margin-bottom:2px; }
.signature { max-height:35px; max-width:120px; object-fit:contain; margin-bottom:2px; }

/* Watermark */
.receipt-box .watermark { position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); opacity:0.05; z-index:0; }
.receipt-box .watermark img { max-width:150px; max-height:150px; object-fit:contain; }

/* Black Receipt (Carbon Copy) */
.receipt-box.black th, .receipt-box.black td { background:#fff; color:#000; }
.receipt-box.black .total td, .receipt-box.black .paid td, .receipt-box.black .balance td, .receipt-box.black .rate td { background:#fff; color:#000; }
.receipt-box.black .divider, .receipt-box.black .receipt-title, .receipt-box.black .store-info, .receipt-box.black .footer { color:#000; }
</style>
</head>
<body onload="window.print(); setTimeout(()=>window.close(),700);">
<div class="print-area">
    <?= receiptBox('Sales Receipt', $items, get_defined_vars(), true) ?>
    <?= receiptBox('Cash Receipt',  $items, get_defined_vars(), false) ?>
</div>
</body>
</html>
