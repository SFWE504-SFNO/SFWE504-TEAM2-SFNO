<?php
# Author: Simon Gawar
# Date: 2026-11-19

/*
| PUT /api/alerts/update.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"alert_id": 5, "title"?: "...", "message"?: "...", "severity"?: "CRITICAL"}
| Status changes use acknowledge.php, escalate.php and close.php.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('PUT', 'PATCH');

RateLimitMiddleware::check();

[$user, $data, $model, $alert] = AlertAction::load([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

$changes = array_intersect_key($data, array_flip(['title', 'message', 'severity']));

if (isset($changes['severity'])) {
    $changes['severity'] = strtoupper((string) $changes['severity']);

    if (!in_array($changes['severity'], ALERT_SEVERITIES, true)) {
        Response::error('severity must be one of: ' . implode(', ', ALERT_SEVERITIES), 400);
    }
}

if (!$changes) {
    Response::error('Nothing to update (allowed: title, message, severity)', 400);
}

$id = (int) $alert['alert_id'];

$model->update($id, $changes);

AuditHelper::log($user['user_id'], 'UPDATE', 'ALERT', $id, 'Updated ' . implode(', ', array_keys($changes)));

Response::success(
    'Alert Updated',
    $model->findDetailed($id)
);
