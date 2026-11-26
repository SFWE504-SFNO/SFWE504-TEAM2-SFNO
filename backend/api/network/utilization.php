<?php

require_once dirname(__DIR__, 2). '/autoload.php';

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

$conn =
    (new Database())
    ->connect();

$sql = "
SELECT
    a.asset_name,
    AVG(t.metric_value)
        AS average_utilization
FROM telemetry_records t
INNER JOIN assets a
ON a.asset_id = t.asset_id
GROUP BY t.asset_id
ORDER BY average_utilization DESC
";

$stmt = $conn->query($sql);

Response::success(
    'Network Utilization',
    $stmt->fetchAll(PDO::FETCH_ASSOC)
);
