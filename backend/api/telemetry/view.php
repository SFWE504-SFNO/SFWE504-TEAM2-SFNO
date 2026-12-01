<?php

/*
| GET /api/telemetry/view.php?id=1   (any signed-in user)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$record = (new TelemetryRecord((new Database())->connect()))->findDetailed(Request::id($_GET, 'id'));

if (!$record) {
    Response::error('Telemetry record not found', 404);
}

Response::success(
    "Telemetry",
    $record
);
