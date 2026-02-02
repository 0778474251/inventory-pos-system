<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Initialize cart
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Get action
$action = $_POST['action'] ?? '';

/* ================= ADD ITEM ================= */
if ($action === 'add') {
    $id  = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['qty']);

    $stmt = $conn->prepare("SELECT name, price, purchased_price, quantity FROM products WHERE id=? LIMIT 1");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        echo json_encode(['success'=>false,'message'=>'Product not found']);
        exit;
    }

    // Prevent selling below cost
    if ((float)$product['purchased_price'] > 0 && (float)$product['price'] < (float)$product['purchased_price']) {
        echo json_encode(['success'=>false,'message'=>'Cannot sell below purchased price']);
        exit;
    }

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$id] = [
            'name'  => $product['name'],
            'price' => (float)$product['price'],
            'purchased_price' => (float)$product['purchased_price'],
            'qty'   => $qty
        ];
    }

    echo json_encode(['success'=>true,'message'=>'Product added to cart']);
    exit;
}

/* ================= INCREASE ================= */
if ($action === 'increase') {
    $id = (int)$_POST['product_id'];
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty']++;
    }
}

/* ================= DECREASE ================= */
if ($action === 'decrease') {
    $id = (int)$_POST['product_id'];
    if (isset($_SESSION['cart'][$id]) && $_SESSION['cart'][$id]['qty'] > 1) {
        $_SESSION['cart'][$id]['qty']--;
    }
}

/* ================= REMOVE ================= */
if ($action === 'remove') {
    $id = (int)$_POST['product_id'];
    unset($_SESSION['cart'][$id]);
}

/* ================= SUBMIT SALE ================= */
if ($action === 'submit') {

    if (empty($_SESSION['cart'])) {
        echo json_encode(['success'=>false,'message'=>'Cart is empty']);
        exit;
    }

    $customer = trim($_POST['customer_name']);
    $paid     = (float)$_POST['amount_paid'];

    $total = 0;
    $total_profit = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal = $item['price'] * $item['qty'];
        $profit   = ($item['price'] - $item['purchased_price']) * $item['qty'];
        $total += $subtotal;
        $total_profit += $profit;
    }

    if ($paid < $total) {
        echo json_encode(['success'=>false,'message'=>'Insufficient payment']);
        exit;
    }

    // Insert into sales
    $stmt = $conn->prepare("
        INSERT INTO sales (customer_name, total_amount, amount_paid, profit, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$customer, $total, $paid, $total_profit]);
    $sale_id = $conn->lastInsertId();

    // Insert each item and update stock
    foreach ($_SESSION['cart'] as $pid => $item) {

        $conn->prepare("
            INSERT INTO sale_items (sale_id, product_id, quantity, price, purchased_price)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            $sale_id,
            $pid,
            $item['qty'],
            $item['price'],
            $item['purchased_price']
        ]);

        $conn->prepare("
            UPDATE products SET quantity = quantity - ? 
            WHERE id=? AND quantity >= ?
        ")->execute([$item['qty'], $pid, $item['qty']]);
    }

    $_SESSION['cart'] = [];
    echo json_encode(['success'=>true,'sale_id'=>$sale_id]);
    exit;
}

/* ================= DISPLAY CART ================= */
$total = 0;
echo "<table class='table table-bordered align-middle'>
<tr>
<th>Product</th>
<th width='160'>Qty</th>
<th>Price</th>
<th>Profit / Unit</th>
<th>Subtotal</th>
<th></th>
</tr>";

foreach ($_SESSION['cart'] as $pid => $item) {
    $subtotal = $item['price'] * $item['qty'];
    $profit_unit = $item['price'] - $item['purchased_price'];
    $total += $subtotal;

    echo "
    <tr>
        <td>".htmlspecialchars($item['name'])."</td>
        <td>
            <button class='btn btn-sm btn-secondary qtyMinus' data-id='$pid'>−</button>
            <span class='mx-2 fw-semibold'>{$item['qty']}</span>
            <button class='btn btn-sm btn-secondary qtyPlus' data-id='$pid'>+</button>
        </td>
        <td>$".number_format($item['price'],2)."</td>
        <td>$".number_format($profit_unit,2)."</td>
        <td class='cart-subtotal'>$".number_format($subtotal,2)."</td>
        <td>
            <button class='btn btn-sm btn-danger removeItemBtn' data-id='$pid'>
                <i class='fas fa-trash'></i>
            </button>
        </td>
    </tr>";
}

echo "
<tr class='table-light'>
    <th colspan='4' class='text-end'>TOTAL</th>
    <th colspan='2'>$".number_format($total,2)."</th>
</tr>
</table>";
