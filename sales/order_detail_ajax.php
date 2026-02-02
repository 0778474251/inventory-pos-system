<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Only admin or sales
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','sales'])) {
    http_response_code(403);
    exit('Access denied');
}

$order_id = (int)($_GET['id'] ?? 0);
if (!$order_id) exit('Invalid order ID');

// Fetch USD to LD rate
try {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $stmt->execute();
    $usd_to_ld = (float)($stmt->fetchColumn() ?: 185);
} catch(PDOException $e){
    $usd_to_ld = 185;
}

// Fetch sale
$stmt = $conn->prepare("
    SELECT s.id, s.paid_amount, s.customer_name, s.created_at, u.name AS salesperson
    FROM sales s
    JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) exit('Order not found');

// Fetch items
$stmt = $conn->prepare("
    SELECT p.name, p.description, p.price, p.currency, si.qty
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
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

$paidUSD    = $order['paid_amount'] / $usd_to_ld;
$paidLD     = $order['paid_amount'];
$balanceUSD = max($usdTotal - $paidUSD, 0);
$balanceLD  = $balanceUSD * $usd_to_ld;
?>

<div class="order-card-header">
    <h5>Order #<?= $order['id'] ?></h5>
    <span><?= date('d M Y H:i', strtotime($order['created_at'])) ?></span>
</div>
<div class="order-card-details">
    <div><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></div>
    <div><strong>Salesperson:</strong> <?= htmlspecialchars($order['salesperson']) ?></div>
</div>

<table class="table table-sm table-bordered mt-2">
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
                <b><?= htmlspecialchars($it['name']) ?></b><br>
                <small><?= htmlspecialchars($it['description']) ?></small>
            </td>
            <td><?= number_format($it['price'],2) ?> <?= $it['currency'] ?></td>
            <td><?= number_format($it['amountUSD'],2) ?></td>
            <td><?= number_format($it['amountLD'],2) ?></td>
        </tr>
    <?php endforeach; ?>

    <tr class="total">
        <td colspan="4"><strong>TOTAL</strong></td>
        <td><?= number_format($usdTotal,2) ?></td>
        <td><?= number_format($ldTotal,2) ?></td>
    </tr>
    <tr class="paid">
        <td colspan="4"><strong>PAID</strong></td>
        <td><?= number_format($paidUSD,2) ?></td>
        <td><?= number_format($paidLD,2) ?></td>
    </tr>
    <tr class="balance">
        <td colspan="4"><strong>BALANCE</strong></td>
        <td><?= number_format($balanceUSD,2) ?></td>
        <td><?= number_format($balanceLD,2) ?></td>
    </tr>
    </tbody>
</table>
