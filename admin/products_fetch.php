<?php
require "../config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/*
|--------------------------------------------------------------------------
| DataTables column index → database column map
|--------------------------------------------------------------------------
| MUST match the order sent to DataTables
*/
$columns = [
    0 => 'p.id',
    1 => 'p.name',
    2 => 'p.price',
    3 => 'p.purchased_price',
    4 => 'p.quantity',
    5 => 'c.name',
    6 => 'cu.code'
];

$draw   = intval($_POST['draw'] ?? 1);
$start  = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);
$search = trim($_POST['search']['value'] ?? '');

$orderIndex = intval($_POST['order'][0]['column'] ?? 0);
$orderDir   = ($_POST['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
$orderCol   = $columns[$orderIndex] ?? 'p.id';

/*
|--------------------------------------------------------------------------
| Total records
|--------------------------------------------------------------------------
*/
$totalStmt = $conn->query("SELECT COUNT(*) FROM products");
$recordsTotal = (int)$totalStmt->fetchColumn();

/*
|--------------------------------------------------------------------------
| Base query
|--------------------------------------------------------------------------
*/
$sql = "
SELECT 
    p.id,
    p.name,
    p.price,
    p.purchased_price,
    p.quantity,
    c.name AS category,
    cu.code AS currency,
    p.category_id,
    p.currency_id
FROM products p
LEFT JOIN product_categories c ON p.category_id = c.id
LEFT JOIN currencies cu ON p.currency_id = cu.id
WHERE 1
";

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/
$params = [];
if ($search !== '') {
    $sql .= " AND (
        p.name LIKE :search
        OR c.name LIKE :search
        OR cu.code LIKE :search
    )";
    $params[':search'] = "%{$search}%";
}

/*
|--------------------------------------------------------------------------
| Records filtered
|--------------------------------------------------------------------------
*/
$countSql = "SELECT COUNT(*) FROM ($sql) x";
$countStmt = $conn->prepare($countSql);
$countStmt->execute($params);
$recordsFiltered = (int)$countStmt->fetchColumn();

/*
|--------------------------------------------------------------------------
| Order & Limit
|--------------------------------------------------------------------------
*/
$sql .= " ORDER BY {$orderCol} {$orderDir} LIMIT :start, :length";

$stmt = $conn->prepare($sql);

foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}

$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':length', $length, PDO::PARAM_INT);

$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Format DataTables response
|--------------------------------------------------------------------------
*/
$data = [];

foreach ($rows as $r) {
    $data[] = [
        $r['id'], // 0
        htmlspecialchars($r['name']), // 1
        number_format($r['price'], 2), // 2
        number_format($r['purchased_price'], 2), // 3
        (int)$r['quantity'], // 4
        htmlspecialchars($r['category'] ?? '-'), // 5
        htmlspecialchars($r['currency'] ?? 'USD'), // 6
        // 7 ACTIONS COLUMN
        "
        <button class='btn btn-sm btn-primary editBtn'
            data-id='{$r['id']}'
            data-name='{$r['name']}'
            data-price='{$r['price']}'
            data-purchased='{$r['purchased_price']}'
            data-quantity='{$r['quantity']}'
            data-category='{$r['category_id']}'
            data-currency='{$r['currency_id']}'>
            Edit
        </button>
        <button class='btn btn-sm btn-danger deleteBtn'
            data-id='{$r['id']}'>
            Delete
        </button>
        "
    ];
}

/*
|--------------------------------------------------------------------------
| JSON Response
|--------------------------------------------------------------------------
*/
echo json_encode([
    "draw"            => $draw,
    "recordsTotal"    => $recordsTotal,
    "recordsFiltered" => $recordsFiltered,
    "data"            => $data
]);
