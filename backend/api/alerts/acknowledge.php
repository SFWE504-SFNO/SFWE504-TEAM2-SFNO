<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| PUT /api/alerts/acknowledge.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"alert_id": 5, "notes"?: "Checking the antenna"}
| ACTIVE -> ACKNOWLEDGED. Records who acknowledged it and when.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('PUT', 'POST');

[$user, $data, $model, $alert] = AlertAction::load([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

if ($alert['status'] !== 'ACTIVE') {
    Response::error("Only ACTIVE alerts can be acknowledged (this one is {$alert['status']})", 409);
}

$id = (int) $alert['alert_id'];

$model->update($id, [
    'status' => 'ACKNOWLEDGED',
    'acknowledged_at' => date('Y-m-d H:i:s'),
    'acknowledged_by' => $user['user_id']
]);

$model->noteLatestHistory($id, $user['user_id'], AlertAction::note($data) ?? 'Acknowledged');

AuditHelper::log($user['user_id'], 'ACKNOWLEDGE', 'ALERT', $id, 'Acknowledged alert');

Response::success(
    "Alert Acknowledged",
    $model->findDetailed($id)
);
