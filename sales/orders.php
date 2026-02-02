<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Only admin or sales
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','sales'])) {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'] ?? 'Sales';

// Fetch USD to LD rate
try {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $stmt->execute();
    $usd_to_ld = (float)($stmt->fetchColumn() ?: 185);
} catch(PDOException $e){
    $usd_to_ld = 185;
}

// Filters
$search    = $_GET['search'] ?? '';
$from_date = $_GET['from_date'] ?? '';
$to_date   = $_GET['to_date'] ?? '';

// === DASHBOARD STATS ===
$totalOrders = (int)$conn->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$salesStmt = $conn->query("SELECT id, paid_amount FROM sales");
$allSales = $salesStmt->fetchAll(PDO::FETCH_ASSOC);

$totalUSD = $totalLD = $paidUSD = $paidLD = 0;
foreach ($allSales as $sale) {
    $paid = (float)($sale['paid_amount'] ?? 0);
    $paidLD += $paid;
    $paidUSD += $paid / $usd_to_ld;

    $itemStmt = $conn->prepare("SELECT p.price, p.currency, si.qty FROM sale_items si JOIN products p ON p.id = si.product_id WHERE si.sale_id = ?");
    $itemStmt->execute([$sale['id']]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $it) {
        $qty = (float)($it['qty'] ?? 0);
        $price = (float)($it['price'] ?? 0);
        $currency = $it['currency'] ?? 'USD';
        if ($currency === 'USD') {
            $totalUSD += $price * $qty;
            $totalLD  += $price * $qty * $usd_to_ld;
        } else {
            $totalLD  += $price * $qty;
            $totalUSD += ($price * $qty) / $usd_to_ld;
        }
    }
}

// Today's sales
$todayStmt = $conn->query("SELECT id FROM sales WHERE DATE(created_at)=CURDATE()");
$todaySalesRows = $todayStmt->fetchAll(PDO::FETCH_ASSOC);

$todayUSD = $todayLD = 0;
foreach ($todaySalesRows as $sale) {
    $itemStmt = $conn->prepare("SELECT p.price, p.currency, si.qty FROM sale_items si JOIN products p ON p.id = si.product_id WHERE si.sale_id = ?");
    $itemStmt->execute([$sale['id']]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $it) {
        $qty = (float)($it['qty'] ?? 0);
        $price = (float)($it['price'] ?? 0);
        $currency = $it['currency'] ?? 'USD';
        if ($currency === 'USD') {
            $todayUSD += $price * $qty;
            $todayLD  += $price * $qty * $usd_to_ld;
        } else {
            $todayLD  += $price * $qty;
            $todayUSD += ($price * $qty) / $usd_to_ld;
        }
    }
}

// Cash balance & Amount Owed
$cashUSD = $paidUSD;
$cashLD  = $paidLD;
$owedUSD = max($totalUSD - $cashUSD, 0);
$owedLD  = max($totalLD - $cashLD, 0);

// === HANDLE MESSAGES ===
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Orders Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* --- Styles --- */
body { font-family:'Inter',sans-serif; background:#f5f6fa; margin:0; font-size:14px; color:#333; }
.wrapper { display:flex; min-height:100vh; }
.sidebar { width:200px; background:#1e293b; color:#fff; position:fixed; top:0; left:0; height:100%; display:flex; flex-direction:column; padding-top:60px; }
.sidebar a { padding:12px 18px; color:#cbd5e1; text-decoration:none; display:flex; align-items:center; margin:3px 8px; border-radius:6px; transition:0.2s; font-size:14px; }
.sidebar a i { margin-right:8px; font-size:14px; }
.sidebar a.active, .sidebar a:hover { background:#3b82f6; color:#fff; }
.topnav { height:55px; position:fixed; top:0; left:200px; right:0; background:#fff; display:flex; align-items:center; justify-content:space-between; padding:0 20px; border-bottom:1px solid #e5e7eb; z-index:1000; font-size:14px; }
.topnav h4 { margin:0; font-weight:600; font-size:16px; color:#111827; }
.topnav div span { font-weight:500; }
.topnav div a { margin-left:12px; text-decoration:none; color:#3b82f6; font-size:13px; }
.content { margin-left:200px; margin-top:65px; padding:20px; }
.stats-cards { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px; }
.stats-card { flex:1; min-width:150px; background:#fff; border-radius:10px; padding:18px; box-shadow:0 2px 12px rgba(0,0,0,0.08); display:flex; align-items:center; gap:12px; transition:0.3s; font-size:13px; }
.stats-card:hover { box-shadow:0 4px 18px rgba(0,0,0,0.12); }
.stats-card i { font-size:28px; }
.stats-card .stat-info span:first-child { font-weight:600; font-size:13px; color:#374151; }
.stats-card .stat-info span:last-child { font-size:12px; color:#1f2937; margin-top:2px; }
.stats-card.total-orders { background:#fef3c7; color:#92400e; }
.stats-card.total-sales { background:#d1fae5; color:#065f46; }
.stats-card.today-sales { background:#bfdbfe; color:#1e3a8a; }
.stats-card.cash-balance { background:#fcd34d; color:#78350f; }
.stats-card.amount-owed { background:#fee2e2; color:#991b1b; }
.filters { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:15px; }
.filters input, .filters button, .filters a { height:36px; font-size:13px; }
.orders-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:12px; }
.order-card { background:#fff; border-radius:10px; padding:16px; box-shadow:0 2px 10px rgba(0,0,0,0.06); transition:0.3s; cursor:pointer; font-size:13px; }
.order-card:hover { box-shadow:0 4px 18px rgba(0,0,0,0.12); transform:translateY(-1px); }
.order-card-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
.order-card-header h5 { margin:0; font-size:14px; font-weight:600; color:#111827; }
.order-card-details div { margin:2px 0; font-size:12px; color:#4b5563; }
.order-card-footer { display:flex; justify-content:flex-end; gap:5px; margin-top:8px; }
.order-card-footer button { padding:5px 10px; border:none; border-radius:5px; font-size:12px; font-weight:500; cursor:pointer; transition:0.3s; }
.order-card-footer button.view { background:#3b82f6; color:#fff; }
.order-card-footer button.print { background:#10b981; color:#fff; }
.order-card-footer button.pay { background:#f59e0b; color:#fff; }
.order-card-footer button.view:hover { background:#2563eb; }
.order-card-footer button.print:hover { background:#059669; }
.order-card-footer button.pay:hover { background:#b45309; }
#orderPanel { position:fixed; top:0; right:-100%; width:380px; max-width:100%; height:100%; background:#fff; box-shadow:-6px 0 20px rgba(0,0,0,0.08); transition:0.4s; z-index:1050; overflow-y:auto; padding:20px; font-size:13px; }
#orderPanel.active { right:0; }
#orderPanel .close-panel { cursor:pointer; font-size:20px; color:#3b82f6; font-weight:600; float:right; }
#orderPanel h5 { margin-top:0; margin-bottom:15px; font-size:16px; font-weight:600; color:#111827; }
#orderPanel table th, #orderPanel table td { text-align:center; vertical-align:middle; font-size:12px; }
@media(max-width:768px){ 
    .sidebar{ display:none; } 
    .topnav{ left:0; padding:0 10px; width:100%; } 
    .content{ margin-left:0; padding:15px; } 
    .stats-cards { flex-direction:column; } 
    .orders-grid { grid-template-columns:1fr; } 
}
</style>
</head>
<body>
<div class="wrapper">
    <div class="sidebar">
        <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="pos.php"><i class="fas fa-cash-register"></i> POS</a>
        <a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
        <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="topnav">
        <h4>Orders Dashboard</h4>
        <div>
            <span>Welcome, <strong><?= htmlspecialchars($name) ?></strong></span>
            <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="content container-fluid">

        <?php if($message): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stats-card total-orders">
                <i class="fas fa-shopping-cart"></i>
                <div class="stat-info">
                    <span>Total Orders</span>
                    <span id="totalOrders"><?= $totalOrders ?></span>
                </div>
            </div>
            <div class="stats-card total-sales">
                <i class="fas fa-dollar-sign"></i>
                <div class="stat-info">
                    <span>Total Sales</span>
                    <span id="totalSales">USD $<?= number_format($totalUSD,2) ?> / LD <?= number_format($totalLD,2) ?></span>
                </div>
            </div>
            <div class="stats-card today-sales">
                <i class="fas fa-calendar-day"></i>
                <div class="stat-info">
                    <span>Today's Sales</span>
                    <span>USD $<?= number_format($todayUSD,2) ?> / LD <?= number_format($todayLD,2) ?></span>
                </div>
            </div>
            <div class="stats-card cash-balance">
                <i class="fas fa-wallet"></i>
                <div class="stat-info">
                    <span>Cash Balance</span>
                    <span id="cashBalance">USD $<?= number_format($cashUSD,2) ?> / LD <?= number_format($cashLD,2) ?></span>
                </div>
            </div>
            <div class="stats-card amount-owed">
                <i class="fas fa-money-bill-wave"></i>
                <div class="stat-info">
                    <span>Amount Owed</span>
                    <span id="amountOwed">USD $<?= number_format($owedUSD,2) ?> / LD <?= number_format($owedLD,2) ?></span>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" class="filters" id="filtersForm">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search by Order ID or Salesperson">
            <input type="date" name="from_date" value="<?= htmlspecialchars($from_date) ?>" class="form-control">
            <input type="date" name="to_date" value="<?= htmlspecialchars($to_date) ?>" class="form-control">
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i> Filter</button>
            <a href="orders.php" class="btn btn-secondary"><i class="fas fa-sync me-1"></i> Reset</a>
        </form>

        <!-- Orders Grid -->
        <div class="orders-grid" id="ordersGrid"></div>
    </div>

    <!-- Sliding Panel -->
    <div id="orderPanel">
        <span class="close-panel" onclick="closePanel()">&times;</span>
        <div id="panelContent"></div>
    </div>
</div>

<script>
let page = 1, loading = false;
const ordersGrid = document.getElementById('ordersGrid');

function fetchOrders(reset=false){
    if(loading) return;
    loading = true;
    if(reset){ ordersGrid.innerHTML=''; page=1; }

    const formData = new FormData(document.getElementById('filtersForm'));
    const params = new URLSearchParams(formData);
    params.append('page', page);

    fetch('orders_ajax.php?'+params.toString())
        .then(res=>res.text())
        .then(html=>{
            if(html.trim()===''){ window.removeEventListener('scroll', handleScroll); }
            else { ordersGrid.insertAdjacentHTML('beforeend', html); page++; }
            loading = false;
        });
}

function openPanel(orderId){
    const panel = document.getElementById('orderPanel');
    panel.classList.add('active');
    fetch('order_detail_ajax.php?id='+orderId)
        .then(res=>res.text())
        .then(html=>{ document.getElementById('panelContent').innerHTML = html; });
}

function printOrder(orderId){
    window.open('receipt.php?id='+orderId, '_blank');
}

function closePanel(){ document.getElementById('orderPanel').classList.remove('active'); }

function payBalance(orderId, balanceLD){
    if(balanceLD <= 0){ alert("No balance left to pay"); return; }
    let amount = parseFloat(prompt(`Enter payment amount (max LD ${balanceLD.toFixed(2)}):`));
    if(isNaN(amount) || amount<=0){ alert("Invalid amount"); return; }
    if(amount > balanceLD){ alert("Cannot pay more than balance"); return; }

    fetch('pay_balance.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({order_id:orderId, amount:amount})
    }).then(res=>res.json())
      .then(data=>{
        if(data.success){
            alert("Payment successful!");
            document.getElementById('totalSales').innerText = `USD $${data.totalUSD} / LD ${data.totalLD}`;
            document.getElementById('cashBalance').innerText = `USD $${data.cashUSD} / LD ${data.cashLD}`;
            document.getElementById('amountOwed').innerText = `USD $${data.owedUSD} / LD ${data.owedLD}`;
            fetchOrders(true);
        } else {
            alert("Error: "+data.message);
        }
    });
}

document.getElementById('filtersForm').addEventListener('submit', e=>{
    e.preventDefault();
    fetchOrders(true);
});

function handleScroll(){
    if(window.innerHeight + window.scrollY >= document.body.offsetHeight - 200){ fetchOrders(); }
}
window.addEventListener('scroll', handleScroll);

// Initial load
fetchOrders();
</script>
</body>
</html>
