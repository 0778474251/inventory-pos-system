<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session data
session_unset();
session_destroy();

// Redirect to login page inside auth folder
header("Location: login.php"); // stays in auth folder if this logout.php is inside auth/
exit;
