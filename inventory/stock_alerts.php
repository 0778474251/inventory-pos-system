```php
<?php
require "../config/db.php";
if ($_SESSION['user']['role'] !== 'inventory') exit("Access denied");

$alerts = $conn->query("
    SELECT name, quantity, reorder_level
    FROM products
    WHERE quantity <= reorder_level
")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
<title>Low Stock Alerts</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">

<h3>Low Stock Alerts</h3>

<?php if (!$alerts): ?>
<div class="alert alert-success">All stock levels are healthy</div>
<?php else: ?>
<table class="table table-bordered table-warning">
<thead>
<tr>
<th>Product</th>
<th>Current Stock</th>
<th>Reorder Level</th>
</tr>
</thead>
<tbody>
<?php foreach ($alerts as $a): ?>
<tr>
<td><?= $a['name'] ?></td>
<td><?= $a['quantity'] ?></td>
<td><?= $a['reorder_level'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

</body>
</html>
```
