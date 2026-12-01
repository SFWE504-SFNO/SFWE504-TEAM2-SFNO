<?php

/*
| GET /api/network/heatmap.php   (any signed-in user)
| RF measurements with a location. Optional: ?import_id=3
*/

require_once dirname(__DIR__, 2)
. '/autoload.php';

Request::allow('GET');

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

$conn =
    (new Database())
    ->connect();

$model =
    new NetworkAnalytics($conn);

$importId =
    Request::id(
        $_GET,
        'import_id',
        false
    );

Response::success(
    'Coverage Heatmap Data',
    $model->getHeatmapData(
        $importId
    )
);
