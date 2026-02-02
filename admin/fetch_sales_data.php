<?php
require __DIR__ . "/../config/db.php";

$from = $_GET['from'];
$to   = $_GET['to'];
$page = max(1,(int)($_GET['page']??1));
$limit = 10;
$offset = ($page-1)*$limit;

$out = ['summary'=>[],'cashiers'=>[],'sales'=>[]];

/* SUMMARY */
function sumBlock($conn,$where){
$q=$conn->query("SELECT 
SUM(total_usd) total,
SUM(paid_usd) paid,
SUM(balance) bal FROM sales $where");
$r=$q->fetch(PDO::FETCH_ASSOC);
return [
'total_usd'=>$r['total']??0,
'paid_usd'=>$r['paid']??0,
'balance_usd'=>$r['bal']??0
];
}

$out['summary']['today']=sumBlock($conn,"WHERE DATE(created_at)=CURDATE()");
$out['summary']['month']=sumBlock($conn,"WHERE MONTH(created_at)=MONTH(CURDATE())");
$out['summary']['all']=sumBlock($conn,"");

/* CASHIERS */
$sql="SELECT u.name cashier,COUNT(s.id) c,
SUM(s.total_usd) t,SUM(s.paid_usd) p,SUM(s.balance) b
FROM sales s JOIN users u ON u.id=s.user_id
WHERE DATE(s.created_at) BETWEEN ? AND ?
GROUP BY s.user_id";
$stmt=$conn->prepare($sql);
$stmt->execute([$from,$to]);
foreach($stmt as $r){
$out['cashiers'][]=[
'cashier'=>$r['cashier'],
'count'=>$r['c'],
'total'=>$r['t'],
'paid'=>$r['p'],
'balance'=>$r['b']
];
}

/* SALES */
$total=$conn->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$out['pages']=ceil($total/$limit);
$out['page']=$page;

$stmt=$conn->prepare("SELECT s.*,u.name cashier FROM sales s
JOIN users u ON u.id=s.user_id
ORDER BY s.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute();

foreach($stmt as $s){
$it=$conn->prepare("SELECT si.qty,si.price,si.currency,p.name product
FROM sale_items si JOIN products p ON p.id=si.product_id
WHERE si.sale_id=?");
$it->execute([$s['id']]);

$out['sales'][]=[
'id'=>$s['id'],
'cashier'=>$s['cashier'],
'created_at'=>$s['created_at'],
'total_usd'=>$s['total_usd'],
'paid_usd'=>$s['paid_usd'],
'balance'=>$s['balance'],
'items'=>$it->fetchAll(PDO::FETCH_ASSOC)
];
}

echo json_encode($out);
