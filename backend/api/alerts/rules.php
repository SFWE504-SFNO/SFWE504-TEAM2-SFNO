<?php

/*
| Alert rules (thresholds used by the alert engine)
|
| GET    /api/alerts/rules.php                     list (any signed-in user)
| POST   /api/alerts/rules.php   {"name", "metric_id", "operator", "threshold", "severity"?, "is_active"?}   (AG_NETWORK_OPERATOR)
| PUT    /api/alerts/rules.php   {"rule_id", ...fields to change}   (AG_NETWORK_OPERATOR)
| DELETE /api/alerts/rules.php   {"rule_id"}   (AG_NETWORK_OPERATOR)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'POST', 'PUT', 'DELETE');

$user = $method === 'GET'
    ? AuthMiddleware::verify()
    : AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$conn = (new Database())->connect();
$model = new AlertRule($conn);

$check = function (array $data) use ($conn): array {

    $clean = (new AlertRule($conn))->only($data);

    if (isset($clean['metric_id'])) {
        $clean['metric_id'] = Request::id($clean, 'metric_id');

        if (!(new TelemetryMetric($conn))->exists($clean['metric_id'])) {
            Response::error('metric_id does not exist', 400);
        }
    }

    if (isset($clean['operator']) && !in_array($clean['operator'], RULE_OPERATORS, true)) {
        Response::error('operator must be one of: ' . implode(' ', RULE_OPERATORS), 400);
    }

    if (isset($clean['threshold']) && !Validator::numeric($clean['threshold'])) {
        Response::error('threshold must be a number', 400);
    }

    if (isset($clean['severity'])) {
        $clean['severity'] = strtoupper((string) $clean['severity']);

        if (!in_array($clean['severity'], ALERT_SEVERITIES, true)) {
            Response::error('severity must be one of: ' . implode(', ', ALERT_SEVERITIES), 400);
        }
    }

    if (array_key_exists('is_active', $clean)) {
        $clean['is_active'] = filter_var($clean['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    }

    return $clean;
};

switch ($method) {

    case 'GET':
        Response::success('Alert Rules', $model->listDetailed());

    case 'POST':
        $data = Request::json();
        Request::requireFields($data, ['name', 'metric_id', 'operator', 'threshold']);

        $id = $model->create($check($data));

        AuditHelper::log($user['user_id'], 'CREATE', 'ALERT_RULE', $id, 'Created rule ' . $data['name']);
        Response::success('Alert Rule Created', $model->getById($id), 201);

    case 'PUT':
        $data = Request::json();
        $id = Request::id($data, 'rule_id');

        if (!$model->exists($id)) {
            Response::error('Alert rule not found', 404);
        }

        $clean = $check($data);

        if (!$clean) {
            Response::error('Nothing to update', 400);
        }

        $model->update($id, $clean);

        AuditHelper::log($user['user_id'], 'UPDATE', 'ALERT_RULE', $id, 'Updated ' . implode(', ', array_keys($clean)));
        Response::success('Alert Rule Updated', $model->getById($id));

    case 'DELETE':
        $data = Request::json();
        $id = Request::id($data, 'rule_id');

        if (!$model->delete($id)) {
            Response::error('Alert rule not found', 404);
        }

        AuditHelper::log($user['user_id'], 'DELETE', 'ALERT_RULE', $id, 'Deleted rule');
        Response::success('Alert Rule Deleted');
}
