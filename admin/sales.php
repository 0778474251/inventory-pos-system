<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------------- SECURITY ---------------- */
$allowed_roles = ['admin', 'sales'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'];

/* ---------------- FETCH SALES ---------------- */
$sales = $conn->query("
    SELECT s.id, s.total, s.created_at, u.name AS cashier
    FROM sales s
    JOIN users u ON u.id = s.user_id
    ORDER BY s.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<title>Sales History</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid p-3">
<h4>Sales History — <?= htmlspecialchars($name) ?></h4>

<table class="table table-bordered table-striped mt-3">
<thead class="table-dark">
<tr>
<th>#</th>
<th>Sale ID</th>
<th>Cashier</th>
<th>Date</th>
<th>Total</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach($sales as $i=>$s): ?>
<tr>
<td><?= $i+1 ?></td>
<td><?= $s['id'] ?></td>
<td><?= htmlspecialchars($s['cashier']) ?></td>
<td><?= $s['created_at'] ?></td>
<td>$<?= number_format($s['total'],2) ?></td>
<td>
<a href="receipt.php?sale_id=<?= $s['id'] ?>" target="_blank" class="btn btn-sm btn-primary">
<i class="fas fa-print"></i> Receipt
</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
</body>
</html>
