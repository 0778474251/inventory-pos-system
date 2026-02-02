<?php
require __DIR__ . "/../config/db.php";
session_start();

// Only accountant
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'accountant') {
    header("Location: ../auth/login.php");
    exit;
}

$name = $_SESSION['user']['name'] ?? 'Accountant';

// Handle search filter
$search = $_GET['search'] ?? '';
$minPrice = $_GET['minPrice'] ?? '';
$maxPrice = $_GET['maxPrice'] ?? '';

try {
    $query = "SELECT name, price, quantity, (price*quantity) as value FROM products WHERE 1";
    $params = [];

    if ($search !== '') {
        $query .= " AND name LIKE ?";
        $params[] = "%$search%";
    }
    if ($minPrice !== '' && is_numeric($minPrice)) {
        $query .= " AND price >= ?";
        $params[] = $minPrice;
    }
    if ($maxPrice !== '' && is_numeric($maxPrice)) {
        $query .= " AND price <= ?";
        $params[] = $maxPrice;
    }

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalValue = array_sum(array_column($products, 'value'));
} catch (PDOException $e) {
    $products = [];
    $totalValue = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Stock Valuation</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<style>
:root {
    --primary:#1e40af; --secondary:#0f172a; --success:#16a34a; --light:#f8fafc; --card:#fff; --border:#e5e7eb;
}
body { font-family:'Inter',sans-serif; background:var(--light); margin:0; }
.sidebar { width:220px; height:100vh; position:fixed; top:0; left:0; background:var(--secondary); padding-top:60px; overflow-y:auto; }
.sidebar a { display:block; padding:14px 20px; color:#fff; text-decoration:none; margin-bottom:5px; border-radius:6px; font-weight:500; transition:0.2s; }
.sidebar a:hover, .sidebar .active { background:var(--primary); }
.topnav { position:fixed; top:0; left:220px; width:calc(100% - 220px); height:60px; background:#fff; display:flex; align-items:center; justify-content:space-between; padding:0 25px; border-bottom:1px solid var(--border); z-index:1000; }
.topnav h4 { margin:0; }
.content { margin-left:220px; padding:25px; margin-top:70px; max-width:calc(100% - 240px); min-height:calc(100vh - 70px); }
.card { border-radius:12px; background:var(--card); padding:20px; box-shadow:0 4px 12px rgba(0,0,0,0.08); margin-bottom:20px; }
.kpi-card { border-radius:12px; background:#fff; padding:20px; text-align:center; box-shadow:0 3px 8px rgba(0,0,0,0.07); }
.kpi-card h5 { font-weight:600; margin-bottom:10px; }
.kpi-card p { font-size:1.8rem; font-weight:700; margin:0; }
.table-responsive { overflow-x:auto; width:100%; }
.table thead th { background:var(--primary); color:#fff; }
.table tbody tr:hover { background:#e1e5ea; cursor:default; }
tfoot tr { font-weight:bold; background:#e5e7eb; }
.btn { border-radius:6px; }
@media(max-width:768px){
    .sidebar { display:none; }
    .topnav { width:100%; left:0; padding:0 15px; }
    .content { margin-left:0; padding:15px; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
    <a href="sales_summary.php"><i class="fas fa-chart-line me-2"></i> Sales Summary</a>
    <a href="stock_valuation.php" class="active"><i class="fas fa-boxes me-2"></i> Stock Valuation</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Top Navbar -->
<div class="topnav">
    <h4>Accountant Dashboard</h4>
    <div>
        <span>Welcome, <strong><?= htmlspecialchars($name) ?></strong></span>
        <a href="../auth/logout.php" class="ms-3">Logout</a>
    </div>
</div>

<!-- Content -->
<div class="content container-fluid">

    <h3 class="mb-4">Stock Valuation</h3>

    <!-- Filter -->
    <form class="row g-3 mb-4" method="get">
        <div class="col-md-4">
            <input type="text" class="form-control" name="search" placeholder="Search product name..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-2">
            <input type="number" step="0.01" class="form-control" name="minPrice" placeholder="Min Price" value="<?= htmlspecialchars($minPrice) ?>">
        </div>
        <div class="col-md-2">
            <input type="number" step="0.01" class="form-control" name="maxPrice" placeholder="Max Price" value="<?= htmlspecialchars($maxPrice) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Filter</button>
        </div>
        <div class="col-md-2">
            <button type="button" id="exportCSV" class="btn btn-success w-100"><i class="fas fa-file-csv me-1"></i> CSV</button>
        </div>
    </form>

    <!-- KPI Cards -->
    <div class="d-flex flex-wrap gap-3 mb-4">
        <div class="kpi-card flex-fill">
            <h5>Total Products</h5>
            <p><?= count($products) ?></p>
            <i class="fas fa-box fs-2 text-success"></i>
        </div>
        <div class="kpi-card flex-fill">
            <h5>Total Stock Value</h5>
            <p>$<?= number_format($totalValue,2) ?></p>
            <i class="fas fa-dollar-sign fs-2 text-primary"></i>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card">
        <div class="table-responsive">
            <table id="productsTable" class="table table-striped table-bordered align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Total Value</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($products): ?>
                        <?php foreach ($products as $index => $p): ?>
                        <tr>
                            <td><?= $index+1 ?></td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td>$<?= number_format($p['price'],2) ?></td>
                            <td><?= $p['quantity'] ?></td>
                            <td>$<?= number_format($p['value'],2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No products available</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Total Stock Value</th>
                        <th>$<?= number_format($totalValue,2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <a href="dashboard.php" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left me-2"></i> Back to Dashboard</a>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
// Initialize DataTables with 10 products per page and Bootstrap pagination
$(document).ready(function() {
    $('#productsTable').DataTable({
        paging: true,
        searching: true,
        info: true,
        ordering: true,
        order: [[1,'asc']],
        pageLength: 10,
        lengthChange: false,
        language: {
            paginate: {
                previous: '<i class="fas fa-chevron-left"></i>',
                next: '<i class="fas fa-chevron-right"></i>'
            }
        }
    });
});

// CSV Export
document.getElementById('exportCSV').addEventListener('click', ()=> {
    let csv = "Product Name,Unit Price,Quantity,Total Value\n";
    <?php foreach($products as $p): ?>
    csv += "<?= addslashes($p['name']) ?>,<?= $p['price'] ?>,<?= $p['quantity'] ?>,<?= $p['value'] ?>\n";
    <?php endforeach; ?>
    const blob = new Blob([csv], {type:'text/csv'});
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = "stock_valuation.csv";
    a.click();
});
</script>
</body>
</html>
