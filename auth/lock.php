<?php
require __DIR__ . "/../config/db.php";

if (!isset($_SESSION['LOCKED'], $_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    $hash = $stmt->fetchColumn();

    if ($hash && password_verify($password, $hash)) {
        unset($_SESSION['LOCKED']);
        $_SESSION['LAST_ACTIVITY'] = time();

        header("Location: ../dashboard.php");
        exit;
    } else {
        $error = "Incorrect password";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Session Locked</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex justify-content-center align-items-center vh-100 bg-light">

<div class="card p-4 shadow" style="width:350px;">
    <h4 class="text-center mb-3">Session Locked 🔒</h4>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="password" name="password" class="form-control mb-3"
               placeholder="Enter password to continue" required>
        <button class="btn btn-primary w-100">Unlock</button>
    </form>
</div>

</body>
</html>
