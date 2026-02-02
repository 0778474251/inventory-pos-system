<?php
require __DIR__ . "/../config/db.php";

// Start session if not started
if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------------- REDIRECT LOGGED-IN USERS ---------------- */
if (isset($_SESSION['user'])) {
    $redirect = match ($_SESSION['user']['role']) {
        'admin'       => '../admin/dashboard.php',
        'inventory'   => '../inventory/dashboard.php',
        'sales'       => '../sales/dashboard.php',
        'accountant'  => '../accountant/dashboard.php',
        default       => '../auth/login.php'
    };
    header("Location: $redirect");
    exit;
}

/* ---------------- CHECK IF ANY ADMIN EXISTS ---------------- */
$stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role='admin'");
$adminExists = $stmt->fetchColumn();

$error = $success = '';
$showForm = true; // flag to show registration form

/* ---------------- FIRST-TIME ADMIN REGISTRATION ---------------- */
if ($adminExists == 0) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$name || !$email || !$password) {
            $error = "All fields are required.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?, 'active')");
            $stmt->execute([$name, $email, $hashed, 'admin']);
            $success = "Admin account created successfully.";
            $showForm = false; // hide form
        }
    }

    // Show registration form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Setup Admin - Inventory System</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
        body { display:flex; justify-content:center; align-items:center; height:100vh; background:#f5f6fa; font-family:'Segoe UI', sans-serif; }
        .card { padding:30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.1); width:100%; max-width:400px; background:#fff; }
        .card h2 { text-align:center; margin-bottom:20px; color:#40739e; }
        .form-control { margin-bottom:15px; padding:10px; border-radius:8px; }
        .btn-primary, .btn-success { width:100%; padding:10px; border-radius:8px; font-weight:600; border:none; }
        .btn-primary { background:#40739e; color:#fff; }
        .btn-primary:hover { background:#2f3640; }
        .btn-success { background:#44bd32; color:#fff; text-decoration:none; display:inline-block; text-align:center; }
        .btn-success:hover { background:#2d6a00; }
        .alert { font-size:0.9rem; margin-bottom:15px; }
        </style>
    </head>
    <body>
        <div class="card">
            <h2>Setup Admin Account</h2>
            <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

            <?php if($showForm): ?>
            <form method="POST">
                <input type="text" name="name" class="form-control" placeholder="Full Name" required>
                <input type="email" name="email" class="form-control" placeholder="Email" required>
                <input type="password" name="password" class="form-control" placeholder="Password" required>
                <button type="submit" class="btn btn-primary">Create Admin</button>
            </form>
            <?php else: ?>
            <!-- Show button to go to login -->
            <a href="login.php" class="btn btn-success">Go to Login</a>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/* ---------------- HANDLE LOGIN ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? AND status='active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "System error. Try again later.";
        $user = false;
    }

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role']
        ];

        $redirect = match ($user['role']) {
            'admin'       => '../admin/dashboard.php',
            'inventory'   => '../inventory/dashboard.php',
            'sales'       => '../sales/dashboard.php',
            'accountant'  => '../accountant/dashboard.php',
            default       => '../auth/login.php'
        };
        header("Location: $redirect");
        exit;
    } else {
        $error = "Invalid credentials or account disabled.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Inventory System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { display:flex; justify-content:center; align-items:center; height:100vh; background:#f5f6fa; font-family:'Segoe UI', sans-serif; }
.login-container { background:#fff; padding:40px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.1); width:100%; max-width:400px; }
.login-container h2 { text-align:center; color:#40739e; margin-bottom:25px; }
.login-form input { margin-bottom:15px; padding:10px; border-radius:8px; }
.login-form button { width:100%; padding:10px; border-radius:8px; background:#40739e; color:#fff; border:none; font-weight:600; }
.login-form button:hover { background:#2f3640; }
.alert { font-size:0.9rem; }
.forgot-link { text-align:center; display:block; margin-top:10px; }
</style>
</head>
<body>

<div class="login-container">
    <form method="POST" class="login-form">
        <h2>Inventory Login</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <input type="email" name="email" class="form-control" placeholder="Email" required>
        <input type="password" name="password" class="form-control" placeholder="Password" required>

        <button type="submit">Login</button>
        <p class="forgot-link"><a href="forgot_password.php">Forgot Password?</a></p>
    </form>
</div>

</body>
</html>
