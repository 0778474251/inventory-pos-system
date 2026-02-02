<?php
require "../config/db.php";

$conn->beginTransaction();

$p = $conn->prepare("SELECT * FROM products WHERE id=?");
$p->execute([$_POST['product_id']]);
$product = $p->fetch();

if ($product['quantity'] < $_POST['qty']) {
    exit("Not enough stock");
}

$total = $product['price'] * $_POST['qty'];

$conn->prepare("INSERT INTO sales (user_id,total) VALUES (?,?)")
     ->execute([$_SESSION['user']['id'], $total]);

$sale_id = $conn->lastInsertId();

$conn->prepare("INSERT INTO sale_items (sale_id,product_id,qty,price)
VALUES (?,?,?,?)")->execute([
    $sale_id, $product['id'], $_POST['qty'], $product['price']
]);

$conn->prepare("UPDATE products SET quantity=quantity-? WHERE id=?")
     ->execute([$_POST['qty'], $product['id']]);

$conn->commit();

echo "Sale completed";
