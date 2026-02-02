<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= ACCESS CONTROL ================= */
$allowed_roles = ['admin','inventory'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    exit("Access denied");
}

$name = $_SESSION['user']['name'] ?? 'User';
$success = null;
$errors = [];

/* ================= FETCH DATA ================= */
$categories = $conn->query("SELECT * FROM product_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$currencies = $conn->query("SELECT * FROM currencies ORDER BY code ASC")->fetchAll(PDO::FETCH_ASSOC);

/* ================= ADD PRODUCT ================= */
if (isset($_POST['add_product'])) {

    $nameP = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $purchased_price = floatval($_POST['purchased_price'] ?? 0);
    $qty = intval($_POST['quantity'] ?? 0);
    $reorder = intval($_POST['reorder_level'] ?? 5);
    $cat = $_POST['category_id'] ?? null;
    $cur = $_POST['currency_id'] ?? null;

    if (!$nameP) $errors['name'] = "Product name is required";
    if (!$description) $errors['description'] = "Description is required";
    if (!$cat) $errors['category_id'] = "Category is required";
    if (!$cur) $errors['currency_id'] = "Currency is required";

    // Check duplicates
    if ($sku) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE sku=?");
        $stmt->execute([$sku]);
        if ($stmt->fetchColumn() > 0) $errors['sku'] = "SKU already exists";
    }
    if ($barcode) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE barcode=?");
        $stmt->execute([$barcode]);
        if ($stmt->fetchColumn() > 0) $errors['barcode'] = "Barcode already exists";
    }

    if (!$errors) {
        $stmt = $conn->prepare("
            INSERT INTO products 
            (name, description, sku, barcode, price, purchased_price, quantity, reorder_level, category_id, currency_id, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$nameP, $description, $sku, $barcode, $price, $purchased_price, $qty, $reorder, $cat, $cur]);
        $success = "Product added successfully!";
    }
}

/* ================= EDIT PRODUCT ================= */
if (isset($_POST['edit_product'])) {

    $id = $_POST['id'];
    $nameP = trim($_POST['name']);
    $description = trim($_POST['description']);
    $sku = trim($_POST['sku'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $purchased_price = floatval($_POST['purchased_price'] ?? 0);
    $qty = intval($_POST['quantity'] ?? 0);
    $reorder = intval($_POST['reorder_level'] ?? 5);
    $cat = $_POST['category_id'] ?? null;
    $cur = $_POST['currency_id'] ?? null;

    if (!$nameP) $errors['name_'.$id] = "Product name is required";
    if (!$description) $errors['description_'.$id] = "Description is required";
    if (!$cat) $errors['category_id_'.$id] = "Category is required";
    if (!$cur) $errors['currency_id_'.$id] = "Currency is required";

    // Check duplicates excluding current product
    if ($sku) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE sku=? AND id!=?");
        $stmt->execute([$sku, $id]);
        if ($stmt->fetchColumn() > 0) $errors['sku_'.$id] = "SKU already exists";
    }
    if ($barcode) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE barcode=? AND id!=?");
        $stmt->execute([$barcode, $id]);
        if ($stmt->fetchColumn() > 0) $errors['barcode_'.$id] = "Barcode already exists";
    }

    if (!$errors) {
        $stmt = $conn->prepare("
            UPDATE products SET 
            name=?, description=?, sku=?, barcode=?, price=?, purchased_price=?, quantity=?, reorder_level=?, category_id=?, currency_id=?
            WHERE id=?
        ");
        $stmt->execute([$nameP, $description, $sku, $barcode, $price, $purchased_price, $qty, $reorder, $cat, $cur, $id]);
        $success = "Product updated successfully!";
    }
}

/* ================= DELETE PRODUCT ================= */
if (isset($_POST['delete_product'])) {
    $id = $_POST['id'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->execute([$id]);
    $success = "Product deleted successfully!";
}

/* ================= FETCH PRODUCTS ================= */
$products = $conn->query("
    SELECT 
        p.*, 
        c.name AS category_name, 
        cu.code AS currency_code
    FROM products p
    LEFT JOIN product_categories c ON p.category_id = c.id
    LEFT JOIN currencies cu ON p.currency_id = cu.id
    ORDER BY p.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= STOCK STATUS FUNCTION ================= */
function stockStatus($qty, $reorder) {
    if ($qty <= 0) return '<span class="badge bg-danger">Out</span>';
    if ($qty <= $reorder) return '<span class="badge bg-warning text-dark">Low</span>';
    return '<span class="badge bg-success">In</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">
<style>
body { background:#f8f9fa; font-family:Inter,sans-serif; }
.sidebar { width:220px;height:100vh;position:fixed;background:#1f2937;padding-top:60px; }
.sidebar a { color:#fff;display:block;padding:12px 20px;text-decoration:none;border-radius:8px; }
.sidebar a:hover { background:#3b82f6; }
.topnav { height:60px;position:fixed;left:220px;width:calc(100% - 220px); background:#fff;display:flex;align-items:center; justify-content:space-between;padding:0 25px;border-bottom:1px solid #ddd; }
.content { margin-left:220px;margin-top:80px;padding:20px; }
.card { border-radius:12px;box-shadow:0 4px 16px rgba(0,0,0,.08); }
td { max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
.is-invalid { border-color: #dc3545; }
.invalid-feedback { display:block; }
</style>
</head>
<body>
<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-gauge me-2"></i>Dashboard</a>
    <a href="../auth/logout.php"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
</div>
<div class="topnav">
    <h5 class="m-0">Manage Products</h5>
    <div>Welcome, <b><?= htmlspecialchars($name) ?></b></div>
</div>
<div class="content container-fluid">

<?php if($success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?= htmlspecialchars($success) ?>
    <button class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5>Products</h5>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addProductModal">
        <i class="fa fa-plus-circle me-1"></i> Add Product
    </button>
</div>

<!-- ADD PRODUCT MODAL -->
<div class="modal fade" id="addProductModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content">
<form method="POST">
<div class="modal-header">
<h5 class="modal-title">Add Product</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body row g-3">
<div class="col-md-3">
<input name="name" class="form-control <?= isset($errors['name'])?'is-invalid':'' ?>" placeholder="Product Name" required>
<div class="invalid-feedback"><?= $errors['name'] ?? '' ?></div>
</div>

<div class="col-md-4">
<textarea name="description" class="form-control <?= isset($errors['description'])?'is-invalid':'' ?>" rows="2" placeholder="Description" required></textarea>
<div class="invalid-feedback"><?= $errors['description'] ?? '' ?></div>
</div>

<div class="col-md-2">
<input name="sku" class="form-control <?= isset($errors['sku'])?'is-invalid':'' ?>" placeholder="SKU">
<div class="invalid-feedback"><?= $errors['sku'] ?? '' ?></div>
</div>

<div class="col-md-2">
<input name="barcode" class="form-control <?= isset($errors['barcode'])?'is-invalid':'' ?>" placeholder="Barcode">
<div class="invalid-feedback"><?= $errors['barcode'] ?? '' ?></div>
</div>

<div class="col-md-2">
<input type="number" step="0.01" name="price" class="form-control" placeholder="Selling Price" required>
</div>

<div class="col-md-2">
<input type="number" step="0.01" name="purchased_price" class="form-control" placeholder="Purchased Price" required>
</div>

<div class="col-md-1">
<input type="number" name="quantity" class="form-control" placeholder="Qty" required>
</div>

<div class="col-md-1">
<input type="number" name="reorder_level" class="form-control" placeholder="Reorder" value="5" required>
</div>

<div class="col-md-2">
<select name="category_id" class="form-select <?= isset($errors['category_id'])?'is-invalid':'' ?>" required>
<option value="">Category</option>
<?php foreach($categories as $c): ?>
<option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
<?php endforeach; ?>
</select>
<div class="invalid-feedback"><?= $errors['category_id'] ?? '' ?></div>
</div>

<div class="col-md-2">
<select name="currency_id" class="form-select <?= isset($errors['currency_id'])?'is-invalid':'' ?>" required>
<option value="">Currency</option>
<?php foreach($currencies as $c): ?>
<option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code']) ?></option>
<?php endforeach; ?>
</select>
<div class="invalid-feedback"><?= $errors['currency_id'] ?? '' ?></div>
</div>
</div>
<div class="modal-footer">
<button name="add_product" class="btn btn-success">Add Product</button>
</div>
</form>
</div>
</div>
</div>

<!-- PRODUCTS TABLE -->
<div class="card p-3">
<table class="table table-hover" id="productsTable">
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Description</th>
<th>SKU</th>
<th>Barcode</th>
<th>Selling</th>
<th>Purchased</th>
<th>Qty</th>
<th>Status</th>
<th>Reorder</th>
<th>Category</th>
<th>Currency</th>
<th class="text-center">Action</th>
</tr>
</thead>
<tbody>
<?php foreach($products as $p): ?>
<tr>
<td><?= $p['id'] ?></td>
<td><?= htmlspecialchars($p['name']) ?></td>
<td><?= htmlspecialchars($p['description'] ?? '-') ?></td>
<td><?= htmlspecialchars($p['sku'] ?? '-') ?></td>
<td><?= htmlspecialchars($p['barcode'] ?? '-') ?></td>
<td><?= number_format($p['price'],2) ?></td>
<td><?= number_format($p['purchased_price'],2) ?></td>
<td><?= $p['quantity'] ?></td>
<td><?= stockStatus($p['quantity'], $p['reorder_level']) ?></td>
<td><?= $p['reorder_level'] ?></td>
<td><?= htmlspecialchars($p['category_name'] ?? '-') ?></td>
<td><?= htmlspecialchars($p['currency_code'] ?? '-') ?></td>
<td class="text-center">
<!-- Edit and Delete buttons go here -->
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
$(function(){
    $('#productsTable').DataTable({ order:[[0,'desc']], pageLength:10 });
});
</script>
</body>
</html>
