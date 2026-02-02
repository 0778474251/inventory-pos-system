<?php
require "../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Only accountant
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'accountant') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$user_id = (int)($_GET['user_id'] ?? 0);

if (!$user_id) {
    echo json_encode(['error' => 'Invalid user ID']);
    exit;
}

try {
    // USD → LD rate
    $usd_to_ld = 200;
    $rateStmt = $conn->query("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $usd_to_ld = (float)($rateStmt->fetchColumn() ?: 200);

    // Fetch orders for the user with salesperson name
    $stmt = $conn->prepare("
        SELECT s.id AS sale_id, s.total, s.paid_amount, (s.total - s.paid_amount) AS owed_amount,
               s.date, u.name AS user_name
        FROM sales s
        JOIN users u ON u.id = s.user_id
        WHERE s.user_id = :user_id
        ORDER BY s.date DESC
    ");
    $stmt->execute(['user_id' => $user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_paid_usd = 0;
    $total_owed_usd = 0;
    $total_paid_ld = 0;
    $total_owed_ld = 0;

    $orderList = [];

    foreach ($orders as $order) {
        $total_paid_usd += $order['paid_amount'] / $usd_to_ld;
        $total_owed_usd += $order['owed_amount'] / $usd_to_ld;

        $total_paid_ld += $order['paid_amount'];
        $total_owed_ld += $order['owed_amount'];

        // Fetch items for this sale
        $itemStmt = $conn->prepare("
            SELECT p.id AS product_id, p.name AS product_name, si.quantity AS qty, si.price
            FROM sale_items si
            JOIN products p ON p.id = si.product_id
            WHERE si.sale_id = :sale_id
        ");
        $itemStmt->execute(['sale_id' => $order['sale_id']]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        $orderList[] = [
            'sale_id' => $order['sale_id'],
            'date' => $order['date'],
            'user_name' => $order['user_name'], // added salesperson
            'paid_usd' => number_format($order['paid_amount'] / $usd_to_ld, 2),
            'paid_ld' => number_format($order['paid_amount'], 2),
            'owed_usd' => number_format($order['owed_amount'] / $usd_to_ld, 2),
            'owed_ld' => number_format($order['owed_amount'], 2),
            'items' => $items
        ];
    }

    echo json_encode([
        'total_paid_usd' => number_format($total_paid_usd, 2),
        'total_owed_usd' => number_format($total_owed_usd, 2),
        'total_paid_ld' => number_format($total_paid_ld, 2),
        'total_owed_ld' => number_format($total_owed_ld, 2),
        'orders' => $orderList
    ]);

} catch(PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch orders: ' . $e->getMessage()]);
}
