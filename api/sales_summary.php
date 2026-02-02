<?php
require "../config/db.php";
header("Content-Type: application/json");

$today = $conn->query("
  SELECT IFNULL(SUM(total),0) FROM sales
  WHERE created_at BETWEEN CURDATE() AND CURDATE() + INTERVAL 1 DAY
")->fetchColumn();

$month = $conn->query("
  SELECT IFNULL(SUM(total),0)
  FROM sales
  WHERE created_at BETWEEN 
        DATE_FORMAT(CURDATE(), '%Y-%m-01')
        AND LAST_DAY(CURDATE()) + INTERVAL 1 DAY - INTERVAL 1 SECOND
")->fetchColumn();

$all = $conn->query("SELECT IFNULL(SUM(total),0) FROM sales")->fetchColumn();

echo json_encode([
  "today" => $today,
  "month" => $month,
  "all" => $all
]);
