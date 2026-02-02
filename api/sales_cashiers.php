<?php
require "../config/db.php";
header("Content-Type: application/json");

$from = $_GET['from']." 00:00:00";
$to   = $_GET['to']." 23:59:59";

$stmt = $conn->prepare("
  SELECT u.name, COUNT(s.id) sales_count, SUM(s.total) revenue
  FROM sales s
  JOIN users u ON s.user_id = u.id
  WHERE s.created_at BETWEEN ? AND ?
  GROUP BY u.id
");
$stmt->execute([$from,$to]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
