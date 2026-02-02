<?php
declare(strict_types=1);

require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$id    = (int)($_POST['id'] ?? 0);
$value = (int)($_POST['value'] ?? 0);

if (!$id) {
    echo json_encode(['success'=>false,'message'=>'Invalid ID']);
    exit;
}

$stmt = $conn->prepare("UPDATE sales SET print_enabled=? WHERE id=?");
$stmt->execute([$value,$id]);

echo json_encode(['success'=>true]);
