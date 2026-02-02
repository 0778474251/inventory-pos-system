<?php
declare(strict_types=1);

require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// ---------------- AUTH ----------------
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: dashboard.php");
    exit;
}

// ---------------- CONFIG ----------------
$backupDir = __DIR__ . "/../backups"; // folder for backups
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

$timestamp = date("Y-m-d_H-i-s");
$backupFile = $backupDir . "/backup_" . $timestamp . ".sql";

// Full path to mysqldump
$mysqldump = "C:/xampp/mysql/bin/mysqldump"; // no .exe needed

// Build command (no password for root)
$command = "$mysqldump -h $db_host -u $db_user";
if (!empty($db_pass)) $command .= " -p$db_pass";
$command .= " $db_name > \"$backupFile\" 2>&1";

// Execute backup
$output = shell_exec($command);

// ---------------- CHECK SUCCESS ----------------
if (file_exists($backupFile)) {
    $_SESSION['success'] = "Backup created successfully! File: " . basename($backupFile);
} else {
    $_SESSION['error'] = "Backup failed! See backup_error.log";
    file_put_contents(__DIR__ . "/backup_error.log", $output);
}

// ---------------- CLEAN OLD BACKUPS ----------------
// Keep only last 7 backups
$files = glob($backupDir . "/backup_*.sql");
if ($files !== false && count($files) > 7) {
    // Sort by modification time, oldest first
    usort($files, function($a, $b) {
        return filemtime($a) <=> filemtime($b);
    });
    $oldFiles = array_slice($files, 0, count($files) - 7);
    foreach ($oldFiles as $old) unlink($old);
}

// Redirect back to dashboard
header("Location: dashboard.php");
exit;
