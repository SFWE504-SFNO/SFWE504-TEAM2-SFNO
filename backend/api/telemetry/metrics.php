<?php

/*
| Telemetry metrics management (BR-2.4)
|
| GET    /api/telemetry/metrics.php                  list (any signed-in user)
| POST   /api/telemetry/metrics.php  {"name", "code", "unit", "description"?}   (AG_NETWORK_OPERATOR)
| PUT    /api/telemetry/metrics.php  {"metric_id", "name"?, "unit"?, "description"?}   (AG_NETWORK_OPERATOR)
| DELETE /api/telemetry/metrics.php  {"metric_id"}   (AG_NETWORK_OPERATOR; only when no readings use it)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'POST', 'PUT', 'DELETE');

$user = $method === 'GET'
    ? AuthMiddleware::verify()
    : AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$model = new TelemetryMetric((new Database())->connect());

switch ($method) {

    case 'GET':
        Response::success('Telemetry Metrics', $model->getAll());

    case 'POST':
        $data = Request::json();
        Request::requireFields($data, ['name', 'code', 'unit']);

        $data['code'] = strtoupper(trim((string) $data['code']));

        if (!preg_match('/^[A-Z][A-Z0-9_]{1,49}$/', $data['code'])) {
            Response::error('code must be 2-50 upper-case letters, digits or underscores', 400);
        }

        try {
            $id = $model->create($data);
        } catch (PDOException $e) {
            Response::error('A metric with this name or code already exists', 409);
        }

        AuditHelper::log($user['user_id'], 'CREATE', 'METRIC', $id, 'Created metric ' . $data['code']);
        Response::success('Metric Created', $model->getById($id), 201);

    case 'PUT':
        $data = Request::json();
        $id = Request::id($data, 'metric_id');

        if (!$model->exists($id)) {
            Response::error('Metric not found', 404);
        }

        unset($data['code']); // codes are referenced by devices and rules; create a new metric instead

        if (!$model->update($id, $data)) {
            Response::error('Nothing to update', 400);
        }

        AuditHelper::log($user['user_id'], 'UPDATE', 'METRIC', $id, 'Updated metric');
        Response::success('Metric Updated', $model->getById($id));

    case 'DELETE':
        $data = Request::json();
        $id = Request::id($data, 'metric_id');

        if (!$model->exists($id)) {
            Response::error('Metric not found', 404);
        }

        if ($model->inUse($id)) {
            Response::error('Metric has telemetry readings and cannot be deleted', 409);
        }

        $model->delete($id);
        AuditHelper::log($user['user_id'], 'DELETE', 'METRIC', $id, 'Deleted metric');
        Response::success('Metric Deleted');
}
