<?php
require __DIR__ . "/../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['accountant','admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['user']['name'] ?? 'User');

/* ================= FILTER DATES ================= */
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Financial Report</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body {font-family:Inter,sans-serif; background:#f4f6f9; margin:0;}

/* Sidebar */
.sidebar {
    width:220px; height:100vh; position:fixed; top:0; left:0; background:#111827; padding-top:65px;
}
.sidebar a {
    display:block; padding:12px 20px; color:#e5e7eb; text-decoration:none; border-radius:8px; margin:4px 10px;
}
.sidebar a:hover, .sidebar .active { background:#2563eb; }

/* Topnav */
.topnav {
    position:fixed; top:0; left:220px; right:0; height:60px;
    background:#fff; border-bottom:1px solid #e5e7eb;
    display:flex; justify-content:space-between; align-items:center; padding:0 20px; z-index:100;
}

/* Content */
.container-box {
    margin-left:220px; padding:80px 24px 24px;
}

/* Cards */
.summary-card {
    border-radius:12px; padding:20px; background:#fff; box-shadow:0 6px 18px rgba(0,0,0,.06);
    text-align:center; height:100%;
}
.summary-card h6 { font-size:14px; color:#6b7280; }
.summary-card p { font-size:20px; font-weight:600; margin:5px 0; }

/* Table */
.table thead th { background:#2563eb; color:#fff; }
.table tbody tr:hover { background:#e1e5ea; }
.btn-pay { border-radius:6px; padding:4px 10px; font-size:0.85rem; }

/* Responsive */
@media(max-width:992px){
    .sidebar { display:none; }
    .topnav { left:0; }
    .container-box { margin-left:0; padding:15px; }
    .row.g-4 > div { margin-bottom:15px; }
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
    <a class="active"><i class="fas fa-file-invoice-dollar me-2"></i> Financial Report</a>
    <a href="sales_summary.php"><i class="fas fa-chart-line me-2"></i> Sales Summary</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- TOPNAV -->
<div class="topnav">
    <strong>Sales Financial Report</strong>
    <div>Welcome, <?= $name ?> <a href="../auth/logout.php" class="ms-3 btn btn-outline-secondary btn-sm">Logout</a></div>
</div>

<!-- CONTENT -->
<div class="container-box">

<h3 class="mb-2">Sales Financial Report</h3>
<p class="text-muted mb-4">Filter by date range</p>

<form id="filtersForm" class="row g-3 mb-4">
    <div class="col-md-3">
        <label class="form-label">From</label>
        <input type="date" name="from" class="form-control" value="<?= $from ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">To</label>
        <input type="date" name="to" class="form-control" value="<?= $to ?>">
    </div>
    <div class="col-md-2 align-self-end">
        <button class="btn btn-primary w-100">Filter</button>
    </div>
</form>

<!-- SUMMARY CARDS -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="summary-card">
            <small>Total Orders</small>
            <p id="orders">0</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="summary-card">
            <small>Total Sales</small>
            <p id="totalSales">LD 0<br>$0</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="summary-card text-success">
            <small>Total Paid</small>
            <p id="paid">LD 0<br>$0</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="summary-card text-danger">
            <small>Total Owed</small>
            <p id="owed">LD 0<br>$0</p>
        </div>
    </div>
</div>

<!-- DETAILED TABLE -->
<div class="card p-4">
<h5 class="mb-3">Order Payment Breakdown</h5>
<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead>
<tr>
<th>#</th><th>Customer</th><th>Date</th>
<th>Total LD</th><th>Paid LD</th><th>Owed LD</th>
<th>Total USD</th><th>Paid USD</th><th>Owed USD</th>
<th>Status</th><th>Action</th>
</tr>
</thead>
<tbody id="ordersBody">
<tr><td colspan="11" class="text-center text-muted">Loading…</td></tr>
</tbody>
</table>
</div>
</div>

</div>

<script>
const form=document.getElementById('filtersForm');
const orders=document.getElementById('orders');
const totalSales=document.getElementById('totalSales');
const paid=document.getElementById('paid');
const owed=document.getElementById('owed');
const ordersBody=document.getElementById('ordersBody');

function loadData(){
    const params=new URLSearchParams(new FormData(form));
    fetch('sales_ajax.php?'+params)
    .then(r=>r.json())
    .then(d=>{
        orders.innerText=d.summary.orders;
        totalSales.innerHTML=`LD ${d.summary.total_ld.toFixed(2)}<br>$${d.summary.total_usd.toFixed(2)}`;
        paid.innerHTML=`LD ${d.summary.paid_ld.toFixed(2)}<br>$${d.summary.paid_usd.toFixed(2)}`;
        owed.innerHTML=`LD ${d.summary.owed_ld.toFixed(2)}<br>$${d.summary.owed_usd.toFixed(2)}`;

        ordersBody.innerHTML='';
        if(!d.orders.length){
            ordersBody.innerHTML='<tr><td colspan="11" class="text-center">No sales found</td></tr>';
            return;
        }

        d.orders.forEach(o=>{
            ordersBody.innerHTML+=`
            <tr>
                <td>#${o.id}</td>
                <td>${o.customer_name}</td>
                <td>${o.date}</td>
                <td>${o.total_ld.toFixed(2)}</td>
                <td>${o.paid_ld.toFixed(2)}</td>
                <td class="text-danger">${o.owed_ld.toFixed(2)}</td>
                <td>$${o.total_usd.toFixed(2)}</td>
                <td>$${o.paid_usd.toFixed(2)}</td>
                <td class="text-danger">$${o.owed_usd.toFixed(2)}</td>
                <td>${o.owed_ld<=0?'PAID':'OWING'}</td>
                <td>${o.owed_ld>0?`<button class="btn btn-sm btn-warning btn-pay" onclick="pay(${o.id},${o.owed_ld})">Pay</button>`:''}</td>
            </tr>`;
        });
    });
}

function pay(id,balance){
    let amt=parseFloat(prompt("Enter payment amount"));
    if(isNaN(amt)||amt<=0||amt>balance)return alert("Invalid amount");
    fetch('pay_balance.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id,amt})
    }).then(r=>r.json()).then(d=>{
        if(d.success){loadData();}else alert(d.message);
    });
}

form.addEventListener('submit',e=>{e.preventDefault(); loadData();});
loadData();
</script>

</body>
</html>
