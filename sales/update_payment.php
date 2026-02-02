<?php
require __DIR__ . "/../config/db.php";

if(session_status()===PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'],['admin','sales'])){
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$orderId = (int)($data['order_id'] ?? 0);
$amount  = (float)($data['amount'] ?? 0);

if($orderId<=0 || $amount<=0){ echo json_encode(['success'=>false,'message'=>'Invalid data']); exit; }

// USD to LD rate
$stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
$stmt->execute();
$usd_to_ld = (float)($stmt->fetchColumn() ?: 185);

$conn->beginTransaction();
try {
    // Lock row
    $stmt = $conn->prepare("SELECT total, paid_amount FROM sales WHERE id=? FOR UPDATE");
    $stmt->execute([$orderId]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$sale) throw new Exception('Sale not found');

    $newPaid = $sale['paid_amount'] + $amount;
    $newBalance = max($sale['total'] - $newPaid,0);
    $status = $newBalance<=0 ? 'PAID' : 'PARTIAL';

    // Update database
    $stmt = $conn->prepare("UPDATE sales SET paid_amount=?, balance=?, status=? WHERE id=?");
    $stmt->execute([$newPaid,$newBalance,$status,$orderId]);
    $conn->commit();
} catch(Exception $e){
    $conn->rollBack();
    echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]); exit;
}

// Recalculate dashboard totals
$sales = $conn->query("SELECT * FROM sales")->fetchAll(PDO::FETCH_ASSOC);
$totalUSD = $totalLD = $paidUSD = $paidLD = 0;

foreach($sales as $sale){
    $paid = (float)$sale['paid_amount'];
    $paidLD += $paid;
    $paidUSD += $paid/$usd_to_ld;

    $items = $conn->prepare("SELECT p.price, p.currency, si.qty FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=?");
    $items->execute([$sale['id']]);
    $items = $items->fetchAll(PDO::FETCH_ASSOC);

    foreach($items as $it){
        $qty = (float)$it['qty'];
        $price = (float)$it['price'];
        $currency = $it['currency'];
        if($currency==='USD'){ $totalUSD += $price*$qty; $totalLD += $price*$qty*$usd_to_ld; }
        else { $totalLD += $price*$qty; $totalUSD += ($price*$qty)/$usd_to_ld; }
    }
}

$cashUSD = $paidUSD;
$cashLD = $paidLD;
$owedUSD = max($totalUSD-$cashUSD,0);
$owedLD = max($totalLD-$cashLD,0);

echo json_encode([
    'success'=>true,
    'totalUSD'=>number_format($totalUSD,2),
    'totalLD'=>number_format($totalLD,2),
    'cashUSD'=>number_format($cashUSD,2),
    'cashLD'=>number_format($cashLD,2),
    'owedUSD'=>number_format($owedUSD,2),
    'owedLD'=>number_format($owedLD,2),
    'sale_status'=>$status,
    'sale_balance'=>number_format($newBalance,2)
]);
