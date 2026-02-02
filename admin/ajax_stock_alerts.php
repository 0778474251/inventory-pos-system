<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Only admin and inventory
$allowed_roles = ['admin','inventory'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    echo json_encode(['error'=>'Access denied']);
    exit;
}

try {
    $stmt = $conn->query("
        SELECT p.id, p.name, p.quantity, p.reorder_level, c.name AS category
        FROM products p
        LEFT JOIN product_categories c ON p.category_id = c.id
        ORDER BY p.quantity ASC
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalLowStock = count(array_filter($products, fn($p)=>$p['quantity'] <= $p['reorder_level']));
    $criticalStock = count(array_filter($products, fn($p)=>$p['quantity'] <= 0));

    echo json_encode([
        'products' => $products,
        'totalLowStock' => $totalLowStock,
        'criticalStock' => $criticalStock
    ]);
} catch(PDOException $e){
    echo json_encode(['error'=>$e->getMessage()]);
}
