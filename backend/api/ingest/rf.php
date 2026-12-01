<?php
# Author: Simon Gawar
# Date: 2026-10-30

/*
| POST /api/ingest/rf.php   — RF monitoring equipment / RF survey upload
| Header: X-API-KEY: <key>
|
| Body (one measurement):
|   {"frequency_mhz": 3550, "power_dbm": -101.2, "snr_db": 3.1, "noise_floor_dbm": -118,
|    "latitude": 32.656, "longitude": -114.726, "measured_at": "2026-11-27 10:00:00", "asset_id": 1}
| Body (a survey):
|   {"filename": "rf_survey_truck07.csv", "asset_id": 1, "measurements": [ {...}, {...} ]}
|
| "rsrp" and "sinr" are accepted as aliases of power_dbm and snr_db.
| Every upload creates one rf_imports row. Rows that fail validation are
| reported back with their index and reason; the valid rows are stored.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

RateLimitMiddleware::check(600, 'ingest');

$client = ApiKeyMiddleware::verify();

$body = Request::json();

$items = isset($body['measurements']) ? $body['measurements'] : [$body];

if (!is_array($items) || !array_is_list($items) || !$items) {
    Response::error('measurements must be a non-empty array', 400);
}

if (count($items) > 10000) {
    Response::error('Too many measurements in one request (max 10000)', 413);
}

$conn = (new Database())->connect();

$assetId = isset($body['asset_id']) ? Request::id($body, 'asset_id') : null;

if ($assetId && !(new Asset($conn))->exists($assetId)) {
    Response::error('Unknown asset', 400);
}

$valid = [];
$rejected = [];

foreach ($items as $i => $m) {

    if (!is_array($m)) {
        $rejected[] = ['index' => $i, 'error' => 'Measurement must be an object'];
        continue;
    }

    $power = $m['power_dbm'] ?? $m['rsrp'] ?? null;
    $snr = $m['snr_db'] ?? $m['sinr'] ?? null;
    $freq = $m['frequency_mhz'] ?? null;
    $lat = $m['latitude'] ?? null;
    $lon = $m['longitude'] ?? null;
    $at = isset($m['measured_at']) || isset($m['timestamp'])
        ? Validator::datetime($m['measured_at'] ?? $m['timestamp'])
        : date('Y-m-d H:i:s');

    $error = match (true) {
        !Validator::numeric($freq) || $freq <= 0 => 'frequency_mhz must be a positive number',
        !Validator::numeric($power) || $power < -140 || $power > -20 => 'power_dbm must be between -140 and -20',
        $snr !== null && (!Validator::numeric($snr) || $snr < -20 || $snr > 40) => 'snr_db must be between -20 and 40',
        isset($m['noise_floor_dbm']) && !Validator::numeric($m['noise_floor_dbm']) => 'noise_floor_dbm must be a number',
        ($lat === null) !== ($lon === null) => 'latitude and longitude must be sent together',
        $lat !== null && (!Validator::numeric($lat) || abs($lat) > 90) => 'latitude must be between -90 and 90',
        $lon !== null && (!Validator::numeric($lon) || abs($lon) > 180) => 'longitude must be between -180 and 180',
        $at === null => 'measured_at is not a valid date-time',
        default => null
    };

    if ($error) {
        $rejected[] = ['index' => $i, 'error' => $error];
        continue;
    }

    $valid[] = [
        'asset_id' => $assetId,
        'frequency_mhz' => (float) $freq,
        'power_dbm' => (float) $power,
        'noise_floor_dbm' => isset($m['noise_floor_dbm']) ? (float) $m['noise_floor_dbm'] : null,
        'snr_db' => $snr === null ? null : (float) $snr,
        'latitude' => $lat === null ? null : (float) $lat,
        'longitude' => $lon === null ? null : (float) $lon,
        'measured_at' => $at
    ];
}

if (!$valid) {
    Response::error('No valid RF measurements; nothing was stored', 400, $rejected);
}

$conn->beginTransaction();

try {

    $importId = (new RFImport($conn))->create([
        'asset_id' => $assetId,
        'source_type' => $client['source_type'] === 'EXTERNAL' ? 'RF_EQUIPMENT' : $client['source_type'],
        'filename' => substr((string) ($body['filename'] ?? 'api-upload-' . date('Ymd-His')), 0, 255),
        'record_count' => count($valid),
        'status' => $rejected ? 'COMPLETED_WITH_ERRORS' : 'COMPLETED'
    ]);

    $model = new RFMeasurement($conn);

    foreach ($valid as $row) {
        $model->create($row + ['import_id' => $importId]);
    }

    $conn->commit();

} catch (Throwable $e) {

    $conn->rollBack();
    throw $e;
}

Response::success(
    'RF measurements stored successfully',
    [
        'import_id' => $importId,
        'stored' => count($valid),
        'rejected' => $rejected
    ],
    201
);
