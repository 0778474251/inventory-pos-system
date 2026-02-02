<?php
require __DIR__ . "/../config/db.php";

// Start session if not started
if (session_status() === PHP_SESSION_NONE) session_start();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        $error = "Enter your admin email.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND role='admin' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "No admin account found with that email.";
        } else {
            // Generate secure token
            $token = bin2hex(random_bytes(32));

            // Insert token into password_resets table
            $stmt = $conn->prepare("INSERT INTO password_resets (email, token, created_at) VALUES (?,?,NOW())");
            $stmt->execute([$email, $token]);

            // Create reset link
            $reset_link = "http://localhost/inventory-system/auth/reset_password.php?token=$token";

            // Show link directly (offline mode)
            $success = "Password reset link (offline mode): <br>
                        <a href='$reset_link'>$reset_link</a>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex justify-content-center align-items-center" style="height:100vh;background:#f5f6fa;">
<div class="card p-4" style="width:100%;max-width:400px;">
    <h4 class="text-center mb-3">Forgot Password</h4>

    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

    <?php if(!$success): ?>
    <form method="POST">
        <input type="email" name="email" class="form-control mb-3" placeholder="Admin Email" required>
        <button type="submit" class="btn btn-primary w-100">Generate Reset Link</button>
    </form>
    <?php endif; ?>

    <p class="mt-3 text-center"><a href="login.php">Back to Login</a></p>
</div>
</body>
</html>
