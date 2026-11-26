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
    rsrp,
    sinr
FROM rf_measurements
ORDER BY recorded_at DESC
";

$stmt = $conn->query($sql);

Response::success(
    'Coverage Heatmap Data',
    $stmt->fetchAll(PDO::FETCH_ASSOC)
);
