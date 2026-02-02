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

// Handle AJAX update request
if(isset($_POST['update_id']) && isset($_POST['update_name'])){
    $id = (int)$_POST['update_id'];
    $name = trim($_POST['update_name']);
    if($name !== ''){
        $stmt = $conn->prepare("UPDATE product_categories SET name=:name WHERE id=:id");
        $stmt->execute(['name'=>$name,'id'=>$id]);
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'error'=>'Name cannot be empty']);
    }
    exit;
}

// Handle Delete Category
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM product_categories WHERE id=:id");
    $stmt->execute(['id'=>$id]);
    header("Location: categories.php");
    exit;
}

// Handle Add Category
if(isset($_POST['add_category'])){
    $name = trim($_POST['name']);
    if($name !== ''){
        $stmt = $conn->prepare("INSERT INTO product_categories (name) VALUES (:name)");
        $stmt->execute(['name'=>$name]);
        header("Location: categories.php");
        exit;
    }
}

// Fetch all categories
$stmt = $conn->query("SELECT * FROM product_categories ORDER BY name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inventory Dashboard - Categories</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { display:flex; min-height:100vh; background-color:#f4f6f9; }
.sidebar { width:220px; background-color:#343a40; color:#fff; flex-shrink:0; }
.sidebar a { color:#fff; text-decoration:none; }
.sidebar .nav-link.active { background-color:#495057; }
.content { flex-grow:1; padding:20px; }
.table-hover tbody tr:hover { background-color:#e2e6ea; }
input.inline-edit { border:none; background:transparent; width:100%; cursor:text; }
input.inline-edit:focus { outline:none; border-bottom:1px solid #007bff; background-color:#e9f5ff; }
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
<h2 class="mb-4">Manage Categories (Inline Editable)</h2>

<!-- Add Category Form -->
<div class="card mb-4 p-3 shadow-sm">
    <h5>Add New Category</h5>
    <form method="POST">
        <div class="input-group">
            <input type="text" name="name" class="form-control" placeholder="Category Name" required>
            <button class="btn btn-primary" type="submit" name="add_category">Add</button>
        </div>
    </form>
</div>

<!-- Categories Table -->
<div class="table-responsive">
<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Name (Click to Edit)</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($categories as $cat): ?>
        <tr data-id="<?= $cat['id'] ?>">
            <td><?= htmlspecialchars($cat['id']) ?></td>
            <td>
                <input type="text" class="inline-edit" value="<?= htmlspecialchars($cat['name']) ?>">
            </td>
            <td>
                <!-- Only Delete button -->
                <a href="categories.php?delete=<?= $cat['id'] ?>" onclick="return confirm('Delete this category?');" class="btn btn-sm btn-danger">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($categories)===0): ?>
        <tr><td colspan="3" class="text-center">No categories found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Inline edit AJAX update
document.querySelectorAll('input.inline-edit').forEach(input=>{
    input.addEventListener('blur', function(){
        const tr = input.closest('tr');
        const id = tr.dataset.id;
        const name = input.value.trim();
        if(name === '') return;

        fetch('categories.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body: `update_id=${id}&update_name=${encodeURIComponent(name)}`
        }).then(r=>r.json())
        .then(res=>{
            if(!res.success) alert(res.error || 'Update failed');
        })
        .catch(err=>alert('AJAX error: '+err));
    });
});
</script>

</body>
</html>
