<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../config/db.php";

// Only admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    exit("Unauthorized");
}

if (!isset($_GET['file'])) exit("No file specified");

$backupDir = __DIR__ . "/../backups";
$filename = basename($_GET['file']); // Prevent path traversal
$file = realpath($backupDir . '/' . $filename);

if (!$file || !file_exists($file)) {
    exit("File not found");
}

// Clear output buffers
if (ob_get_level()) ob_end_clean();

// Send headers to force download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'. $filename .'"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file));

readfile($file);
exit;
