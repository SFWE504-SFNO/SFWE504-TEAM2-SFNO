<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| PUT /api/alerts/escalate.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"alert_id": 5, "severity"?: "CRITICAL", "notes"?: "..."}
| Raises severity one step (INFO -> WARNING -> CRITICAL) or to the given
| higher severity. Escalating re-opens an acknowledged alert.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('PUT', 'POST');

[$user, $data, $model, $alert] = AlertAction::load([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

if ($alert['status'] === 'CLOSED') {
    Response::error('Closed alerts cannot be escalated', 409);
}

$levels = array_flip(ALERT_SEVERITIES); // INFO=0, WARNING=1, CRITICAL=2
$current = $levels[$alert['severity']] ?? 0;

if (isset($data['severity'])) {
    $target = strtoupper((string) $data['severity']);

    if (!isset($levels[$target])) {
        Response::error('severity must be one of: ' . implode(', ', ALERT_SEVERITIES), 400);
    }
} else {
    $target = ALERT_SEVERITIES[min($current + 1, count(ALERT_SEVERITIES) - 1)];
}

if ($levels[$target] <= $current) {
    Response::error("Alert is already {$alert['severity']}; escalation must raise the severity", 409);
}

$id = (int) $alert['alert_id'];

$model->update($id, [
    'severity' => $target,
    'status' => 'ACTIVE'
]);

$model->noteLatestHistory($id, $user['user_id'], AlertAction::note($data) ?? "Escalated to {$target}");

AuditHelper::log($user['user_id'], 'ESCALATE', 'ALERT', $id, "Escalated {$alert['severity']} -> {$target}");

Response::success(
    'Alert Escalated',
    $model->findDetailed($id)
);
