<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Only admin or sales
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','sales'])) {
    http_response_code(403);
    exit('Access denied');
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$search    = trim($_GET['search'] ?? '');
$from_date = $_GET['from_date'] ?? '';
$to_date   = $_GET['to_date'] ?? '';

$where = [];
$params = [];

// Search by order ID or salesperson
if ($search !== '') {
    $where[] = "(s.id LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Date filters
if ($from_date !== '') {
    $where[] = "DATE(s.created_at) >= ?";
    $params[] = $from_date;
}
if ($to_date !== '') {
    $where[] = "DATE(s.created_at) <= ?";
    $params[] = $to_date;
}

$whereSQL = $where ? "WHERE ".implode(" AND ", $where) : "";

// Fetch USD to LD rate
try {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $stmt->execute();
    $usd_to_ld = (float)($stmt->fetchColumn() ?: 185);
} catch(PDOException $e){
    $usd_to_ld = 185;
}

// Fetch sales
$sql = "
    SELECT s.id, s.paid_amount, s.customer_name, s.created_at, u.name AS salesperson
    FROM sales s
    JOIN users u ON u.id = s.user_id
    $whereSQL
    ORDER BY s.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$sales) exit; // no more orders

foreach ($sales as $sale):
    // Fetch sale items
    $itemStmt = $conn->prepare("
        SELECT p.price, p.currency, si.qty
        FROM sale_items si
        JOIN products p ON p.id = si.product_id
        WHERE si.sale_id = ?
    ");
    $itemStmt->execute([$sale['id']]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    $usdTotal = 0;
    $ldTotal  = 0;
    foreach ($items as $it) {
        $qty = (float)$it['qty'];
        $price = (float)$it['price'];
        if ($it['currency'] === 'USD') {
            $usdTotal += $price * $qty;
            $ldTotal  += $price * $qty * $usd_to_ld;
        } else {
            $ldTotal  += $price * $qty;
            $usdTotal += ($price * $qty) / $usd_to_ld;
        }
    }

    $paidLD  = (float)$sale['paid_amount'];
    $paidUSD = $paidLD / $usd_to_ld;

    $balanceLD  = max($ldTotal - $paidLD, 0);
    $balanceUSD = max($usdTotal - $paidUSD, 0);
?>
<div class="order-card">
    <div class="order-card-header">
        <h5>Order #<?= $sale['id'] ?></h5>
        <span><?= date('d M Y H:i', strtotime($sale['created_at'])) ?></span>
    </div>
    <div class="order-card-details">
        <div><strong>Customer:</strong> <?= htmlspecialchars($sale['customer_name']) ?></div>
        <div><strong>Salesperson:</strong> <?= htmlspecialchars($sale['salesperson']) ?></div>
        <div><strong>Total:</strong> USD $<?= number_format($usdTotal,2) ?> / LD <?= number_format($ldTotal,2) ?></div>
        <div><strong>Paid:</strong> USD $<?= number_format($paidUSD,2) ?> / LD <?= number_format($paidLD,2) ?></div>
        <div><strong>Balance:</strong> 
            <span id="balance-<?= $sale['id'] ?>">USD $<?= number_format($balanceUSD,2) ?> / LD <?= number_format($balanceLD,2) ?></span>
        </div>
    </div>
    <div class="order-card-footer">
        <button class="view" onclick="openPanel(<?= $sale['id'] ?>)">View</button>
        <button class="print" onclick="printOrder(<?= $sale['id'] ?>)">Print</button>
        <?php if($balanceLD > 0): ?>
        <button class="pay" onclick="payBalance(<?= $sale['id'] ?>, <?= $balanceLD ?>, <?= $usd_to_ld ?>)">Pay Balance</button>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<script>
function payBalance(orderId, balanceLD, usdRate){
    if(balanceLD <= 0){ alert("No balance left to pay"); return; }

    let amount = parseFloat(prompt(`Enter payment amount (max LD ${balanceLD.toFixed(2)}):`));
    if(isNaN(amount) || amount <= 0){ alert("Invalid amount"); return; }
    if(amount > balanceLD){ alert("Cannot pay more than the balance"); return; }

    fetch('pay_balance.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({order_id: orderId, amount: amount})
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            alert("Payment successful!");

            // Update order card balance
            const balanceSpan = document.getElementById('balance-' + orderId);
            if(balanceSpan){
                balanceSpan.innerText = `USD $${(data.new_balance_ld / usdRate).toFixed(2)} / LD ${data.new_balance_ld.toFixed(2)}`;
            }

            // Update dashboard totals if IDs exist
            const totalSales = document.getElementById('totalSales');
            const cashBalance = document.getElementById('cashBalance');
            const amountOwed  = document.getElementById('amountOwed');

            if(totalSales && cashBalance && amountOwed){
                totalSales.innerText = `USD $${data.totalUSD.toFixed(2)} / LD ${data.totalLD.toFixed(2)}`;
                cashBalance.innerText = `USD $${(data.cashUSD).toFixed(2)} / LD ${data.cashLD.toFixed(2)}`;
                amountOwed.innerText  = `USD $${data.owedUSD.toFixed(2)} / LD ${data.owedLD.toFixed(2)}`;
            }

        } else {
            alert("Error: " + data.message);
        }
    });
}
</script>
