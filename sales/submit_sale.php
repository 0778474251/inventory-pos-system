<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$name = $_SESSION['user']['name'] ?? 'Sales';

$products = $conn->query("
    SELECT id, name, price, quantity 
    FROM products
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Professional POS</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">

<style>
body{
    font-family:'Inter',sans-serif;
    background:#f0f2f5;
}
.sidebar{
    width:220px;
    height:100vh;
    position:fixed;
    background:#1f2937;
    padding-top:60px;
}
.sidebar a{
    display:block;
    padding:14px 20px;
    color:#fff;
    text-decoration:none;
    border-radius:8px;
}
.sidebar a:hover,.active{background:#3b82f6;}

.topnav{
    position:fixed;
    left:220px;
    right:0;
    height:60px;
    background:#fff;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 25px;
    border-bottom:1px solid #e5e7eb;
}
.content{
    margin-left:220px;
    margin-top:70px;
    padding:25px;
}
.card{
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,.08);
}
.qty-group button{
    width:38px;
}
@media(max-width:768px){
    .sidebar{display:none;}
    .topnav{left:0;}
    .content{margin-left:0;}
}
</style>
</head>

<body>

<div class="sidebar">
    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
    <a href="pos.php" class="active"><i class="fas fa-cash-register me-2"></i>POS</a>
    <a href="orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a>
    <a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
</div>

<div class="topnav">
    <h5 class="mb-0">Point of Sale</h5>
    <strong><?= htmlspecialchars($name) ?></strong>
</div>

<div class="content">
<h4 class="mb-4">Point of Sale</h4>

<!-- CUSTOMER -->
<div class="card p-3 mb-3">
<div class="row g-3">
    <div class="col-md-6">
        <label class="fw-semibold">Customer Name</label>
        <input type="text" id="customerName" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="fw-semibold">Amount Paid</label>
        <input type="number" id="amountPaid" class="form-control" step="0.01">
    </div>
</div>
</div>

<!-- PRODUCT -->
<div class="row g-2 mb-3">
<div class="col-lg-6">
    <input type="text" id="productSearch" class="form-control" placeholder="Search product">
    <select id="productSelect" class="form-select mt-2">
        <option value="">Select Product</option>
        <?php foreach($products as $p): ?>
        <option 
            value="<?= $p['id'] ?>"
            data-price="<?= $p['price'] ?>"
            data-stock="<?= $p['quantity'] ?>">
            <?= htmlspecialchars($p['name']) ?>
            — $<?= number_format($p['price'],2) ?>
            (Stock: <?= $p['quantity'] ?>)
        </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="col-lg-3">
<label class="fw-semibold">Quantity</label>
<div class="input-group qty-group">
    <button class="btn btn-outline-secondary" id="qtyMinus">−</button>
    <input type="number" id="qty" class="form-control text-center" value="1" min="1">
    <button class="btn btn-outline-secondary" id="qtyPlus">+</button>
</div>
</div>

<div class="col-lg-3 d-flex align-items-end">
<button id="addCartBtn" class="btn btn-primary w-100">
    <i class="fas fa-cart-plus"></i> Add
</button>
</div>
</div>

<!-- CART -->
<div class="card p-3">
<h5 class="mb-3">Cart</h5>

<div id="cartContainer"></div>

<div class="d-flex justify-content-between align-items-center mt-3">
    <h5>Total: $<span id="cartTotal">0.00</span></h5>
    <button id="submitSaleBtn" class="btn btn-success">
        <i class="fas fa-check"></i> Submit Sale
    </button>
</div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
function loadCart(){
    $.get('cart_ajax.php',function(data){
        $('#cartContainer').html(data);
        updateTotal();
    });
}

function updateTotal(){
    let total=0;
    $('.cart-subtotal').each(function(){
        total+=parseFloat($(this).text());
    });
    $('#cartTotal').text(total.toFixed(2));
}

$(function(){
loadCart();

$('#productSearch').on('input',function(){
    let s=$(this).val().toLowerCase();
    $('#productSelect option').each(function(){
        $(this).toggle($(this).text().toLowerCase().includes(s)||$(this).val()==="");
    });
});

$('#qtyPlus').click(function(){
    let max = $('#productSelect option:selected').data('stock') || 999;
    let q = parseInt($('#qty').val());
    if(q < max) $('#qty').val(q+1);
});

$('#qtyMinus').click(function(){
    let q = parseInt($('#qty').val());
    if(q > 1) $('#qty').val(q-1);
});

$('#addCartBtn').click(function(){
    let pid = $('#productSelect').val();
    let qty = parseInt($('#qty').val());
    let stock = $('#productSelect option:selected').data('stock');

    if(!pid) return alert('Select product');
    if(qty > stock) return alert('Insufficient stock');

    $.post('cart_ajax.php',{action:'add',product_id:pid,qty},loadCart);
    $('#qty').val(1);
});

$('#submitSaleBtn').click(function(){
    let customer=$('#customerName').val().trim();
    let paid=parseFloat($('#amountPaid').val());
    let total=parseFloat($('#cartTotal').text());

    if(!customer) return alert('Customer name required');
    if(paid < total) return alert('Insufficient payment');

    $.post('cart_ajax.php',{
        action:'submit',
        customer_name:customer,
        amount_paid:paid
    },res=>{
        if(res.success){
            location.href='receipt.php?sale_id='+res.sale_id;
        }else alert(res.message);
    },'json');
});
});
</script>
</body>
</html>
