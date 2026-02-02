<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* Only Admin or Inventory */
$allowed_roles = ['admin','inventory'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    http_response_code(403);
    exit;
}

header("Content-Type: text/event-stream");
header("Cache-Control: no-cache");
set_time_limit(0);

while(true){

$stmt = $conn->query("
SELECT p.id, p.name, p.quantity, p.reorder_level,
       pc.name AS category
FROM products p
LEFT JOIN product_categories pc ON p.category_id = pc.id
ORDER BY p.quantity ASC
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalLowStock = count(array_filter($products, fn($p)=>$p['quantity'] <= $p['reorder_level']));
$criticalStock = count(array_filter($products, fn($p)=>$p['quantity'] <= 0));

echo "data: ".json_encode([
    'products'=>$products,
    'totalLowStock'=>$totalLowStock,
    'criticalStock'=>$criticalStock
])."\n\n";

ob_flush();
flush();
sleep(5);
}
