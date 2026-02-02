<?php
declare(strict_types=1);

function getSalesSummary(PDO $conn): array {
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');

    $periods = [
        'today' => [$today, $today],
        'month' => [$monthStart, date('Y-m-d')],
        'all'   => [null, null],
    ];

    $summary = [];
    foreach ($periods as $key => $dates) {
        if ($key === 'all') {
            $stmt = $conn->query("SELECT SUM(total_usd) AS total_usd, SUM(paid_usd) AS paid_usd FROM sales");
        } else {
            $stmt = $conn->prepare("SELECT SUM(total_usd) AS total_usd, SUM(paid_usd) AS paid_usd 
                                    FROM sales WHERE DATE(created_at) BETWEEN ? AND ?");
            $stmt->execute([$dates[0], $dates[1]]);
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (float)($row['total_usd'] ?? 0);
        $paid  = (float)($row['paid_usd'] ?? 0);
        $summary[$key] = [
            'total_usd'   => $total,
            'paid_usd'    => $paid,
            'balance_usd' => $total - $paid,
        ];
    }
    return $summary;
}
