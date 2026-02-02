<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Monrovia'); // adjust to your timezone

$token = $_GET['token'] ?? '';
$error = $success = '';

if (!$token) {
    $error = "Invalid token.";
} else {
    // Fetch token info
    $stmt = $conn->prepare("SELECT email, created_at FROM password_resets WHERE token=? LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $error = "Invalid or expired token.";
    } else {
        try {
            $created = new DateTime($row['created_at']);
            $now = new DateTime();
            $diff = $now->getTimestamp() - $created->getTimestamp();

            $tokenExpirySeconds = 24 * 60 * 60; // 24 hours

            if ($diff > $tokenExpirySeconds) {
                $error = "Token expired. Please request a new reset link.";
            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = trim($_POST['password'] ?? '');
                $confirm  = trim($_POST['confirm'] ?? '');

                if (!$password || !$confirm) {
                    $error = "All fields are required.";
                } elseif ($password !== $confirm) {
                    $error = "Passwords do not match.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    // Update user password
                    $stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");
                    $stmt->execute([$hash, $row['email']]);

                    // Remove token
                    $stmt = $conn->prepare("DELETE FROM password_resets WHERE token=?");
                    $stmt->execute([$token]);

                    $success = "Password updated successfully. <a href='login.php'>Login here</a>";
                }
            }
        } catch (Exception $e) {
            $error = "Error parsing token time: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Admin Password</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { display:flex; justify-content:center; align-items:center; height:100vh; background:#f5f6fa; font-family:'Segoe UI', sans-serif; }
.card { padding:30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.1); width:100%; max-width:400px; background:#fff; }
.card h4 { text-align:center; margin-bottom:20px; color:#40739e; }
.form-control { margin-bottom:15px; padding:10px; border-radius:8px; }
.btn-primary { width:100%; padding:10px; border-radius:8px; background:#40739e; color:#fff; border:none; font-weight:600; }
.btn-primary:hover { background:#2f3640; }
.alert { font-size:0.9rem; }
</style>
</head>
<body>

<div class="card">
    <h4>Reset Password</h4>

    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

    <?php if(!$success && !$error): ?>
    <form method="POST">
        <input type="password" name="password" class="form-control" placeholder="New Password" required>
        <input type="password" name="confirm" class="form-control" placeholder="Confirm Password" required>
        <button type="submit" class="btn btn-primary">Reset Password</button>
    </form>
    <?php endif; ?>

    <p class="mt-3 text-center"><a href="login.php">Back to Login</a></p>
</div>

</body>
</html>
