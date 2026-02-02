<?php
require_once "../config/db.php";
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'inventory') {
    header("Location: ../auth/login.php");
    exit;
}

$product_id = (int)($_GET['id'] ?? 0);
if (!$product_id) exit('Invalid product ID');

// Fetch product
$stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) exit('Product not found');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $qty = (int)$_POST['quantity'];
    $stmt = $conn->prepare("UPDATE products SET name=?, quantity=? WHERE id=?");
    $stmt->execute([$name, $qty, $product_id]);
    header("Location: dashboard.php"); // redirect back to dashboard
    exit;
}
?>

<form method="POST">
    <label>Name:</label>
    <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>">
    <label>Quantity:</label>
    <input type="number" name="quantity" value="<?= htmlspecialchars($product['quantity']) ?>">
    <button type="submit">Update</button>
</form>
