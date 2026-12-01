<?php

/*
| Shared telemetry ingestion used by api/ingest/{peplink,mikrotik,gateway,telemetry}.php
|
| Accepted request bodies (all need the X-API-KEY header):
|
|   Single reading
|     {"asset_id": 1, "metric_code": "RSRP", "value": -97.5, "device_timestamp": "2026-11-27 10:00:00"}
|
|   Several readings from one device
|     {"identifier": "PEP001", "device_timestamp": "...", "metrics": [
|         {"metric_code": "RSRP", "value": -97.5}, {"metric_code": "SINR", "value": 4.2}]}
|
|   Readings from several devices (gateway batch)
|     {"metrics": [{"asset_id": 1, "metric_id": 1, "value": -70}, {"identifier": "GW001", ...}]}
|
| Per reading: asset_id or identifier; metric_id or metric_code; value
| (metric_value is accepted as an older alias); optional device_timestamp
| (or recorded_at / timestamp), source_system, quality_flag.
*/
class TelemetryIngest
{
    public const MAX_READINGS = 1000;

    /**
     * Validates every reading first; stores nothing if any reading is
     * invalid (400 with a per-reading error list). Then stores them all,
     * runs the alert rules on the new values, and returns a summary.
     */
    public static function handle(array $client, string $source): array
    {
        $body = Request::json();

        $readings = self::expand($body);

        if (!$readings) {
            Response::error('No telemetry readings in the request', 400);
        }

        if (count($readings) > self::MAX_READINGS) {
            Response::error('Too many readings in one request (max ' . self::MAX_READINGS . ')', 413);
        }

        $conn = (new Database())->connect();
        $assets = new Asset($conn);
        $metrics = new TelemetryMetric($conn);

        $rows = [];
        $errors = [];

        foreach ($readings as $i => $r) {
            $row = self::validate($r, $assets, $metrics, $source, $client, $error);

            if ($row === null) {
                $errors[] = ['index' => $i, 'error' => $error];
                continue;
            }

            $rows[] = $row;
        }

        if ($errors) {
            Response::error('Telemetry validation failed; nothing was stored', 400, $errors);
        }

        $model = new TelemetryRecord($conn);
        $ids = [];

        $conn->beginTransaction();

        try {
            foreach ($rows as $row) {
                $ids[] = $model->create($row);
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollBack();
            throw $e;
        }

        $alertIds = AlertEngine::evaluateRecords($conn, $ids);

        return [
            'stored' => count($ids),
            'record_ids' => $ids,
            'alerts_created' => $alertIds
        ];
    }

    /** Turns the three accepted body shapes into a flat list of readings */
    private static function expand(array $body): array
    {
        if (!isset($body['metrics'])) {
            return [$body];
        }

        if (!is_array($body['metrics']) || !array_is_list($body['metrics'])) {
            Response::error('metrics must be an array of readings', 400);
        }

        $shared = $body;
        unset($shared['metrics']);

        $readings = [];

        foreach ($body['metrics'] as $reading) {
            if (!is_array($reading)) {
                Response::error('Each item in metrics must be an object', 400);
            }

            $readings[] = $reading + $shared;
        }

        return $readings;
    }

    private static function validate(
        array $r,
        Asset $assets,
        TelemetryMetric $metrics,
        string $source,
        array $client,
        ?string &$error
    ): ?array {

        /* Asset */
        $asset = null;

        if (isset($r['asset_id'])) {
            $id = filter_var($r['asset_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $asset = $id ? $assets->getById($id) : null;
        } elseif (isset($r['identifier']) && is_string($r['identifier'])) {
            $asset = $assets->findByIdentifier($r['identifier']);
        } else {
            $error = 'asset_id or identifier is required';
            return null;
        }

        if (!$asset) {
            $error = 'Unknown asset';
            return null;
        }

        /* Metric */
        $metric = null;

        if (isset($r['metric_id'])) {
            $id = filter_var($r['metric_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $metric = $id ? $metrics->getById($id) : null;
        } elseif (isset($r['metric_code']) && is_string($r['metric_code'])) {
            $metric = $metrics->findByCode($r['metric_code']);
        } else {
            $error = 'metric_id or metric_code is required';
            return null;
        }

        if (!$metric) {
            $error = 'Unknown metric';
            return null;
        }

        /* Value */
        $value = $r['value'] ?? $r['metric_value'] ?? null;

        if (!Validator::numeric($value) || !is_finite((float) $value)) {
            $error = 'value must be a number';
            return null;
        }

        $value = (float) $value;

        if (!self::inRange($metric['code'], $value)) {
            $error = "value {$value} is out of range for {$metric['code']}";
            return null;
        }

        /* Timestamp (device time; defaults to now) */
        $ts = $r['device_timestamp'] ?? $r['recorded_at'] ?? $r['timestamp'] ?? null;
        $recordedAt = $ts === null ? date('Y-m-d H:i:s') : Validator::datetime($ts);

        if ($recordedAt === null) {
            $error = 'device_timestamp is not a valid date-time';
            return null;
        }

        if (strtotime($recordedAt) > time() + 300) {
            $error = 'device_timestamp is in the future';
            return null;
        }

        return [
            'asset_id' => (int) $asset['asset_id'],
            'metric_id' => (int) $metric['metric_id'],
            'value' => $value,
            'recorded_at' => $recordedAt,
            'raw_payload' => [
                'source_system' => $r['source_system'] ?? $source,
                'quality_flag' => $r['quality_flag'] ?? 'GOOD',
                'api_client_id' => (int) $client['client_id'],
                'payload' => $r
            ]
        ];
    }

    /** Physical limits per metric; readings outside them are rejected */
    private static function inRange(string $code, float $value): bool
    {
        return match ($code) {
            'RSRP' => $value >= -140 && $value <= -44,
            'SINR' => $value >= -20 && $value <= 40,
            'BATTERY' => $value >= 0 && $value <= 100,
            'THROUGHPUT', 'LATENCY' => $value >= 0,
            default => true
        };
    }
}
