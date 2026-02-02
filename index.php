<?php
require "config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: auth/login.php");
    exit;
}

switch ($_SESSION['user']['role']) {
    case 'admin':
        header("Location: admin/dashboard.php");
        break;
    case 'inventory':
        header("Location: inventory/products.php");
        break;
    case 'sales':
        header("Location: sales/pos.php");
        break;
}
