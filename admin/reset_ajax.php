<?php
require __DIR__ . "/../config/db.php";
session_start();
header('Content-Type: application/json');

if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='admin'){
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$adminId = $_SESSION['user']['id'];
$adminName = $_SESSION['user']['name'];
$tables = $_POST['tables'] ?? [];
$password = $_POST['password'] ?? '';

if(!$tables){ echo json_encode(['success'=>false,'message'=>'Select at least one table']); exit; }

// Verify password
$stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
$stmt->execute([$adminId]);
$hash = $stmt->fetchColumn();
if(!$hash || !password_verify($password,$hash)){
    echo json_encode(['success'=>false,'message'=>'Incorrect password']); exit;
}

try{
    $conn->beginTransaction();
    $conn->exec("SET FOREIGN_KEY_CHECKS=0");

    foreach($tables as $t){
        if($t==='users'){
            $conn->exec("DELETE FROM users WHERE id<>1");
            $conn->exec("ALTER TABLE users AUTO_INCREMENT=2");
        } else {
            $conn->exec("TRUNCATE TABLE `$t`");
        }
    }

    $conn->exec("SET FOREIGN_KEY_CHECKS=1");
    $conn->commit();

    // log
    $conn->prepare("INSERT INTO reset_logs (admin_id, admin_name, reset_tables, status) VALUES (?,?,?,?)")
        ->execute([$adminId,$adminName,implode(', ',$tables),'SUCCESS']);

    echo json_encode(['success'=>true,'message'=>'Reset completed successfully.']);
}catch(PDOException $e){
    $conn->rollBack();
    $conn->prepare("INSERT INTO reset_logs (admin_id, admin_name, reset_tables, status) VALUES (?,?,?,?)")
        ->execute([$adminId,$adminName,implode(', ',$tables),'FAILED']);

    echo json_encode(['success'=>false,'message'=>'Reset failed: '.$e->getMessage()]);
}
?>
