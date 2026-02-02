<?php
require __DIR__ . "/../config/db.php";
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    exit;
}

$id = (int)($_POST['id'] ?? 0);

$conn->prepare("DELETE FROM sales_items WHERE sale_id=?")->execute([$id]);
$conn->prepare("DELETE FROM sales WHERE id=?")->execute([$id]);
