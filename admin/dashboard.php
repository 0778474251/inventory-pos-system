<?php
declare(strict_types=1);
require_once __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
$allowed_roles = ['admin', 'sales'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    header("Location: ../auth/login.php");
    exit;
}

$userName = htmlspecialchars($_SESSION['user']['name'], ENT_QUOTES, 'UTF-8');
$userRole = $_SESSION['user']['role'];

/* ================= SETTINGS ================= */
$settingsStmt = $conn->query("SELECT key_name, value FROM settings");
$settings = $settingsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$defaultRate = isset($settings['usd_to_ld']) ? (float)$settings['usd_to_ld'] : 185;

/* ================= DASHBOARD DATA ================= */
$totalOrders = (int)$conn->query("SELECT COUNT(*) FROM sales")->fetchColumn();

$salesStmt = $conn->query("
    SELECT total, paid_amount, balance, usd_to_ld_rate, status, created_at
    FROM sales
");
$salesData = $salesStmt->fetchAll(PDO::FETCH_ASSOC);

$totalPaidLD = $totalPaidUSD = 0;
$totalOutstandingLD = $totalOutstandingUSD = 0;
$todayPaidLD = 0;

foreach ($salesData as $sale) {
    $rate = (float)($sale['usd_to_ld_rate'] ?: $defaultRate);
    $paid = (float)$sale['paid_amount'];
    $balance = (float)$sale['balance'];

    $totalPaidLD += $paid;
    $totalPaidUSD += $paid / $rate;

    $totalOutstandingLD += $balance;
    $totalOutstandingUSD += $balance / $rate;

    if (date('Y-m-d', strtotime($sale['created_at'])) === date('Y-m-d')) {
        $todayPaidLD += $paid;
    }
}

/* ================= RECENT SALES ================= */
$recentSales = $conn->query("
    SELECT customer_name, total_ld, total_usd, status, created_at
    FROM sales
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= HELPERS ================= */
function money($v): string {
    return number_format((float)$v, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard - Inventory System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
body { font-family:'Inter',sans-serif; background:#f5f7fa; margin:0; }
.wrapper { display:flex; min-height:100vh; }

/* SIDEBAR */
.sidebar {
    width:250px; background:#1e293b; color:#fff;
    padding-top:20px; position:fixed; height:100%;
    display:flex; flex-direction:column; overflow-y:auto;
}
.sidebar h2 { text-align:center; margin-bottom:30px; font-size:22px; font-weight:600; }
.sidebar .section {
    padding:12px 25px; font-size:12px;
    text-transform:uppercase; color:#94a3b8; margin-top:15px;
}
.sidebar a {
    display:block; padding:12px 25px;
    color:#cbd5e1; text-decoration:none;
    margin:4px 10px; border-radius:6px; transition:0.2s;
}
.sidebar a.active, .sidebar a:hover {
    background:#2563eb; color:#fff;
}
.sidebar .footer { margin-top:auto; }

/* MAIN */
.main { flex:1; margin-left:250px; padding:30px; }

/* TOPBAR */
.topbar {
    background:#fff; padding:20px 30px;
    border-radius:8px; margin-bottom:25px;
    box-shadow:0 3px 10px rgba(0,0,0,.05);
    display:flex; justify-content:space-between;
    align-items:center;
}

/* CARDS */
.cards {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px; margin-bottom:30px;
}
.card {
    background:#fff; padding:25px;
    border-radius:12px; text-align:center;
    box-shadow:0 4px 15px rgba(0,0,0,.05);
}
.card i { font-size:34px; color:#2563eb; margin-bottom:12px; }
.card h3 { font-size:26px; margin-bottom:5px; }

/* TABLE */
.table {
    background:#fff; border-radius:12px;
    box-shadow:0 4px 10px rgba(0,0,0,.03);
}
.status-paid { color:#16a34a; font-weight:700; }
.status-pending { color:#facc15; font-weight:700; }
.status-cancelled { color:#dc2626; font-weight:700; }
</style>
</head>
<body>
<div class="wrapper">

<!-- SIDEBAR -->
<aside class="sidebar">
    <h2>Inventory System</h2>
    <?php
    // Sidebar links
    $sidebarLinks = [
        'Main' => [
            ['label' => 'Dashboard', 'icon' => 'fa-home', 'href' => 'dashboard.php', 'roles' => ['admin','sales']],
            ['label' => 'Products', 'icon' => 'fa-boxes', 'href' => 'products.php', 'roles' => ['admin','sales']],
            ['label' => 'Sales Report', 'icon' => 'fa-chart-line', 'href' => 'sale_report.php', 'roles' => ['admin','sales']],
            ['label' => 'Sales by Rate', 'icon' => 'fa-chart-bar', 'href' => 'sale_report_rate.php', 'roles' => ['admin','sales']],
        ],
        'Admin Tools' => [
            ['label' => 'Users', 'icon' => 'fa-users', 'href' => 'users.php', 'roles' => ['admin']],
            ['label' => 'System Settings', 'icon' => 'fa-cogs', 'href' => 'settings.php', 'roles' => ['admin']],
            ['label' => 'Backup Manager', 'icon' => 'fa-database', 'href' => 'backup_manager.php', 'roles' => ['admin']],
            ['label' => 'Reset Database', 'icon' => 'fa-exclamation-triangle', 'href' => 'reset_database.php', 'roles' => ['admin'], 'confirm' => true],
        ],
        'Account' => [
            ['label' => 'Logout', 'icon' => 'fa-sign-out-alt', 'href' => '../auth/logout.php', 'roles' => ['admin','sales']],
        ]
    ];

    foreach ($sidebarLinks as $section => $links):
        echo "<div class='section'>{$section}</div>";
        foreach ($links as $link):
            if (in_array($userRole, $link['roles'])):
                $active = basename($_SERVER['PHP_SELF']) === $link['href'] ? 'active' : '';
                $confirm = isset($link['confirm']) && $link['confirm'] ? "onclick=\"return confirm('WARNING: This will reset the database. Continue?')\"" : '';
                echo "<a class='{$active}' href='{$link['href']}' {$confirm}><i class='fa {$link['icon']} me-2'></i> {$link['label']}</a>";
            endif;
        endforeach;
    endforeach;
    ?>
</aside>

<!-- MAIN -->
<main class="main">
<div class="topbar">
    <div>
        <h4>Dashboard</h4>
        <small>Welcome, <?= $userName ?></small>
    </div>
    <div>Role: <strong><?= ucfirst($userRole) ?></strong></div>
</div>

<div class="cards">
    <div class="card"><i class="fa fa-shopping-cart"></i><h3><?= $totalOrders ?></h3><p>Total Orders</p></div>
    <div class="card"><i class="fa fa-dollar-sign"></i><h3>LD <?= money($totalPaidLD) ?></h3><p>Total Paid (LD)</p></div>
    <div class="card"><i class="fa fa-money-bill"></i><h3>$<?= money($totalPaidUSD) ?></h3><p>Total Paid (USD)</p></div>
    <div class="card"><i class="fa fa-exclamation-triangle"></i><h3>LD <?= money($totalOutstandingLD) ?></h3><p>Outstanding (LD)</p></div>
    <div class="card"><i class="fa fa-exclamation-circle"></i><h3>$<?= money($totalOutstandingUSD) ?></h3><p>Outstanding (USD)</p></div>
    <div class="card"><i class="fa fa-calendar-day"></i><h3>LD <?= money($todayPaidLD) ?></h3><p>Today's Paid</p></div>
</div>

<h4>Recent Sales</h4>
<table class="table">
<thead>
<tr>
    <th>Customer</th>
    <th>Total (LD)</th>
    <th>Total (USD)</th>
    <th>Status</th>
    <th>Date</th>
</tr>
</thead>
<tbody>
<?php foreach ($recentSales as $sale):
    $statusClass = strtolower($sale['status']) === 'paid'
        ? 'status-paid'
        : (strtolower($sale['status']) === 'pending' ? 'status-pending' : 'status-cancelled');
?>
<tr>
    <td><?= htmlspecialchars($sale['customer_name']) ?></td>
    <td>LD <?= money($sale['total_ld']) ?></td>
    <td>$<?= money($sale['total_usd']) ?></td>
    <td class="<?= $statusClass ?>"><?= strtoupper($sale['status']) ?></td>
    <td><?= date('M d, Y h:i A', strtotime($sale['created_at'])) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</main>
</div>
</body>
</html>
