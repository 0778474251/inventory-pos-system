<?php
require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Check DB connection
try {
    $stmt = $conn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!$tables) {
        echo "No tables found in the database.<br>";
    } else {
        echo "<h3>Tables in the database '<strong>{$dbname}</strong>':</h3><ul>";
        foreach ($tables as $t) {
            echo "<li>" . htmlspecialchars($t) . "</li>";
        }
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "Error fetching tables: " . $e->getMessage();
}
