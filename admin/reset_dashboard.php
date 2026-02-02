<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

// Admin-only
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    exit('Access denied. Admins only.');
}

$adminId   = $_SESSION['user']['id'];
$adminName = $_SESSION['user']['name'];

// Fetch all base tables dynamically
$tables = $conn->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

// Fetch latest 50 logs
$logs = $conn->query("SELECT * FROM reset_logs ORDER BY reset_time DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { font-family: Inter,sans-serif; background:#f0f2f5; margin:0; }
.sidebar { width:220px; height:100vh; position:fixed; background:#1f2937; padding-top:60px; }
.sidebar a { display:block; padding:14px 20px; color:#fff; text-decoration:none; margin-bottom:5px; border-radius:6px; }
.sidebar a:hover, .sidebar .active { background:#3b82f6; }
.topnav { height:60px; margin-left:220px; background:#fff; display:flex; justify-content:space-between; align-items:center; padding:0 25px; border-bottom:1px solid #e5e7eb; }
.content { margin-left:220px; padding:25px; margin-top:10px; }
.card { padding:20px; border-radius:12px; box-shadow:0 6px 18px rgba(0,0,0,0.08); margin-bottom:20px; }
.table th, .table td { font-size:14px; vertical-align:middle; }
.badge-success { background:#28a745; }
.badge-failed { background:#dc3545; }
.table tbody tr:hover { background:#f9f9f9; }
.spinner { display:none; }
@media(max-width:768px){ .sidebar{display:none;} .topnav{margin-left:0;} .content{margin-left:0;} }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
    <a href="reset_dashboard.php" class="active"><i class="fas fa-trash me-2"></i> Reset Database</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Topnav -->
<div class="topnav">
    <h5>Reset Dashboard</h5>
    <div>Welcome, <strong><?= htmlspecialchars($adminName) ?></strong></div>
</div>

<div class="content">

    <!-- Reset Form -->
    <div class="card">
        <h4 class="text-danger">⚠️ Danger Zone</h4>
        <p>This will permanently delete selected tables. Please confirm your password.</p>

        <div id="alertBox"></div>

        <form id="resetForm">
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="selectAll">
                    <label class="form-check-label" for="selectAll"><strong>Select All Tables</strong></label>
                </div>
                <hr>
                <?php foreach ($tables as $t): ?>
                    <div class="form-check">
                        <input class="form-check-input tableCheckbox" type="checkbox" name="tables[]" value="<?= htmlspecialchars($t) ?>" id="table_<?= htmlspecialchars($t) ?>">
                        <label class="form-check-label" for="table_<?= htmlspecialchars($t) ?>">
                            <?= htmlspecialchars($t) ?>
                            <?php if($t==='users'): ?><span class="text-danger">(keeps main admin)</span><?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Confirm admin password" required>
            </div>
            <button type="submit" class="btn btn-danger w-100"><i class="fas fa-trash"></i> Reset Selected Tables</button>
            <div class="spinner mt-2"><i class="fas fa-spinner fa-spin"></i> Processing...</div>
        </form>
    </div>

    <!-- Reset History -->
    <div class="card">
        <h4>Reset History (latest 50)</h4>
        <table class="table table-bordered table-striped table-sm" id="historyTable">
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
                $badgeClass = $log['status']==='SUCCESS' ? 'badge-success' : 'badge-failed';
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
    $('#selectAll').change(function(){
        $('.tableCheckbox').prop('checked', $(this).prop('checked'));
    });

    $('#resetForm').submit(function(e){
        e.preventDefault();
        if(!confirm('This action cannot be undone. Continue?')) return;
        $('.spinner').show();
        $('#alertBox').html('');

        $.ajax({
            url: 'reset_ajax.php',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res){
                $('.spinner').hide();
                if(res.success){
                    $('#alertBox').html('<div class="alert alert-success">'+res.message+'</div>');
                    location.reload();
                } else {
                    $('#alertBox').html('<div class="alert alert-danger">'+res.message+'</div>');
                }
            },
            error: function(xhr){
                $('.spinner').hide();
                $('#alertBox').html('<div class="alert alert-danger">AJAX Error</div>');
                console.error(xhr.responseText);
            }
        });
    });
});
</script>
</body>
</html>
