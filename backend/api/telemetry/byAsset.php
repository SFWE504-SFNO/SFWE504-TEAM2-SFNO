<?php

/*
| GET /api/telemetry/byAsset.php?asset_id=1   (any signed-in user)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$conn = (new Database())->connect();
$assetId = Request::id($_GET, 'asset_id');

if (!(new Asset($conn))->exists($assetId)) {
    Response::error('Asset not found', 404);
}

Response::success(
    "Telemetry",
    (new TelemetryRecord($conn))->getByAsset($assetId, Request::limit(100))
);
