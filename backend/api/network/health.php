<?php

/*
| GET /api/network/health.php   (any signed-in user)
| Asset status counts, open alerts, average RSRP/SINR and readings in the last 24 h.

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

Response::success(
    'Network Health',
    $model->getNetworkHealth()
);
