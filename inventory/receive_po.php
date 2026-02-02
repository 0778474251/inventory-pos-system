<?php
require "../config/db.php";

/* ================= SESSION SAFETY ================= */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ================= ACCESS CONTROL ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'inventory') {
    http_response_code(403);
    exit("Access denied");
}

/* ================= GET PO ID SAFELY ================= */
$po_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($po_id === false || $po_id === null) {
    header("Location: purchase_orders.php?msg=invalid_id");
    exit;
}

/* ================= FETCH PO ================= */
$stmtPO = $conn->prepare("SELECT * FROM purchase_orders WHERE id = ?");
$stmtPO->execute([$po_id]);
$po = $stmtPO->fetch(PDO::FETCH_ASSOC);

if (!$po) {
    header("Location: purchase_orders.php?msg=po_not_found");
    exit;
}

if ($po['status'] === 'received') {
    header("Location: purchase_orders.php?msg=already_received");
    exit;
}

try {
    $conn->beginTransaction();

    /* Fetch PO items */
    $stmtItems = $conn->prepare("
        SELECT product_id, qty
        FROM purchase_order_items
        WHERE purchase_order_id = ?
    ");
    $stmtItems->execute([$po_id]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    if (!$items) {
        throw new Exception("No items found for this purchase order");
    }

    /* Update product stock */
    $stmtUpdate = $conn->prepare("
        UPDATE products
        SET quantity = quantity + ?
        WHERE id = ?
    ");
    foreach ($items as $item) {
        $stmtUpdate->execute([
            (int)$item['qty'],
            (int)$item['product_id']
        ]);
    }

    /* Mark PO as received */
    $stmtMark = $conn->prepare("
        UPDATE purchase_orders
        SET status = 'received', received_at = NOW()
        WHERE id = ?
    ");
    $stmtMark->execute([$po_id]);

    $conn->commit();

    header("Location: purchase_orders.php?msg=received");
    exit;

} catch (Exception $e) {
    $conn->rollBack();
    header("Location: purchase_orders.php?msg=error");
    exit;
}
