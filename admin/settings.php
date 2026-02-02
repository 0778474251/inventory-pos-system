<?php
declare(strict_types=1);

require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ===================== ADMIN ONLY ===================== */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['user']['name'] ?? 'Admin');

/* ===================== FETCH SETTINGS ===================== */
try {
    $stmt = $conn->query("SELECT key_name, value FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $settings = [];
}

// Ensure there is an old rate stored
if (!isset($settings['old_usd_to_ld'])) {
    $settings['old_usd_to_ld'] = $settings['usd_to_ld'] ?? 185;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Settings</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
body { background:#f4f6f9; font-family: Inter, sans-serif; }

/* SIDEBAR */
.sidebar {
    width:240px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:#111827;
    padding-top:70px;
    overflow-y:auto;
}
.sidebar a {
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px 20px;
    color:#e5e7eb;
    text-decoration:none;
    transition:.2s;
}
.sidebar a:hover,
.sidebar a.active { background:#1f2937; color:#fff; }

/* TOP BAR */
.topbar {
    position:fixed;
    left:240px;
    right:0;
    height:70px;
    background:#fff;
    border-bottom:1px solid #e5e7eb;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 25px;
    z-index:1000;
}

/* CONTENT */
.content {
    margin-left:240px;
    padding:90px 30px;
}

.card {
    border-radius:14px;
    box-shadow:0 10px 20px rgba(0,0,0,.08);
}

/* FOOTER */
.footer {
    margin-left:240px;
    padding:15px 30px;
    background:#111827;
    color:#fff;
    text-align:center;
    position:fixed;
    bottom:0;
    width:calc(100% - 240px);
    font-size:14px;
    z-index:1000;
}

@media(max-width:768px){
    .sidebar{display:none;}
    .topbar{left:0;}
    .content{margin-left:0;}
    .footer{width:100%; margin-left:0;}
}
</style>
</head>
<body>

<!-- ===================== SIDEBAR ===================== -->
<div class="sidebar">
    <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>"><i class="fas fa-gauge"></i> Dashboard</a>
    <a href="users.php" class="<?= $current_page === 'users.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Users</a>
    <a href="products.php" class="<?= $current_page === 'products.php' ? 'active' : '' ?>"><i class="fas fa-box"></i> Products</a>
    <a href="sale_report.php" class="<?= $current_page === 'sale_report.php' ? 'active' : '' ?>"><i class="fas fa-chart-line"></i> Sale Report</a>
    <a href="backup_manager.php" class="<?= $current_page === 'backup_manager.php' ? 'active' : '' ?>"><i class="fas fa-hdd"></i> Backup Manager</a>
    <a href="settings.php" class="<?= $current_page === 'settings.php' ? 'active' : '' ?>"><i class="fas fa-cog"></i> Settings</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- ===================== TOP BAR ===================== -->
<div class="topbar">
    <h5 class="mb-0">System Settings</h5>
    <div>
        <span class="me-3">👋 <?= $name ?></span>
        <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
</div>

<!-- ===================== CONTENT ===================== -->
<div class="content">

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success">
        <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
    </div>
<?php endif; ?>

<div class="card p-4">
    <form action="settings_action.php" method="post" enctype="multipart/form-data">

        <div class="mb-3">
            <label class="form-label">System Name</label>
            <input type="text" name="system_name" class="form-control" value="<?= htmlspecialchars($settings['system_name'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Store Tagline</label>
            <input type="text" name="store_tagline" class="form-control" value="<?= htmlspecialchars($settings['store_tagline'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Store Address</label>
            <textarea name="store_address" class="form-control" rows="3"><?= htmlspecialchars($settings['store_address'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">WhatsApp Number</label>
            <input type="text" name="store_whatsapp" class="form-control" value="<?= htmlspecialchars($settings['store_whatsapp'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Other Contact Numbers</label>
            <input type="text" name="store_cell_numbers" class="form-control" value="<?= htmlspecialchars($settings['store_cell_numbers'] ?? '') ?>">
        </div>

        <!-- ===================== USD → LD RATE ===================== -->
        <div class="mb-3">
            <label class="form-label">Old USD → LD Rate</label>
            <input type="number" step="0.01" class="form-control" value="<?= htmlspecialchars($settings['old_usd_to_ld'] ?? '') ?>" readonly>
            <small class="text-muted">This is the rate used for previous sales (read-only).</small>
        </div>

        <div class="mb-3">
            <label class="form-label">Current USD → LD Rate</label>
            <input type="number" step="0.01" name="usd_to_ld" class="form-control" value="<?= htmlspecialchars($settings['usd_to_ld'] ?? '185') ?>">
            <small class="text-muted">This rate will apply to all new sales.</small>
        </div>

        <div class="mb-3">
            <label class="form-label">Store Logo</label>
            <input type="file" name="logo" class="form-control">
        </div>

        <div class="mb-3">
            <label class="form-label">Authorized Signature</label>
            <input type="file" name="signature" class="form-control">
        </div>

        <!-- NEW: Developed By -->
        <div class="mb-4">
            <label class="form-label">Developed By</label>
            <input type="text" name="developed_by" class="form-control" value="<?= htmlspecialchars($settings['developed_by'] ?? 'Your Company') ?>">
            <small class="text-muted">This will appear on all pages in the footer.</small>
        </div>

        <button class="btn btn-primary px-4"><i class="fas fa-save me-1"></i> Save Settings</button>
    </form>
</div>
</div>

<!-- ===================== FOOTER ===================== -->
<div class="footer">
    &copy; <?= date('Y') ?> <?= htmlspecialchars($settings['system_name'] ?? 'Inventory System') ?>. Developed by <?= htmlspecialchars($settings['developed_by'] ?? 'Your Company') ?>.
</div>

</body>
</html>
