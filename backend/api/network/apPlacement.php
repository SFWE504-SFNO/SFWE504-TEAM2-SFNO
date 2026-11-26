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
    latitude,
    longitude,
    AVG(rsrp) AS avg_rsrp,
    AVG(sinr) AS avg_sinr
FROM rf_measurements
GROUP BY
    latitude,
    longitude
HAVING AVG(rsrp) < -95
ORDER BY avg_rsrp ASC
";

$stmt = $conn->query($sql);

$recommendations =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

Response::success(
    'AP Placement Recommendations',
    $recommendations
);
