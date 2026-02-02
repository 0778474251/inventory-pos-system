<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------- ACCESS CONTROL ---------- */
$allowed_roles = ['admin','inventory','sales'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowed_roles)) {
    echo "<div class='alert alert-danger'>Access denied</div>";
    exit;
}

$name = $_SESSION['user']['name'] ?? 'User';

/* ---------- FETCH PRODUCTS ---------- */
try {
    $stmt = $conn->prepare("
        SELECT p.id, p.name, p.quantity, p.reorder_level, 
               pc.name AS category, cur.code AS currency
        FROM products p
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN currencies cur ON p.currency_id = cur.id
        ORDER BY p.quantity ASC, p.name ASC
    ");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lowStock = 0;
    $criticalStock = 0;
    $categoryCounts = [];
    $allProducts = [];

    foreach ($products as $p) {
        $status = 'ok';
        if ($p['quantity'] <= 2) $status = 'critical';
        elseif ($p['quantity'] <= 5) $status = 'low';

        if ($status === 'low') $lowStock++;
        if ($status === 'critical') $criticalStock++;

        if ($status !== 'ok') {
            $allProducts[] = array_merge($p, ['status' => $status]);
            if (!empty($p['category'])) {
                $categoryCounts[$p['category']] = ($categoryCounts[$p['category']] ?? 0) + 1;
            }
        }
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
<title>Stock Alerts Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { min-height:100vh; display:flex; background-color:#f4f6f9; margin:0; font-family:sans-serif; }
.sidebar { width:220px; background:#343a40; color:#fff; flex-shrink:0; }
.sidebar a { color:#fff; text-decoration:none; display:block; padding:12px 16px; margin:4px 8px; border-radius:6px; }
.sidebar a:hover, .sidebar a.active { background:#495057; }
.content { flex-grow:1; padding:20px; }
.critical { background-color:#f8d7da !important; }
.low { background-color:#fff3cd !important; }
.table-hover tbody tr:hover { background-color:#e2e6ea; }
.card-counter { border-radius:8px; padding:20px; color:#fff; margin-bottom:20px; box-shadow:0 4px 6px rgba(0,0,0,0.1); text-align:center; cursor:pointer;}
.card-low { background-color:#ffc107; }
.card-critical { background-color:#dc3545; }
.refresh-info { font-size:0.9rem; color:#6c757d; }
.chart-container { margin-bottom:30px; background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 6px rgba(0,0,0,0.05); }
.filters { margin-bottom:20px; }
@media(max-width:768px){ .sidebar{display:none;} }
</style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar d-flex flex-column p-3">
    <h3 class="text-center mb-4">Inventory</h3>
    <a href="dashboard.php">Dashboard</a>
    <a href="products.php">Products</a>
    <a href="stock_alerts.php" class="active">Stock Alerts</a>
    <a href="categories.php">Categories</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="content">
<h2 class="mb-4">Stock Alerts Dashboard</h2>
<p class="refresh-info">Only low and critical stock items are shown. Table updates every 10 seconds.</p>

<!-- Top Counters -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card-counter card-low" onclick="filterByStatus('low')" title="Click to view low stock">
            <h5>Total Low Stock</h5>
            <h2 id="totalLowStock"><?= $lowStock ?></h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-counter card-critical" onclick="filterByStatus('critical')" title="Click to view critical stock">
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
            <?php foreach($categoryCounts as $cat => $count): ?>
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
            <th>Currency</th>
            <th>Status</th>
            <th>Stock Level</th>
        </tr>
    </thead>
    <tbody id="stock-table-body">
        <?php foreach($allProducts as $p): 
            $badgeClass = $p['status'] === 'critical' ? 'badge bg-danger' : 'badge bg-warning text-dark';
            $percentage = min(100, ($p['quantity']/max($p['reorder_level'],1))*100);
        ?>
        <tr class="<?= $p['status'] ?>" data-category="<?= htmlspecialchars($p['category']) ?>" data-status="<?= $p['status'] ?>">
            <td><?= htmlspecialchars($p['id']) ?></td>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['quantity']) ?></td>
            <td><?= htmlspecialchars($p['reorder_level']) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><?= htmlspecialchars($p['currency'] ?: 'N/A') ?></td>
            <td><span class="<?= $badgeClass ?>"><?= ucfirst($p['status']) ?></span></td>
            <td>
                <div class="progress" style="height:20px;">
                    <div class="progress-bar <?= $p['status']=='critical'?'bg-danger':'bg-warning' ?>" style="width:<?= round($percentage) ?>%">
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
// Filters
function applyFilters() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const category = document.getElementById('categoryFilter').value;
    const status = document.getElementById('statusFilter').value;

    document.querySelectorAll('#stock-table-body tr').forEach(tr => {
        const name = tr.children[1].innerText.toLowerCase();
        const cat = tr.dataset.category;
        const stat = tr.dataset.status;
        const show = (name.includes(search)) && (category==='all'||cat===category) && (status==='all'||stat===status);
        tr.style.display = show ? '' : 'none';
    });
}

document.getElementById('searchInput').addEventListener('input', applyFilters);
document.getElementById('categoryFilter').addEventListener('change', applyFilters);
document.getElementById('statusFilter').addEventListener('change', applyFilters);

// Clickable cards to filter table by status
function filterByStatus(status) {
    document.getElementById('statusFilter').value = status;
    applyFilters();
    document.querySelector('#stock-table-body').scrollIntoView({behavior:'smooth'});
}

// Charts
const barChart = new Chart(document.getElementById('barChart').getContext('2d'), {
    type: 'bar',
    data: { 
        labels:['Low Stock','Critical Stock'], 
        datasets:[{ label:'Products', data:[<?= $lowStock ?>,<?= $criticalStock ?>], backgroundColor:['#ffc107','#dc3545'] }]
    },
    options:{
        responsive:true, 
        plugins:{legend:{display:false}},
        onClick: function(evt, item){
            if(item.length>0){
                const idx = item[0].index;
                filterByStatus(idx===0?'low':'critical');
            }
        }
    }
});

const pieChart = new Chart(document.getElementById('pieChart').getContext('2d'), {
    type:'pie',
    data:{
        labels: <?= json_encode(array_keys($categoryCounts)) ?>,
        datasets:[{ data: <?= json_encode(array_values($categoryCounts)) ?>, backgroundColor:['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF','#FF9F40','#C9CBCF'] }]
    },
    options:{responsive:true}
});

// Auto-refresh
function refreshStock() {
    fetch('stock_alerts.php')
    .then(r => r.text())
    .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html,'text/html');
        const newTbody = doc.querySelector('#stock-table-body');
        if(newTbody) document.querySelector('#stock-table-body').innerHTML = newTbody.innerHTML;

        document.getElementById('totalLowStock').innerText = doc.getElementById('totalLowStock').innerText;
        document.getElementById('criticalStock').innerText = doc.getElementById('criticalStock').innerText;

        const newCounts = {};
        document.querySelectorAll('#stock-table-body tr').forEach(tr=>{
            const cat = tr.dataset.category;
            newCounts[cat] = (newCounts[cat]||0)+1;
        });
        pieChart.data.labels = Object.keys(newCounts);
        pieChart.data.datasets[0].data = Object.values(newCounts);
        pieChart.update();

        barChart.data.datasets[0].data = [
            parseInt(document.getElementById('totalLowStock').innerText),
            parseInt(document.getElementById('criticalStock').innerText)
        ];
        barChart.update();

        applyFilters();
    });
}

setInterval(refreshStock,10000);
</script>
</body>
</html>
