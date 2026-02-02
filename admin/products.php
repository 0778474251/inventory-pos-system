<?php
require "../config/db.php";
if(session_status()===PHP_SESSION_NONE) session_start();

$allowed_roles = ['admin','inventory'];
if(!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'],$allowed_roles)) exit("Access denied");

$name = $_SESSION['user']['name'] ?? 'User';
$categories = $conn->query("SELECT id,name FROM product_categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$currencies = $conn->query("SELECT id,code FROM currencies ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Products</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
body{background:#f3f4f6;font-family:'Inter',sans-serif;margin:0;}
.sidebar{width:220px;height:100vh;position:fixed;background:#1f2937;padding-top:60px;transition:0.3s;z-index:1000;}
.sidebar a{display:flex;align-items:center;padding:12px 20px;color:#fff;text-decoration:none;margin:4px 10px;border-radius:6px;transition:0.2s;}
.sidebar a:hover,.sidebar .active{background:#3b82f6;}
.topbar{height:60px;position:fixed;top:0;left:220px;right:0;background:#fff;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;padding:0 25px;z-index:1001;transition:0.3s;}
.content{margin-left:220px;padding:80px 20px 20px;transition:0.3s;}
.card{border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.08);transition:0.3s;}
.card:hover{box-shadow:0 8px 20px rgba(0,0,0,.12);}
.table thead th{background:#3b82f6;color:#fff;font-size:14px;border:1px solid #d1d5db;}
.table td, .table th{font-size:13px;vertical-align:middle;border:1px solid #d1d5db;}
.table-striped>tbody>tr:nth-of-type(odd){background-color:#f9fafb;}
.btn{border-radius:6px;font-weight:600;transition:0.3s;}
.btn:hover{opacity:0.9;}
.select2-container .select2-selection--single{height:38px;}
.toast-container{position:fixed;top:70px;right:20px;z-index:1100;}
.badge-low{background:#f59e0b;color:#fff;}
.badge-high{background:#ef4444;color:#fff;}
@media(max-width:992px){.sidebar{left:-220px;position:fixed}.sidebar.show{left:0}.topbar{left:0}.content{margin-left:0}}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
<a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
<a class="active"><i class="fas fa-boxes me-2"></i> Products</a>
<a href="stock_alerts.php"><i class="fas fa-exclamation-triangle me-2"></i> Stock Alerts</a>
<a href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Topbar -->
<div class="topbar">
<h5>Manage Products</h5>
<div>Welcome, <strong><?= htmlspecialchars($name) ?></strong></div>
</div>

<div class="content container-fluid">

<!-- Alerts -->
<div id="alertMsg" class="toast-container"></div>

<!-- Add Product Form -->
<div class="card mb-4 p-3">
<h6 class="mb-3">Add New Product</h6>
<form id="addProductForm" class="row g-2">
<div class="col-md-3"><input class="form-control" name="name" placeholder="Product name" required></div>
<div class="col-md-3"><input class="form-control" name="description" placeholder="Product description"></div>
<div class="col-md-2"><input class="form-control" type="number" step="0.01" name="price" placeholder="Selling price" required></div>
<div class="col-md-2"><input class="form-control" type="number" step="0.01" name="purchased_price" placeholder="Purchased price" required></div>
<div class="col-md-1"><input class="form-control" type="number" name="quantity" placeholder="Qty" required></div>
<div class="col-md-1">
<select class="form-select select2" name="category_id" required>
<option value="">Cat</option>
<?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
</select>
</div>
<div class="col-md-12 mt-2">
<select class="form-select select2" name="currency_id" required>
<option value="">Currency</option>
<?php foreach($currencies as $cur): ?><option value="<?= $cur['id'] ?>"><?= htmlspecialchars($cur['code']) ?></option><?php endforeach; ?>
</select>
<button class="btn btn-success mt-2">➕ Add Product</button>
</div>
</form>
</div>

<!-- Products Table -->
<div class="card p-3">
<h6 class="mb-3">Products List</h6>
<table id="productsTable" class="table table-striped table-bordered table-hover w-100">
<thead>
<tr>
<th>ID</th><th>Name</th><th>Description</th><th>Selling</th><th>Purchased</th><th>Qty</th><th>Category</th><th>Currency</th><th>Action</th>
</tr>
</thead>
<tbody></tbody>
</table>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<div class="modal-header"><h5>Edit Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<form id="editProductForm">
<input type="hidden" name="id" id="edit_id">
<input class="form-control mb-2" name="name" id="edit_name" required>
<input class="form-control mb-2" name="description" id="edit_description">
<input class="form-control mb-2" type="number" step="0.01" name="price" id="edit_price" required>
<input class="form-control mb-2" type="number" step="0.01" name="purchased_price" id="edit_purchased" required>
<input class="form-control mb-2" type="number" name="quantity" id="edit_qty" required>
<select class="form-select mb-2 select2" name="category_id" id="edit_category" required>
<option value="">Category</option>
<?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
</select>
<select class="form-select mb-2 select2" name="currency_id" id="edit_currency" required>
<option value="">Currency</option>
<?php foreach($currencies as $cur): ?><option value="<?= $cur['id'] ?>"><?= htmlspecialchars($cur['code']) ?></option><?php endforeach; ?>
</select>
<div class="d-grid"><button class="btn btn-success">Save Changes</button></div>
</form>
</div>
</div></div></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(function(){

    /* ================== SELECT2 INIT ================== */
    $('.select2').select2({ width:'100%' });

    $('#editModal').on('shown.bs.modal', function () {
        $('#edit_category').select2({
            dropdownParent: $('#editModal'),
            width: '100%'
        });
        $('#edit_currency').select2({
            dropdownParent: $('#editModal'),
            width: '100%'
        });
    });

    /* ================== ALERT ================== */
    function showAlert(msg,type='success'){
        const toast = $(`
        <div class="toast align-items-center text-bg-${type} border-0 mb-2" role="alert">
            <div class="d-flex">
                <div class="toast-body">${msg}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>`);
        $('#alertMsg').append(toast);
        const bsToast = new bootstrap.Toast(toast[0]);
        bsToast.show();
        setTimeout(()=>toast.remove(),5000);
    }

    /* ================== DATATABLE ================== */
    let table = $('#productsTable').DataTable({
        ajax:{
            url:'product_actions.php',
            type:'POST',
            data:{action:'fetch'},
            dataSrc:'data'
        },
        columns:[
            {data:'id'},
            {data:'name'},
            {data:'description'},
            {data:'price'},
            {data:'purchased_price'},
            {data:'quantity',render:function(d){
                return d < 5 ? d+' <span class="badge badge-low">Low</span>' : d;
            }},
            {data:'category_name'},
            {data:'currency_code'},
            {data:null,render:function(row){
                return `
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-primary editBtn"
                        data-id="${row.id}"
                        data-name="${row.name}"
                        data-description="${row.description}"
                        data-price="${row.price}"
                        data-purchased="${row.purchased_price}"
                        data-quantity="${row.quantity}"
                        data-category="${row.category_id}"
                        data-currency="${row.currency_id}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger deleteBtn" data-id="${row.id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>`;
            }}
        ]
    });

    function reloadTable(){ table.ajax.reload(null,false); }

    /* ================== ADD ================== */
    $('#addProductForm').submit(function(e){
        e.preventDefault();
        $.post('product_actions.php', $(this).serialize()+'&action=add', function(res){
            if(res.success){
                reloadTable();
                showAlert('Product added successfully');
                $('#addProductForm')[0].reset();
                $('.select2').val(null).trigger('change');
            }else showAlert(res.error,'danger');
        },'json');
    });

    /* ================== DELETE ================== */
    $(document).on('click','.deleteBtn',function(){
        if(!confirm('Delete this product?')) return;
        $.post('product_actions.php',{action:'delete',id:$(this).data('id')},function(res){
            if(res.success){
                reloadTable();
                showAlert('Product deleted');
            }else showAlert(res.error,'danger');
        },'json');
    });

    /* ================== EDIT LOAD ================== */
    $(document).on('click','.editBtn',function(){
        let b=$(this);

        $('#edit_id').val(b.data('id'));
        $('#edit_name').val(b.data('name'));
        $('#edit_description').val(b.data('description'));
        $('#edit_price').val(b.data('price'));
        $('#edit_purchased').val(b.data('purchased'));
        $('#edit_qty').val(b.data('quantity'));

        $('#edit_category').val(b.data('category')).trigger('change');
        $('#edit_currency').val(b.data('currency')).trigger('change');

        $('#editModal').modal('show');
    });

    /* ================== SAVE EDIT ================== */
    $('#editProductForm').submit(function(e){
        e.preventDefault();
        $.post('product_actions.php', $(this).serialize()+'&action=edit', function(res){
            if(res.success){
                reloadTable();
                $('#editModal').modal('hide');
                showAlert('Product updated successfully');
            }else showAlert(res.error,'danger');
        },'json');
    });

});
</script>

</body>
</html>
