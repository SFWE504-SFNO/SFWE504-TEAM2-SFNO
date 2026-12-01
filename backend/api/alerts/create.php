<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| POST /api/alerts/create.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Manual alert, e.g. a problem found in the field.
| Body: {"asset_id": 1, "title": "Antenna damaged", "message": "...", "severity": "WARNING", "rule_id": null}
| Automatic alerts come from the alert engine (ingest + cron/checkAlerts.php).
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

$data = Request::json();

Request::requireFields($data, ['asset_id', 'title']);

$conn = (new Database())->connect();

$assetId = Request::id($data, 'asset_id');

if (!(new Asset($conn))->exists($assetId)) {
    Response::error('Asset not found', 400);
}

$ruleId = isset($data['rule_id']) ? Request::id($data, 'rule_id') : null;

if ($ruleId && !(new AlertRule($conn))->exists($ruleId)) {
    Response::error('Alert rule not found', 400);
}

$severity = strtoupper((string) ($data['severity'] ?? 'WARNING'));

if (!in_array($severity, ALERT_SEVERITIES, true)) {
    Response::error('severity must be one of: ' . implode(', ', ALERT_SEVERITIES), 400);
}

$model = new Alert($conn);

$id = $model->create([
    'asset_id' => $assetId,
    'rule_id' => $ruleId,
    'title' => substr(trim((string) $data['title']), 0, 200),
    'message' => $data['message'] ?? null,
    'severity' => $severity,
    'status' => 'ACTIVE'
]);

AuditHelper::log($user['user_id'], 'CREATE', 'ALERT', $id, "Created {$severity} alert");

Response::success(
    "Alert Created",
    $model->findDetailed($id),
    201
);
