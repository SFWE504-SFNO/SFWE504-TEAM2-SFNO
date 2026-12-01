<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| PUT /api/alerts/close.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"alert_id": 5, "notes"?: "Replaced the antenna"}
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('PUT', 'POST');

[$user, $data, $model, $alert] = AlertAction::load([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

if ($alert['status'] === 'CLOSED') {
    Response::error('Alert is already closed', 409);
}

$id = (int) $alert['alert_id'];

$model->update($id, [
    'status' => 'CLOSED',
    'closed_at' => date('Y-m-d H:i:s')
]);

$model->noteLatestHistory($id, $user['user_id'], AlertAction::note($data) ?? 'Closed');

AuditHelper::log($user['user_id'], 'CLOSE', 'ALERT', $id, 'Closed alert');

Response::success(
    "Alert Closed",
    $model->findDetailed($id)
);
