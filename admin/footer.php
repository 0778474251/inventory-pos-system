<?php
// footer.php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Fetch system settings
try {
    $stmt = $conn->query("SELECT key_name, value FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $settings = [];
}
?>
<!-- FOOTER -->
<div class="footer" style="
    margin-left:240px;
    padding:15px 30px;
    background:#111827;
    color:#fff;
    text-align:center;
    position:fixed;
    bottom:0;
    width:calc(100% - 240px);
    font-size:14px;
    z-index:1000;">
    &copy; <?= date('Y') ?> <?= htmlspecialchars($settings['system_name'] ?? 'Inventory System') ?>. 
    Developed by <?= htmlspecialchars($settings['developed_by'] ?? 'Your Company') ?>.
</div>
