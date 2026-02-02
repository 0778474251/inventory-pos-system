<?php
require __DIR__ . "/../config/db.php";
session_start();

// Only admin can access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'];
$roles = ['admin','inventory','sales','accountant'];

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users - Admin Panel</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Inter', sans-serif; background: #f3f4f6; margin:0; }

/* Sidebar */
.sidebar { width: 220px; height: 100vh; position: fixed; top:0; left:0; background:#1f2937; padding-top:60px; display:flex; flex-direction:column; overflow-y:auto; }
.sidebar a { display:block; color:#fff; padding:14px 20px; margin-bottom:5px; text-decoration:none; font-weight:500; border-radius:8px; transition:0.2s; }
.sidebar a:hover, .sidebar a.active { background:#3b82f6; }

/* Top Nav */
.topnav { position: fixed; top:0; left:220px; width:calc(100% - 220px); height:60px; background:#fff; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; padding:0 25px; z-index:1000; font-weight:500; color:#1f2937; }
.topnav a { text-decoration:none; color:#3b82f6; }

/* Content */
.content { margin-left:220px; padding:25px; margin-top:70px; max-width:calc(100% - 240px); }

/* Card */
.card { border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.06); margin-bottom:20px; background:#fff; }

/* Table */
.table-responsive { width:100%; overflow-x:auto; }
.table thead { background:#3b82f6; color:#fff; }
.table tbody tr:hover { background:#f1f5f9; }

/* Buttons */
.btn { font-size:0.85rem; border-radius:6px; }

/* Responsive */
@media(max-width:992px){
    .sidebar { display:none; }
    .topnav { width:100%; left:0; padding:0 15px; }
    .content { margin-left:0; padding:15px; max-width:100%; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
    <a href="users.php" class="active"><i class="fas fa-users me-2"></i> Users</a>
    <a href="products.php"><i class="fas fa-box me-2"></i> Products</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Top Nav -->
<div class="topnav">
    <div class="fw-bold">Admin Panel</div>
    <div>Welcome, <strong><?= htmlspecialchars($name) ?></strong> | <a href="../auth/logout.php">Logout</a></div>
</div>

<!-- Content -->
<div class="content container-fluid">

    <h3 class="mb-4">Manage Users</h3>

    <!-- Flash Messages -->
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($_SESSION['flash_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <!-- Create User Card -->
    <div class="card p-4">
        <h5 class="mb-3"><i class="fa fa-user-plus me-2"></i>Create New User</h5>
        <form method="POST" action="users_action.php" class="row g-3">
            <input type="hidden" name="action" value="create">
            <div class="col-md-3">
                <input type="text" name="name" class="form-control" placeholder="Name" required>
            </div>
            <div class="col-md-3">
                <input type="email" name="email" class="form-control" placeholder="Email" required>
            </div>
            <div class="col-md-2">
                <select name="role" class="form-select" required>
                    <option value="">Select Role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $role ?>"><?= ucfirst($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select" required>
                    <option value="active">Active</option>
                    <option value="disabled">Disabled</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-success"><i class="fa fa-check me-1"></i>Create User</button>
            </div>
        </form>
    </div>

    <!-- Users Table Card -->
    <div class="card p-4">
        <h5 class="mb-3"><i class="fa fa-users me-2"></i>All Users</h5>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= ucfirst($u['role']) ?></td>
                        <td><?= ucfirst($u['status']) ?></td>
                        <td class="d-flex flex-wrap gap-1">
                            <?php if ($u['id'] == $_SESSION['user']['id']): ?>
                                <span class="badge bg-secondary">You</span>
                            <?php else: ?>
                                <?php if ($u['status'] === 'active'): ?>
                                    <form method="POST" action="users_action.php" style="display:inline">
                                        <input type="hidden" name="action" value="disable">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button class="btn btn-warning btn-sm"><i class="fa fa-ban me-1"></i>Disable</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="users_action.php" style="display:inline">
                                        <input type="hidden" name="action" value="enable">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button class="btn btn-success btn-sm"><i class="fa fa-check me-1"></i>Enable</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
