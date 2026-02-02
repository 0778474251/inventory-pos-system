<?php
require __DIR__ . "/../config/db.php";
session_start();

// Example: assume user is logged in as sales
$user_id = $_SESSION['user']['id'] ?? 0;

// Get POST data (simplified)
$customer_name = $_POST['customer_name'] ?? 'Guest';
$items = $_POST['items'] ?? []; // items = [ ['product_id'=>1,'qty'=>2,'price'=>50], ... ]

if (!$user_id || empty($items)) {
    echo json_encode(['success'=>false, 'message'=>'Invalid order']);
    exit;
}

try {
    $conn->beginTransaction();

    // Insert sale
    $stmt = $conn->prepare("INSERT INTO sales (user_id, customer_name, total, paid_amount, balance, delivered, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
    
    $total = 0;
    $paid_amount = 0;
    foreach($items as $it) $total += $it['qty'] * $it['price'];
    $balance = $total - $paid_amount;

    $stmt->execute([$user_id, $customer_name, $total, $paid_amount, $balance]);
    $sale_id = $conn->lastInsertId();

    // Insert items
    $stmtItem = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
    foreach($items as $it){
        $stmtItem->execute([$sale_id, $it['product_id'], $it['qty'], $it['price']]);
    }

    $conn->commit();

    // Return sale ID for receipt
    echo json_encode(['success'=>true, 'sale_id'=>$sale_id]);

} catch(Exception $e) {
    $conn->rollBack();
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
