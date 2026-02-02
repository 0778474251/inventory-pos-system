<?php
require "../config/db.php";
session_start(); // Start session

// Check if cart exists and is not empty
if (empty($_SESSION['cart'])) {
    exit("<div class='alert alert-warning text-center mt-5'>Your cart is empty.</div>");
}

try {
    // Begin transaction
    $conn->beginTransaction();

    $total = 0;

    // Insert sale record with initial total = 0
    $stmtSale = $conn->prepare("INSERT INTO sales (user_id, total) VALUES (?, ?)");
    $stmtSale->execute([$_SESSION['user']['id'], 0]);
    $sale_id = $conn->lastInsertId();

    // Prepare reusable statements
    $stmtItem = $conn->prepare("
        INSERT INTO sale_items (sale_id, product_id, qty, price) 
        VALUES (?, ?, ?, ?)
    ");
    $stmtUpdate = $conn->prepare("
        UPDATE products 
        SET quantity = quantity - ? 
        WHERE id = ?
    ");

    // Process cart items
    foreach ($_SESSION['cart'] as $pid => $item) {
        $stmtItem->execute([$sale_id, $pid, $item['qty'], $item['price']]);
        $stmtUpdate->execute([$item['qty'], $pid]);
        $total += $item['qty'] * $item['price'];
    }

    // Update sale total
    $stmtUpdateSale = $conn->prepare("UPDATE sales SET total = ? WHERE id = ?");
    $stmtUpdateSale->execute([$total, $sale_id]);

    // Commit transaction
    $conn->commit();

    // Fetch sale items for receipt
    $stmtItems = $conn->prepare("SELECT si.qty, si.price, p.name FROM sale_items si JOIN products p ON si.product_id=p.id WHERE si.sale_id=?");
    $stmtItems->execute([$sale_id]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    // Clear cart
    unset($_SESSION['cart']);

} catch (Exception $e) {
    $conn->rollBack();
    exit("<div class='alert alert-danger text-center mt-5'>Error processing sale: " . htmlspecialchars($e->getMessage()) . "</div>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt #<?= $sale_id ?> - POS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
body { font-family:'Inter',sans-serif; background:#f3f4f6; }
.receipt-container { max-width:800px; margin:50px auto; background:#fff; padding:30px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.1); }
.receipt-header { border-bottom:2px solid #3b82f6; padding-bottom:15px; margin-bottom:25px; }
.receipt-header h2 { color:#3b82f6; }
.receipt-header p { margin:0; color:#555; }
.table thead th { background:#3b82f6; color:#fff; }
.table tbody td { vertical-align:middle; }
.total-row td { font-weight:600; font-size:16px; }
.btn-back { background:#3b82f6; color:#fff; border:none; transition:0.3s; }
.btn-back:hover { background:#2563eb; }
@media(max-width:768px){
    .receipt-container { margin:20px; padding:20px; }
}
</style>
</head>
<body>

<div class="receipt-container">
    <!-- Header -->
    <div class="receipt-header text-center">
        <h2><i class="fas fa-receipt me-2"></i>Sales Receipt</h2>
        <p>Receipt #: <strong><?= $sale_id ?></strong></p>
        <p>Date: <?= date("d M Y H:i") ?></p>
        <p>Cashier: <?= htmlspecialchars($_SESSION['user']['name']) ?></p>
    </div>

    <!-- Items Table -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $grandTotal=0; foreach($items as $item):
                    $subtotal = $item['qty']*$item['price'];
                    $grandTotal += $subtotal;
                ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= $item['qty'] ?></td>
                    <td>$<?= number_format($item['price'],2) ?></td>
                    <td>$<?= number_format($subtotal,2) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="3" class="text-end">Grand Total</td>
                    <td>$<?= number_format($grandTotal,2) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Footer / Actions -->
    <div class="d-flex justify-content-between align-items-center">
        <button class="btn btn-back" onclick="window.print()"><i class="fas fa-print me-1"></i> Print Receipt</button>
        <a href="pos.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back to POS</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
