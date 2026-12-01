<?php

/*
| GET /api/telemetry/byMetric.php?metric_id=1   (any signed-in user)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$conn = (new Database())->connect();
$metricId = Request::id($_GET, 'metric_id');

if (!(new TelemetryMetric($conn))->exists($metricId)) {
    Response::error('Metric not found', 404);
}

Response::success(
    "Telemetry",
    (new TelemetryRecord($conn))->getByMetric($metricId, Request::limit(100))
);
