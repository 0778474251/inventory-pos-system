<?php
require_once __DIR__ . "/../config/db.php";
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') exit;

$rate = (float)($_GET['rate'] ?? 0);
$type = $_GET['type'] ?? 'excel';

$stmt = $conn->prepare("SELECT * FROM sales WHERE usd_to_ld_rate = ?");
$stmt->execute([$rate]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($type === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=sales_rate_$rate.xls");

    echo "ID\tCustomer\tPaid LD\tPaid USD\tDate\n";
    foreach ($sales as $s) {
        echo "{$s['id']}\t{$s['customer_name']}\t{$s['paid_amount']}\t".
             ($s['paid_amount']/$rate)."\t{$s['created_at']}\n";
    }
    exit;
}

/* PDF can be added next using TCPDF / DomPDF */
