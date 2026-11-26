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
    COUNT(*) AS total_assets,
    SUM(
        CASE
            WHEN status = 'ONLINE'
            THEN 1
            ELSE 0
        END
    ) AS online_assets,
    SUM(
        CASE
            WHEN status = 'OFFLINE'
            THEN 1
            ELSE 0
        END
    ) AS offline_assets
FROM assets
";

$stmt = $conn->query($sql);

Response::success(
    'Network Health',
    $stmt->fetch(PDO::FETCH_ASSOC)
);
