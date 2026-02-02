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

// Fetch low stock products
try {
    $stmt = $conn->prepare("
        SELECT p.id, p.name, p.quantity, p.reorder_level, pc.name AS category
        FROM products p
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        WHERE p.quantity <= p.reorder_level
        ORDER BY p.quantity ASC
    ");
    $stmt->execute();
    $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Counters
    $totalLowStock = count($lowStockProducts);
    $criticalStock = count(array_filter($lowStockProducts, fn($p) => $p['quantity'] == 0));

    // Category-wise stock counts
    $categoryCounts = [];
    $categories = [];
    foreach($lowStockProducts as $p){
        $categoryCounts[$p['category']] = ($categoryCounts[$p['category']] ?? 0) + 1;
        $categories[$p['category']] = true;
    }

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Database error: {$e->getMessage()}</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Interactive Stock Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { min-height:100vh; display:flex; background-color:#f4f6f9; }
.sidebar { width:220px; background-color:#343a40; color:#fff; flex-shrink:0; }
.sidebar a { color:#fff; text-decoration:none; }
.sidebar .nav-link.active { background-color:#495057; }
.content { flex-grow:1; padding:20px; }
.critical { background-color: #f8d7da !important; }
.low { background-color: #fff3cd !important; }
.table-hover tbody tr:hover { background-color: #e2e6ea; }
.card-counter { border-radius:8px; padding:20px; color:#fff; margin-bottom:20px; box-shadow:0 4px 6px rgba(0,0,0,0.1);}
.card-low { background-color:#ffc107; }
.card-critical { background-color:#dc3545; }
.refresh-info { font-size:0.9rem; color:#6c757d; }
.chart-container { margin-bottom:30px; background-color:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 6px rgba(0,0,0,0.05);}
.filters { margin-bottom:20px; }
</style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar d-flex flex-column p-3">
    <h3 class="text-center mb-4">Inventory</h3>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
        <li><a href="products.php" class="nav-link">Products</a></li>
        <li><a href="Stock_alerts.php" class="nav-link active">Stock Alerts</a></li>
        <li><a href="categories.php" class="nav-link">Categories</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="content">
<h2 class="mb-4">Interactive Stock Dashboard</h2>
<p class="refresh-info">Table and charts update automatically every 10 seconds. Use filters below:</p>

<!-- Top Counters -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card-counter card-low text-center">
            <h5>Total Low Stock</h5>
            <h2 id="totalLowStock"><?= $totalLowStock ?></h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-counter card-critical text-center">
            <h5>Critical Stock</h5>
            <h2 id="criticalStock"><?= $criticalStock ?></h2>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row">
    <div class="col-md-6">
        <div class="chart-container">
            <canvas id="barChart"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="chart-container">
            <canvas id="pieChart"></canvas>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="filters row mb-3">
    <div class="col-md-4 mb-2">
        <input type="text" id="searchInput" class="form-control" placeholder="Search product name">
    </div>
    <div class="col-md-4 mb-2">
        <select id="categoryFilter" class="form-select">
            <option value="all">All Categories</option>
            <?php foreach($categories as $cat=>$v): ?>
                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4 mb-2">
        <select id="statusFilter" class="form-select">
            <option value="all">All Status</option>
            <option value="low">Low</option>
            <option value="critical">Critical</option>
        </select>
    </div>
</div>

<!-- Stock Table -->
<div class="table-responsive">
<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Quantity</th>
            <th>Reorder Level</th>
            <th>Category</th>
            <th>Status</th>
            <th>Stock Level</th>
        </tr>
    </thead>
    <tbody id="stock-table-body">
        <?php foreach($lowStockProducts as $p): 
            $rowClass = ($p['quantity']==0) ? 'critical' : 'low';
            $badgeClass = ($p['quantity']==0) ? 'badge bg-danger' : 'badge bg-warning text-dark';
            $percentage = min(100, ($p['quantity']/max($p['reorder_level'],1))*100);
        ?>
        <tr class="<?= $rowClass ?>" data-category="<?= htmlspecialchars($p['category']) ?>" data-status="<?= $rowClass ?>">
            <td><?= htmlspecialchars($p['id']) ?></td>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['quantity']) ?></td>
            <td><?= htmlspecialchars($p['reorder_level']) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><span class="<?= $badgeClass ?>"><?= ($p['quantity']==0 ? 'Critical' : 'Low') ?></span></td>
            <td>
                <div class="progress" style="height:20px;">
                    <div class="progress-bar <?= $rowClass=='critical' ? 'bg-danger' : 'bg-warning' ?>" style="width:<?= $percentage ?>%">
                        <?= round($percentage) ?>%
                    </div>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Charts
const barCtx = document.getElementById('barChart').getContext('2d');
const barChart = new Chart(barCtx, {
    type: 'bar',
    data: { labels:['Low Stock','Critical Stock'], datasets:[{label:'Products', data:[<?= $totalLowStock ?>,<?= $criticalStock ?>], backgroundColor:['#ffc107','#dc3545']}]},
    options:{responsive:true,plugins:{legend:{display:false}}}
});

const pieCtx = document.getElementById('pieChart').getContext('2d');
const pieChart = new Chart(pieCtx, {
    type:'pie',
    data:{labels: <?= json_encode(array_keys($categoryCounts)) ?>, datasets:[{data: <?= json_encode(array_values($categoryCounts)) ?>, backgroundColor:['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF','#FF9F40','#C9CBCF']}]},
    options:{responsive:true}
});

// Filters
function applyFilters() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const category = document.getElementById('categoryFilter').value;
    const status = document.getElementById('statusFilter').value;

    document.querySelectorAll('#stock-table-body tr').forEach(tr => {
        const name = tr.children[1].innerText.toLowerCase();
        const cat = tr.dataset.category;
        const stat = tr.dataset.status;
        const show = 
            (name.includes(search)) && 
            (category==='all' || cat===category) &&
            (status==='all' || stat===status);
        tr.style.display = show ? '' : 'none';
    });
}

document.getElementById('searchInput').addEventListener('input', applyFilters);
document.getElementById('categoryFilter').addEventListener('change', applyFilters);
document.getElementById('statusFilter').addEventListener('change', applyFilters);

// Auto-refresh
function refreshStock() {
    fetch('Stock_alerts.php')
    .then(r => r.text())
    .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html,'text/html');

        // Update table
        const newTbody = doc.querySelector('#stock-table-body');
        const oldTbody = document.querySelector('#stock-table-body');
        if(newTbody && oldTbody) oldTbody.innerHTML = newTbody.innerHTML;

        // Update counters
        document.querySelector('#totalLowStock').innerText = doc.querySelector('#totalLowStock').innerText;
        document.querySelector('#criticalStock').innerText = doc.querySelector('#criticalStock').innerText;

        // Update charts
        barChart.data.datasets[0].data = [doc.querySelector('#totalLowStock').innerText, doc.querySelector('#criticalStock').innerText];

        const newCategoryCounts = {};
        doc.querySelectorAll('#stock-table-body tr').forEach(tr => {
            const cat = tr.dataset.category;
            newCategoryCounts[cat] = (newCategoryCounts[cat]||0)+1;
        });
        pieChart.data.labels = Object.keys(newCategoryCounts);
        pieChart.data.datasets[0].data = Object.values(newCategoryCounts);
        pieChart.update();
        barChart.update();

        applyFilters(); // re-apply filters after refresh
    });
}

setInterval(refreshStock,10000);
</script>
</body>
</html>
