<?php
session_start();

// Only allow admin users (adjust if needed)
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Unauthorized access");
}

// ---------------- CONFIGURATION ----------------
$db_host   = 'localhost';
$db_user   = 'root';
$db_pass   = ''; // empty if no password
$db_name   = 'inventory_system';

$backupDir = __DIR__ . "/../backups"; // folder to save backups
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

// ---------------- CREATE BACKUP FILENAME ----------------
$backupFile = $backupDir . "/backup_" . date("Y-m-d_H-i-s") . ".sql";

// ---------------- SET PATH TO MYSQLDUMP ----------------
$mysqldump = "C:/xampp/mysql/bin/mysqldump"; // use forward slashes, no .exe needed

// ---------------- BUILD COMMAND ----------------
// No password case
$command = "$mysqldump -h $db_host -u $db_user";
if (!empty($db_pass)) $command .= " -p$db_pass";
$command .= " $db_name > \"$backupFile\" 2>&1";

// ---------------- EXECUTE ----------------
$output = shell_exec($command);
$status = file_exists($backupFile) ? 0 : 1;

// ---------------- CHECK RESULT ----------------
if ($status === 0) {
    $_SESSION['success'] = "Backup created successfully! File: " . basename($backupFile);
} else {
    $_SESSION['error'] = "Backup failed! Check backup_error.log";
    // Save command output for debugging
    file_put_contents(__DIR__ . "/backup_error.log", $output);
}

// ---------------- REDIRECT BACK ----------------
header("Location: dashboard.php");
exit;
