<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

$tables = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

echo "<h3>All Tables in DB</h3><ul>";
foreach($tables as $t){
    echo "<li>$t</li>";
}
echo "</ul>";
