<?php
# Author: Simon Gawar
# Date: 2026-11-03

/*
| POST /api/ingest/gateway.php   — Network gateway (batch of readings from several devices)
| Header: X-API-KEY: <key from /api/gateway/registerClient.php>
|
| Body (single reading):
|   {"asset_id": 1, "metric_code": "RSRP", "value": -97.5, "device_timestamp": "2026-11-27 10:00:00"}
| Body (several readings):
|   {"identifier": "PEP001", "metrics": [{"metric_code": "RSRP", "value": -97.5}, {"metric_code": "SINR", "value": 4.2}]}
|
| See helpers/TelemetryIngest.php for every accepted field.
| New readings are checked against the alert rules straight away.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

RateLimitMiddleware::check(600, 'ingest');

$client = ApiKeyMiddleware::verify();

$result = TelemetryIngest::handle($client, 'GATEWAY');

Response::success(
    'Telemetry Received Successfully',
    $result,
    201
);
