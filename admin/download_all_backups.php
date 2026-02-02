<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../config/db.php";

// Only admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    exit("Unauthorized");
}

$backupDir = __DIR__ . "/../backups";
$files = glob($backupDir . "/backup_*.sql");

if (!$files || count($files) === 0) {
    exit("No backups found.");
}

// Set headers for a single combined download
header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="all_backups_' . date('Y-m-d_H-i-s') . '.sql"');
header('Pragma: no-cache');
header('Expires: 0');

// Stream each file sequentially
foreach ($files as $file) {
    echo "\n\n-- Start of backup: " . basename($file) . " --\n\n";
    readfile($file);
    echo "\n\n-- End of backup: " . basename($file) . " --\n\n";
}

exit;
