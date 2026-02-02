<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') exit('Access denied.');

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="reset_logs.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID','Admin Name','Tables Reset','Reset Time']);

$stmt = $conn->query("SELECT * FROM reset_logs ORDER BY reset_time DESC");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    fputcsv($output, [$row['id'],$row['admin_name'],$row['reset_tables'],$row['reset_time']]);
}
fclose($output);
exit;
?>
