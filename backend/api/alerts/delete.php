<?php
# Author: Simon Gawar
# Date: 2026-11-19

/*
| DELETE /api/alerts/delete.php   (AG_NETWORK_OPERATOR)
| Body: {"alert_id": 5}
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('DELETE');

RateLimitMiddleware::check();

[$user, $data, $model, $alert] = AlertAction::load([ROLE_AG_NETWORK_OPERATOR]);

$id = (int) $alert['alert_id'];

$model->delete($id);

AuditHelper::log($user['user_id'], 'DELETE', 'ALERT', $id, 'Deleted alert: ' . $alert['title']);

Response::success(
    'Alert Deleted Successfully'
);
