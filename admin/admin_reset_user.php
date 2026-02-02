<?php
require __DIR__ . "/../config/db.php";
session_start();

// Only admin can access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$error = '';
$success = '';

// Fetch all non-admin users
$users = $conn->query("SELECT id, name, email, role FROM users WHERE role!='admin' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (!$user_id || !$new_pass || !$confirm_pass) {
        $error = "All fields are required.";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match.";
    } else {
        // Check user exists and is not admin
        $stmt = $conn->prepare("SELECT id,name FROM users WHERE id=? AND role!='admin'");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "User not found or cannot reset admin password.";
        } else {
            // Update password
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $conn->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash,$user_id]);
            $success = "Password for '{$user['name']}' updated successfully!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Reset User Password</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
<h3>Reset User Password</h3>

<?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<form method="POST" class="mb-3">
    <label for="user_id">Select User</label>
    <select name="user_id" id="user_id" class="form-select mb-2" required>
        <option value="">-- Select User --</option>
        <?php foreach($users as $u): ?>
        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name'].' ('.$u['role'].')') ?></option>
        <?php endforeach; ?>
    </select>

    <input type="password" name="new_password" class="form-control mb-2" placeholder="New Password" required>
    <input type="password" name="confirm_password" class="form-control mb-2" placeholder="Confirm Password" required>
    <button type="submit" class="btn btn-primary w-100">Reset Password</button>
</form>
</div>
</body>
</html>
