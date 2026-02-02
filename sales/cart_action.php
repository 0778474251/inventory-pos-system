<?php
require __DIR__ . "/../config/db.php";
session_start();

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$action = $_POST['action'] ?? null;

if ($action === 'add') {
    $id = $_POST['product_id'] ?? null;
    $qty = (int)($_POST['qty'] ?? 0);
    if (!$id || $qty <=0) exit("Invalid product or quantity");

    $p = $conn->prepare("SELECT * FROM products WHERE id=?");
    $p->execute([$id]);
    $product = $p->fetch(PDO::FETCH_ASSOC);
    if (!$product || $product['quantity']<$qty) exit("Stock not enough");

    if(isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$id] = [
            'name'=>$product['name'],
            'price'=>$product['price'],
            'qty'=>$qty
        ];
    }
    exit("Added to cart");
}

if ($action==='view') {
    if(empty($_SESSION['cart'])) exit("Cart is empty");
    $total = 0;
    foreach($_SESSION['cart'] as $c){
        $subtotal = $c['qty']*$c['price'];
        $total += $subtotal;
        echo "{$c['name']} ({$c['qty']} × {$c['price']}) = $".number_format($subtotal,2)."<br>";
    }
    echo "<strong>Total: $".number_format($total,2)."</strong>";
}
