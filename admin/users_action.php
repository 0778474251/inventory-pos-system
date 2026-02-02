<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Admin only
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    exit("Access denied");
}

$action = $_POST['action'] ?? '';

// ============================
// CREATE USER
// ============================
if ($action === 'create') {

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role     = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $status   = $_POST['status'] ?? 'active';

    if ($name === '' || $email === '' || $role === '' || $password === '') {
        exit("Invalid request");
    }

    try {
        // Prevent duplicate email
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            exit("Email already exists");
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password, role, status)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $email, $hashed, $role, $status]);

        header("Location: users.php");
        exit;

    } catch (PDOException $e) {
        exit("Database error");
    }
}

// ============================
// ENABLE / DISABLE USER
// ============================
$user_id = $_POST['user_id'] ?? '';
$current_admin_id = $_SESSION['user']['id'] ?? null;

if (!is_numeric($user_id)) {
    exit("Invalid request");
}

// 🚫 Prevent admin disabling themselves
if ((int)$user_id === (int)$current_admin_id && $action === 'disable') {
    exit("You cannot disable your own admin account");
}

try {
    if ($action === 'disable') {
        // 🚫 Extra protection: do NOT disable admin accounts
        $stmt = $conn->prepare(
            "UPDATE users SET status='disabled' WHERE id=? AND role!='admin'"
        );
        $stmt->execute([$user_id]);
    }
    elseif ($action === 'enable') {
        $stmt = $conn->prepare(
            "UPDATE users SET status='active' WHERE id=?"
        );
        $stmt->execute([$user_id]);
    }
    else {
        exit("Invalid request");
    }

    header("Location: users.php");
    exit;

} catch (PDOException $e) {
    exit("Database error");
}
