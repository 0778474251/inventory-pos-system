<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    exit('Access denied. Admins only.');
}

$adminId   = $_SESSION['user']['id'];
$adminName = $_SESSION['user']['name'];
$resetDone = false;
$error = '';

/* ================= HANDLE RESET ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {

    $password = $_POST['password'] ?? '';
    $tables   = $_POST['tables'] ?? [];

    if (!$tables) {
        $error = "❌ Please select at least one table.";
    } else {
        // Verify admin password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$adminId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($password, $hash)) {
            $error = "❌ Incorrect password.";
        } else {
            try {
                // Disable foreign key checks temporarily
                $conn->exec("SET FOREIGN_KEY_CHECKS=0");

                foreach ($tables as $table) {
                    if ($table === 'users') {
                        // Keep main admin (id=1)
                        $conn->exec("DELETE FROM users WHERE id <> 1");
                        $conn->exec("ALTER TABLE users AUTO_INCREMENT = 2");
                    } else {
                        $conn->exec("TRUNCATE TABLE `$table`");
                    }
                }

                // Re-enable foreign key checks
                $conn->exec("SET FOREIGN_KEY_CHECKS=1");

                // Log success
                $conn->prepare("
                    INSERT INTO reset_logs (admin_id, admin_name, reset_tables, status)
                    VALUES (?, ?, ?, 'SUCCESS')
                ")->execute([$adminId, $adminName, implode(', ', $tables)]);

                $resetDone = true;

            } catch (PDOException $e) {
                // Ensure foreign keys are re-enabled even on error
                $conn->exec("SET FOREIGN_KEY_CHECKS=1");

                // Log failure
                $conn->prepare("
                    INSERT INTO reset_logs (admin_id, admin_name, reset_tables, status)
                    VALUES (?, ?, ?, 'FAILED')
                ")->execute([$adminId, $adminName, implode(', ', $tables)]);

                $error = "❌ Reset failed: " . $e->getMessage();
            }
        }
    }
}

/* ================= FETCH RESET LOGS ================= */
$logs = $conn->query("
    SELECT * 
    FROM reset_logs 
    ORDER BY reset_time DESC 
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= FETCH ALL TABLES ================= */
$tablesList = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Database</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f1f5f9;font-family:Inter,sans-serif;}
.sidebar{width:220px;height:100vh;position:fixed;background:#1f2937;padding-top:60px;}
.sidebar a{display:block;padding:14px 20px;color:#fff;text-decoration:none;}
.sidebar a:hover,.active{background:#2563eb;}
.topnav{margin-left:220px;height:60px;background:#fff;display:flex;justify-content:space-between;align-items:center;padding:0 25px;border-bottom:1px solid #e5e7eb;}
.content{margin-left:220px;padding:25px;}
.card{border-radius:14px;box-shadow:0 10px 25px rgba(0,0,0,.08);margin-bottom:20px;padding:20px;}
.table th,.table td{vertical-align:middle;}
.badge-success{background:#16a34a;}
.badge-failed{background:#dc2626;}
.spinner{display:none;}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-home me-2"></i>Dashboard</a>
    <a class="active"><i class="fas fa-database me-2"></i>Reset DB</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
</div>

<!-- Topnav -->
<div class="topnav">
    <h5>Reset Database</h5>
    <strong><?= htmlspecialchars($adminName) ?></strong>
</div>

<div class="content">

<!-- Reset Form -->
<div class="card">
    <h4 class="text-danger">Danger Zone</h4>
    <p>⚠️ This action permanently deletes selected tables.</p>

    <?php if($resetDone): ?>
    <div class="alert alert-success">Reset completed successfully.</div>
    <?php endif; ?>

    <?php if($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="return confirm('This action is irreversible. Continue?')">
        <div class="mb-3">
            <div class="form-check">
                <input type="checkbox" id="selectAll" class="form-check-input">
                <label for="selectAll" class="form-check-label"><strong>Select All Tables</strong></label>
            </div>
            <hr>
            <?php foreach($tablesList as $t): ?>
            <div class="form-check">
                <input class="form-check-input tableCheckbox" type="checkbox" name="tables[]" value="<?= htmlspecialchars($t) ?>" id="table_<?= htmlspecialchars($t) ?>">
                <label class="form-check-label" for="table_<?= htmlspecialchars($t) ?>">
                    <?= htmlspecialchars($t) ?>
                    <?php if($t==='users'): ?><span class="text-danger">(keeps main admin)</span><?php endif; ?>
                </label>
            </div>
            <?php endforeach; ?>
        </div>

        <input type="password" name="password" class="form-control my-3" placeholder="Confirm admin password" required>
        <button type="submit" name="reset" class="btn btn-danger w-100"><i class="fas fa-trash"></i> Reset Selected Tables</button>
        <div class="spinner mt-2"><i class="fas fa-spinner fa-spin"></i> Processing...</div>
    </form>
</div>

<!-- Reset Logs -->
<div class="card">
    <h4>Reset History (Latest 50)</h4>
    <table class="table table-bordered table-striped table-sm">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Admin Name</th>
                <th>Tables Reset</th>
                <th>Status</th>
                <th>Reset Time</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($logs as $log): 
            $badgeClass = $log['status'] === 'SUCCESS' ? 'badge-success' : 'badge-failed';
        ?>
            <tr>
                <td><?= $log['id'] ?></td>
                <td><?= htmlspecialchars($log['admin_name']) ?></td>
                <td><?= htmlspecialchars($log['reset_tables']) ?></td>
                <td><span class="badge <?= $badgeClass ?>"><?= $log['status'] ?></span></td>
                <td><?= $log['reset_time'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>
$(document).ready(function(){
    // Select all toggle
    $('#selectAll').on('change', function(){
        $('.tableCheckbox').prop('checked', $(this).prop('checked'));
    });
});
</script>

</body>
</html>
