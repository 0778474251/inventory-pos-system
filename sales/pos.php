<?php
ini_set('display_errors',1);
error_reporting(E_ALL);

require __DIR__ . "/../config/db.php";
if(session_status()===PHP_SESSION_NONE) session_start();

/* ================= AUTH ================= */
if(!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','sales'])){
    header("Location: ../auth/login.php");
    exit;
}

/* ================= SESSION ================= */
$_SESSION['cart'] ??= [];
$_SESSION['customer_name'] ??= '';

/* ================= SETTINGS ================= */
try {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
    $stmt->execute();
    $usd_to_ld = (float)($stmt->fetchColumn() ?: 185);
} catch(PDOException $e){
    $usd_to_ld = 185;
}

/* ================= LOCK CART RATE ================= */
if(!isset($_SESSION['cart_usd_to_ld'])){
    $_SESSION['cart_usd_to_ld'] = $usd_to_ld;
}

/* ================= AJAX HANDLER ================= */
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])){
    header('Content-Type: application/json');
    try {
        $action = $_POST['action'];

        /* ---------- LOAD PRODUCTS ---------- */
        if($action==='products'){
            $page   = max(1,(int)($_POST['page'] ?? 1));
            $search = trim($_POST['search'] ?? '');
            $offset = ($page-1)*6;

            $countStmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE name LIKE ?");
            $countStmt->execute(["%$search%"]);
            $totalRows = (int)$countStmt->fetchColumn();
            $totalPages = max(1, ceil($totalRows / 6));

            $stmt = $conn->prepare("
                SELECT p.id, p.name, p.description, p.price, p.currency, p.quantity, c.name AS category_name
                FROM products p
                LEFT JOIN product_categories c ON p.category_id=c.id
                WHERE p.name LIKE ?
                ORDER BY p.name
                LIMIT ? OFFSET ?
            ");
            $stmt->bindValue(1, "%$search%");
            $stmt->bindValue(2, 6, PDO::PARAM_INT);
            $stmt->bindValue(3, $offset, PDO::PARAM_INT);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach($products as &$p){
                if($p['currency']!=='USD') {
                    $p['price'] = round($p['price']/$usd_to_ld,2);
                    $p['currency']='USD';
                }
            }

            echo json_encode(['products'=>$products,'totalPages'=>$totalPages,'current'=>$page]);
            exit;
        }

        /* ---------- SET CUSTOMER ---------- */
        if($action==='customer'){
            $name = trim($_POST['name'] ?? '');
            if($name==='') echo json_encode(['err'=>'Customer name required']);
            else { 
                $_SESSION['customer_name']=$name; 
                echo json_encode(['ok'=>'Customer set','msg'=>"Customer '{$name}' selected"]); 
            }
            exit;
        }

        /* ---------- ADD TO CART ---------- */
        if($action==='add'){
            if(!$_SESSION['customer_name']){ echo json_encode(['err'=>'Set customer first']); exit; }
            $id=(int)$_POST['id'];
            $stmt=$conn->prepare("SELECT * FROM products WHERE id=?");
            $stmt->execute([$id]);
            $p=$stmt->fetch(PDO::FETCH_ASSOC);
            if(!$p || $p['quantity']<1){ echo json_encode(['err'=>'Out of stock']); exit; }

            $priceUSD = $p['currency']==='USD' ? $p['price'] : round($p['price']/$usd_to_ld,2);

            $_SESSION['cart'][$id]=[
                'name'=>$p['name'],
                'price'=>$priceUSD,
                'qty'=>($_SESSION['cart'][$id]['qty'] ?? 0)+1
            ];
            echo json_encode(['ok'=>'Item added','msg'=>"{$p['name']} added to cart"]); exit;
        }

        /* ---------- UPDATE CART ---------- */
        if($action==='update'){
            $id=(int)$_POST['id']; $qty=(int)$_POST['qty'];
            if(isset($_SESSION['cart'][$id])){
                if($qty<1) unset($_SESSION['cart'][$id]);
                else $_SESSION['cart'][$id]['qty']=$qty;
                echo json_encode(['ok'=>'Cart updated','msg'=>'Cart updated']);
            } else echo json_encode(['err'=>'Item not in cart']);
            exit;
        }

        /* ---------- GET CART ---------- */
        if($action==='cart'){
            $usd=0; $ld=0; $items=[];
            foreach($_SESSION['cart'] as $id=>$c){
                $lineUSD=$c['price']*$c['qty'];
                $lineLD=$lineUSD*$_SESSION['cart_usd_to_ld'];
                $usd+=$lineUSD; $ld+=$lineLD;
                $items[]=[
                    'id'=>$id,
                    'name'=>$c['name'],
                    'qty'=>$c['qty'],
                    'price'=>$c['price'],
                    'lineUSD'=>$lineUSD,
                    'lineLD'=>$lineLD
                ];
            }
            echo json_encode(['cart'=>$items,'usd_total'=>round($usd,2),'ld_total'=>round($ld,2)]);
            exit;
        }

        /* ---------- CLEAR CART ---------- */
        if($action==='clear'){
            $_SESSION['cart']=[]; 
            $_SESSION['customer_name']='';
            unset($_SESSION['cart_usd_to_ld']);
            echo json_encode(['ok'=>'Cart cleared','msg'=>'Cart cleared']); exit;
        }

        /* ---------- COMPLETE SALE ---------- */
        if($action==='submit'){
            if(!$_SESSION['cart']){ echo json_encode(['err'=>'Cart empty']); exit; }
            $paidUSD=(float)($_POST['paid']??0);
            $usdTotal=0; $ldTotal=0;
            $cartRate = $_SESSION['cart_usd_to_ld'];

            foreach($_SESSION['cart'] as $c){
                $usdTotal+=$c['price']*$c['qty'];
                $ldTotal+=$c['price']*$c['qty']*$cartRate;
            }

            $balanceLD = $ldTotal - ($paidUSD*$cartRate);
            $status = ($balanceLD <= 0) ? 'PAID' : 'PENDING';

            $conn->beginTransaction();
            $stmt=$conn->prepare("
                INSERT INTO sales 
                (user_id,customer_name,total,paid_amount,usd_to_ld_rate,balance,delivered,discount,status,total_usd,total_ld,created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())
            ");
            $stmt->execute([
                $_SESSION['user']['id'],
                $_SESSION['customer_name'],
                $ldTotal,
                $paidUSD*$cartRate,
                $cartRate,
                $balanceLD,
                0,0,
                $status,
                $usdTotal,
                $ldTotal
            ]);
            $sale_id=$conn->lastInsertId();

            foreach($_SESSION['cart'] as $id=>$c){
                $conn->prepare("INSERT INTO sale_items (sale_id,product_id,qty,price,profit,currency) VALUES (?,?,?,?,?,?)")
                     ->execute([$sale_id,$id,$c['qty'],$c['price'],0,'USD']);
                $conn->prepare("UPDATE products SET quantity=quantity-? WHERE id=? AND quantity>=?")
                     ->execute([$c['qty'],$id,$c['qty']]);
            }
            $conn->commit();

            $_SESSION['cart']=[]; 
            $_SESSION['customer_name']='';
            unset($_SESSION['cart_usd_to_ld']);
            echo json_encode(['ok'=>'Sale completed','sale_id'=>$sale_id,'msg'=>'Sale completed successfully']);
            exit;
        }

    } catch(Exception $e){
        if($conn->inTransaction()) $conn->rollBack();
        echo json_encode(['err'=>$e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>POS System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<style>
body{background:#f4f6f9;margin:0;padding:0;font-family:Arial,sans-serif;}
.sidebar{width:220px;position:fixed;top:0;left:0;bottom:0;background:#111827;padding-top:20px;overflow-y:auto;}
.sidebar a{display:block;color:#fff;padding:12px 20px;text-decoration:none;margin:5px 10px;border-radius:6px;}
.sidebar a:hover,.sidebar a.active{background:#2563eb;color:#fff;}
.main{margin-left:240px;padding:20px;}
.product{background:#fff;padding:10px;border-radius:10px;box-shadow:0 4px 10px rgba(0,0,0,.1);transition:0.2s;font-size:0.9rem;}
.product:hover{transform:scale(1.02);box-shadow:0 6px 14px rgba(0,0,0,.15);}
.product.out-of-stock{background:#ffe6e6;opacity:0.7;}
.product.low-stock{background:#fff3e6;opacity:0.9;}
.cart-box{background:#fff;padding:15px;border-radius:12px;box-shadow:0 6px 14px rgba(0,0,0,.12);font-size:0.9rem;display:flex;flex-direction:column;}
.cart-items-wrapper{flex-grow:1;overflow-y:auto;margin-bottom:10px;}
.cart-item{display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid #eee;}
.cart-item:last-child{border-bottom:none;}
.cart-item input{width:40px;text-align:center;margin:0 5px;}
.flash-msg{position:fixed;top:20px;right:20px;z-index:9999;padding:12px 20px;border-radius:6px;color:#fff;display:none;font-weight:bold;}
.flash-success{background:#28a745;}
.flash-error{background:#dc3545;}
.pagination{margin-top:10px;display:flex;gap:5px;}
.pagination button{flex:1;}
</style>
</head>
<body>
<div class="flash-msg" id="flash-msg"></div>

<div class="sidebar">
<h4 class="text-white px-3">POS System</h4>
<a href="dashboard.php" class="active">Dashboard</a>
<a href="products.php">Products</a>
<a href="../auth/logout.php">Logout</a>
</div>

<div class="main">
<div class="row g-4">
<div class="col-lg-8">
<h4>Products</h4>
<input id="search" class="form-control mb-3" placeholder="Search product">
<div id="products" class="row g-2"></div>
<div id="pagination" class="pagination"></div>
</div>

<div class="col-lg-4">
<div class="cart-box">
<h4>Cart</h4>
<input id="customer" class="form-control mb-2" placeholder="Customer name">
<button class="btn btn-primary w-100 mb-2" id="setCustomer">Set Customer</button>

<div class="cart-items-wrapper"><div id="cart"></div></div>

<hr>
<label>Paid Amount (USD)</label>
<input id="paid" class="form-control mb-2" type="number" min="0">
<p><b>Paid LD:</b> <span id="paid_ld">0</span></p>
<p><b>USD Total:</b> <span id="usd_total">0</span></p>
<p><b>LD Total:</b> <span id="ld_total">0</span></p>
<p><b>Balance USD:</b> <span id="balance_usd">0</span></p>
<p><b>Balance LD:</b> <span id="balance_ld">0</span></p>
<button class="btn btn-success w-100 mt-2" id="complete">Complete Sale</button>
<button class="btn btn-outline-danger w-100 mt-2" id="clear">Clear Cart</button>
</div>
</div>
</div>
</div>

<script>
const usd_to_ld = <?= $usd_to_ld ?>;

function flashMessage(msg,type='success'){
    const flash=$('#flash-msg');
    flash.removeClass('flash-success flash-error');
    flash.addClass(type==='success'?'flash-success':'flash-error');
    flash.text(msg).fadeIn();
    setTimeout(()=>flash.fadeOut(),3000);
}

let currentPage=1,totalPages=1,cartUSD=0;

function loadProducts(page=1){
 $.post('',{action:'products',search:$('#search').val(),page:page},r=>{
     currentPage=r.current; totalPages=r.totalPages; let h='';
     r.products.forEach(p=>{
         let priceLD=(p.currency==='USD'?p.price*usd_to_ld:p.price).toFixed(2);
         let outClass='',disabled='';
         if(p.quantity<1){ outClass='out-of-stock'; disabled='disabled'; } else if(p.quantity<5) outClass='low-stock';
         h+=`<div class="col-md-4"><div class="product ${outClass}"><b>${p.name}</b><br>
         <small>${p.category_name||''}</small><br>${p.description?'<small>'+p.description+'</small><br>':''}
         <b>Price:</b> ${p.currency} ${p.price} | LD ${priceLD}<br><b>Stock:</b> ${p.quantity}<br>
         <button class="btn btn-sm btn-primary mt-1 add" data-id="${p.id}" ${disabled}>Add to Cart</button>
         </div></div>`;
     });
     $('#products').html(h||'<p>No products found</p>');
     $('#pagination').html(`<button class="btn btn-sm btn-outline-primary" ${currentPage===1?'disabled':''} id="prevPage">Prev</button>
                             <button class="btn btn-sm btn-outline-primary" ${currentPage===totalPages?'disabled':''} id="nextPage">Next</button>`);
 });
}

function loadCart(){
 $.post('',{action:'cart'},r=>{
     cartUSD=r.usd_total;
     let h='';
     if(r.cart.length>0){
         r.cart.forEach(i=>{
             h+=`<div class="cart-item" data-id="${i.id}"><span>${i.name}</span>
             <div><button class="btn btn-sm btn-outline-secondary qty-decrease">-</button>
             <input type="number" value="${i.qty}" min="1">
             <button class="btn btn-sm btn-outline-secondary qty-increase">+</button>
             <button class="btn btn-sm btn-danger remove-item">x</button></div>
             <span>USD $${i.lineUSD.toFixed(2)} | LD ${i.lineLD.toFixed(2)}</span></div>`;
         });
     } else h='<p style="text-align:center;color:#777;">Cart is empty</p>';
     $('#cart').html(h);
     $('#usd_total').text(r.usd_total);
     $('#ld_total').text(r.ld_total);
     updateBalance();
});

}

function updateBalance(){
    let paidUSD=parseFloat($('#paid').val())||0;
    $('#paid_ld').text((paidUSD*usd_to_ld).toFixed(2));
    $('#balance_usd').text(Math.max(cartUSD-paidUSD,0).toFixed(2));
    $('#balance_ld').text(Math.max((cartUSD-paidUSD)*usd_to_ld,0).toFixed(2));
}

// Event handlers
$(document).on('click','.add',function(){ $.post('',{action:'add',id:$(this).data('id')},r=>{ r.err?flashMessage(r.err,'error'):flashMessage(r.msg,'success'); loadCart(); },'json'); });
$(document).on('click','.qty-increase',function(){ let parent=$(this).closest('.cart-item'); updateCart(parent.data('id'),parseInt(parent.find('input').val())+1); });
$(document).on('click','.qty-decrease',function(){ let parent=$(this).closest('.cart-item'); let qty=parseInt(parent.find('input').val())-1; if(qty<1) qty=1; updateCart(parent.data('id'),qty); });
$(document).on('click','.remove-item',function(){ let parent=$(this).closest('.cart-item'); updateCart(parent.data('id'),0); });
function updateCart(id,qty){ $.post('',{action:'update',id:id,qty:qty},r=>{ r.err?flashMessage(r.err,'error'):flashMessage(r.msg,'success'); loadCart(); },'json'); }

$('#setCustomer').click(()=>$.post('',{action:'customer',name:$('#customer').val()},r=>{ r.err?flashMessage(r.err,'error'):flashMessage(r.msg,'success'); loadCart(); },'json'));
$('#paid').on('input',updateBalance);

$('#complete').click(()=>{ let paid=$('#paid').val()||0; $.post('',{action:'submit',paid:paid},r=>{ r.err?flashMessage(r.err,'error'):(flashMessage(r.msg,'success'),loadCart(),$('#paid').val(''),updateBalance(),window.open('receipt.php?id='+r.sale_id,'_blank','width=800,height=600')); },'json'); });
$('#clear').click(()=>$.post('',{action:'clear'},r=>{ flashMessage(r.msg,'success'); loadCart(); },'json'));
$('#search').on('keyup',()=>loadProducts());
$(document).on('click','#prevPage',()=>{ if(currentPage>1) loadProducts(currentPage-1); });
$(document).on('click','#nextPage',()=>{ if(currentPage<totalPages) loadProducts(currentPage+1); });

loadProducts();
loadCart();
</script>
</body>
</html>
