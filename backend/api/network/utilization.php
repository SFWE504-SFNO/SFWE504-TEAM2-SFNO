<?php

/*
| GET /api/network/utilization.php   (any signed-in user)
| Average and peak THROUGHPUT per asset. Optional: ?hours=24 (1-720)
*/

require_once dirname(__DIR__, 2)
. '/autoload.php';

Request::allow('GET');

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

$hours = filter_var(
    $_GET['hours'] ?? 24,
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 720
        ]
    ]
);

if ($hours === false) {

    Response::error(
        'hours must be between 1 and 720',
        400
    );

    exit;
}

$conn =
    (new Database())
    ->connect();

$model =
    new NetworkAnalytics($conn);

Response::success(
    'Network Utilization',
    $model->getUtilization($hours)
);
