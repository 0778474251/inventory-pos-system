<?php
require __DIR__ . "/../config/db.php";
header('Content-Type: application/json');

/*
 We return:
 - labels (Mon–Sun)
 - thisWeekPaid (USD)
 - lastWeekPaid (USD)
*/

$labels = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
$thisWeek = array_fill(0,7,0);
$lastWeek = array_fill(0,7,0);

// THIS WEEK
$stmt = $conn->query("
    SELECT WEEKDAY(created_at) AS day, SUM(paid_usd) AS total
    FROM sales
    WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)
    GROUP BY day
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $thisWeek[$row['day']] = (float)$row['total'];
}

// LAST WEEK
$stmt = $conn->query("
    SELECT WEEKDAY(created_at) AS day, SUM(paid_usd) AS total
    FROM sales
    WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)-1
    GROUP BY day
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $lastWeek[$row['day']] = (float)$row['total'];
}

echo json_encode([
    'labels' => $labels,
    'thisWeekPaid' => $thisWeek,
    'lastWeekPaid' => $lastWeek
]);
