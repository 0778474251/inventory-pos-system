<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../config/db.php";

// Only admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: dashboard.php");
    exit;
}

// Backup folder
$backupDir = __DIR__ . "/../backups";
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

// Handle create backup
if (isset($_POST['create_backup'])) {
    $timestamp = date("Y-m-d_H-i-s");
    $backupFile = $backupDir . "/backup_" . $timestamp . ".sql";
    $mysqldump = "C:/xampp/mysql/bin/mysqldump";

    $command = "$mysqldump -h $db_host -u $db_user";
    if (!empty($db_pass)) $command .= " -p$db_pass";
    $command .= " $db_name > \"$backupFile\" 2>&1";

    $output = shell_exec($command);

    if (file_exists($backupFile)) {
        $_SESSION['success'] = "Backup created successfully! File: " . basename($backupFile);
    } else {
        $_SESSION['error'] = "Backup failed! See backup_error.log";
        file_put_contents(__DIR__ . "/backup_error.log", $output);
    }

    // Keep last 7 backups
    $files = glob($backupDir . "/backup_*.sql");
    if ($files !== false && count($files) > 7) {
        usort($files, fn($a, $b) => filemtime($a) <=> filemtime($b));
        $oldFiles = array_slice($files, 0, count($files) - 7);
        foreach ($oldFiles as $old) unlink($old);
    }

    header("Location: backup_manager.php");
    exit;
}

// Handle delete backup
if (isset($_GET['delete'])) {
    $fileToDelete = realpath($backupDir . '/' . basename($_GET['delete']));
    if ($fileToDelete && file_exists($fileToDelete)) {
        unlink($fileToDelete);
        $_SESSION['success'] = "Backup deleted: " . basename($fileToDelete);
    } else {
        $_SESSION['error'] = "Backup not found!";
    }
    header("Location: backup_manager.php");
    exit;
}

// List backups
$backups = [];
if (is_dir($backupDir)) {
    $backups = glob($backupDir . "/backup_*.sql");
    rsort($backups); // newest first
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Backup Manager</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
    body {
        background-color: #f8f9fa;
    }
    .card {
        border-radius: 1rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .table th, .table td {
        vertical-align: middle;
    }
    .btn i {
        margin-right: 5px;
    }
</style>
</head>
<body>
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark"><i class="fas fa-database"></i> Backup Manager</h2>
        <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <!-- Alerts -->
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="mb-4 d-flex flex-wrap gap-2">
        <form method="post" onsubmit="return confirm('Create database backup now?')">
            <button name="create_backup" class="btn btn-dark btn-lg">
                <i class="fas fa-plus-circle"></i> Create Backup
            </button>
        </form>

        <form method="post" action="download_all_backups.php" onsubmit="return confirm('Download all backups as one file?')">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-file-archive"></i> Download All Backups
            </button>
        </form>
    </div>

    <!-- Backup Table Card -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Filename</th>
                            <th>Size (KB)</th>
                            <th>Created</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($backups)): ?>
                            <?php foreach ($backups as $i => $file): ?>
                                <tr>
                                    <td><?= $i+1 ?></td>
                                    <td><?= basename($file) ?></td>
                                    <td><?= round(filesize($file)/1024, 2) ?></td>
                                    <td><?= date("Y-m-d H:i:s", filemtime($file)) ?></td>
                                    <td class="text-center">
                                        <a href="download_backup.php?file=<?= urlencode(basename($file)) ?>" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                        <a href="?delete=<?= urlencode(basename($file)) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this backup?')">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No backups available.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
