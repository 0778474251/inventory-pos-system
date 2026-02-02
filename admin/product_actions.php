<?php
require "../config/db.php";
if(session_status()===PHP_SESSION_NONE) session_start();

$allowed_roles = ['admin','inventory'];
if(!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'],$allowed_roles)){
    echo json_encode(['success'=>false,'error'=>'Access denied']);
    exit;
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
function error($msg){ echo json_encode(['success'=>false,'error'=>$msg]); exit; }

// Input
$name = trim($_POST['name'] ?? '');
$desc = trim($_POST['description'] ?? '');
$price = $_POST['price'] ?? null;
$purchased = $_POST['purchased_price'] ?? null;
$qty = $_POST['quantity'] ?? null;
$cat = $_POST['category_id'] ?? null;
$currency_id = $_POST['currency_id'] ?? null;

// Validation
if(in_array($action,['add','edit'])){
    if(!$name) error('Product name is required');
    if(!is_numeric($price)) error('Selling price must be numeric');
    if(!is_numeric($purchased)) error('Purchased price must be numeric');
    if(!is_numeric($qty)) error('Quantity must be numeric');
    if(!$cat) error('Category required');
    if(!$currency_id) error('Currency required');
}

// Get currency code
$stmt = $conn->prepare("SELECT code FROM currencies WHERE id=?");
$stmt->execute([$currency_id]);
$currency_code = $stmt->fetchColumn() ?: 'USD';

// ADD
if($action=='add'){
    $stmt=$conn->prepare("INSERT INTO products(name,description,price,purchased_price,quantity,category_id,currency_id,currency,created_at) VALUES(?,?,?,?,?,?,?,?,NOW())");
    $stmt->execute([$name,$desc,$price,$purchased,$qty,$cat,$currency_id,$currency_code]);
    $id = $conn->lastInsertId();
    $stmt = $conn->prepare("SELECT p.*, c.name AS category_name, cur.code AS currency_code FROM products p LEFT JOIN product_categories c ON p.category_id=c.id LEFT JOIN currencies cur ON p.currency_id=cur.id WHERE p.id=?");
    $stmt->execute([$id]);
    echo json_encode(['success'=>true,'product'=>$stmt->fetch(PDO::FETCH_ASSOC)]);
    exit;
}

// EDIT
if($action=='edit'){
    $id = $_POST['id'] ?? null;
    if(!$id) error('Product ID missing');
    $stmt=$conn->prepare("UPDATE products SET name=?, description=?, price=?, purchased_price=?, quantity=?, category_id=?, currency_id=?, currency=? WHERE id=?");
    $stmt->execute([$name,$desc,$price,$purchased,$qty,$cat,$currency_id,$currency_code,$id]);
    $stmt = $conn->prepare("SELECT p.*, c.name AS category_name, cur.code AS currency_code FROM products p LEFT JOIN product_categories c ON p.category_id=c.id LEFT JOIN currencies cur ON p.currency_id=cur.id WHERE p.id=?");
    $stmt->execute([$id]);
    echo json_encode(['success'=>true,'product'=>$stmt->fetch(PDO::FETCH_ASSOC)]);
    exit;
}

// DELETE
if($action=='delete'){
    $id=$_POST['id'] ?? null;
    if(!$id) error('Product ID missing');
    $stmt=$conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['success'=>true,'id'=>$id]);
    exit;
}

// FETCH
if($action=='fetch'){
    $stmt = $conn->query("SELECT p.*, c.name AS category_name, cur.code AS currency_code FROM products p LEFT JOIN product_categories c ON p.category_id=c.id LEFT JOIN currencies cur ON p.currency_id=cur.id ORDER BY p.id DESC");
    echo json_encode(['data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

error('Invalid action');
