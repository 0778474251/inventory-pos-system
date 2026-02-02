<?php
require "../config/db.php";
session_start();

header("Content-Type: text/csv");
header("Content-Disposition: attachment; filename=sales_report.csv");

$out=fopen("php://output","w");
fputcsv($out,['Cashier','USD Paid','USD Balance','LD Paid','LD Balance']);

$q=$conn->query("
SELECT u.name,
SUM(paid_usd), SUM(total_usd-paid_usd),
SUM(paid_ld), SUM(total_ld-paid_ld)
FROM sales s JOIN users u ON u.id=s.user_id GROUP BY u.id
");

while($r=$q->fetch(PDO::FETCH_NUM)) fputcsv($out,$r);
fclose($out);
