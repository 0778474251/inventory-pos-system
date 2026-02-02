<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(['summary'=>[],'orders'=>[]]);
    exit;
}

/* === USD RATE === */
try {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $stmt->execute();
    $rate = (float)($stmt->fetchColumn() ?: 185);
} catch(Exception $e){
    $rate = 185;
}

/* === DATE FILTER === */
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');

/* === FETCH SALES === */
$stmt = $conn->prepare("
    SELECT id, customer_name, created_at, total, paid_amount
    FROM sales
    WHERE DATE(created_at) BETWEEN ? AND ?
    ORDER BY created_at DESC
");
$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* === BUILD RESPONSE === */
$summary = [
    'orders'=>0,
    'total_ld'=>0,
    'paid_ld'=>0,
    'owed_ld'=>0,
    'total_usd'=>0,
    'paid_usd'=>0,
    'owed_usd'=>0
];

$orders = [];

foreach ($rows as $r) {
    $owed = max($r['total'] - $r['paid_amount'], 0);

    $orders[] = [
        'id' => (int)$r['id'],
        'customer_name' => $r['customer_name'],
        'date' => date('Y-m-d', strtotime($r['created_at'])),
        'total_ld' => (float)$r['total'],
        'paid_ld' => (float)$r['paid_amount'],
        'owed_ld' => (float)$owed,
        'total_usd' => $r['total'] / $rate,
        'paid_usd' => $r['paid_amount'] / $rate,
        'owed_usd' => $owed / $rate
    ];

    $summary['orders']++;
    $summary['total_ld'] += $r['total'];
    $summary['paid_ld']  += $r['paid_amount'];
    $summary['owed_ld']  += $owed;
    $summary['total_usd'] += $r['total'] / $rate;
    $summary['paid_usd']  += $r['paid_amount'] / $rate;
    $summary['owed_usd']  += $owed / $rate;
}

echo json_encode([
    'summary' => $summary,
    'orders' => $orders
]);
exit;
