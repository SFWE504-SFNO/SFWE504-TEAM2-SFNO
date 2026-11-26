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
    import_id,
    COUNT(*) AS measurements,
    AVG(rsrp) AS avg_rsrp,
    AVG(sinr) AS avg_sinr
FROM rf_measurements
GROUP BY import_id
ORDER BY import_id DESC
";

$stmt = $conn->query($sql);

Response::success(
    'Survey Comparison',
    $stmt->fetchAll(PDO::FETCH_ASSOC)
);
