<?php

/*
| GET /api/telemetry/list.php   (any signed-in user)
| Newest readings first. Optional: ?asset_id=1&metric_id=1&source_type=PEPLINK&since=2026-11-27T10:00:00&limit=100
| Poll with "since" for a live stream.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$model = new TelemetryRecord((new Database())->connect());

Response::success(
    "Telemetry",
    $model->search([
        'asset_id' => Request::id($_GET, 'asset_id', false),
        'metric_id' => Request::id($_GET, 'metric_id', false),
        'source_type' => $_GET['source_type'] ?? null,
        'from' => Request::dateParam('since')
    ], Request::limit(100))
);
