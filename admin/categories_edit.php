<?php
require "../config/db.php";

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) session_start();

// Only Admin or Inventory roles
$allowed_roles = ['admin','inventory'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    echo "<div class='alert alert-danger'>Access denied</div>";
    exit;
}

// Get category ID from query string
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch category
$stmt = $conn->prepare("SELECT * FROM product_categories WHERE id=:id");
$stmt->execute(['id'=>$id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    echo "<div class='alert alert-danger'>Category not found.</div>";
    exit;
}

// Handle form submission
if(isset($_POST['update_category'])){
    $name = trim($_POST['name']);
    if($name !== ''){
        $stmt = $conn->prepare("UPDATE product_categories SET name=:name WHERE id=:id");
        $stmt->execute(['name'=>$name,'id'=>$id]);
        header("Location: categories.php");
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Category - Inventory Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { display:flex; min-height:100vh; background-color:#f4f6f9; }
.sidebar { width:220px; background-color:#343a40; color:#fff; flex-shrink:0; }
.sidebar a { color:#fff; text-decoration:none; }
.sidebar .nav-link.active { background-color:#495057; }
.content { flex-grow:1; padding:20px; }
.card { padding:20px; border-radius:8px; background-color:#fff; box-shadow:0 4px 6px rgba(0,0,0,0.05);}
</style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar d-flex flex-column p-3">
    <h3 class="text-center mb-4">Inventory</h3>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
        <li><a href="products.php" class="nav-link">Products</a></li>
        <li><a href="Stock_alerts.php" class="nav-link">Stock Alerts</a></li>
        <li><a href="categories.php" class="nav-link active">Categories</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="content">
<h2 class="mb-4">Edit Category</h2>

<div class="card">
    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Category Name</label>
            <input type="text" name="name" id="name" class="form-control" required value="<?= htmlspecialchars($category['name']) ?>">
        </div>
        <button type="submit" name="update_category" class="btn btn-success">Update Category</button>
        <a href="categories.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
