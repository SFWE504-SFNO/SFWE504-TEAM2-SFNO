<?php

/*
| GET /api/telemetry/history.php   (any signed-in user)
| Optional: ?asset_id=1&metric_id=1&from=2026-11-01&to=2026-11-28&limit=1000
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$model = new TelemetryRecord((new Database())->connect());

Response::success(
    "History",
    $model->search([
        'asset_id' => Request::id($_GET, 'asset_id', false),
        'metric_id' => Request::id($_GET, 'metric_id', false),
        'from' => Request::dateParam('from'),
        'to' => Request::dateParam('to')
    ], Request::limit(1000, 10000))
);
