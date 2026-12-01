<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| API clients (AG_NETWORK_OPERATOR)
| GET /api/gateway/clients.php                    list (keys masked, no secrets)
| PUT /api/gateway/clients.php  {"client_id", "is_active": false}   disable / enable a client
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'PUT');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$model = new ApiClient((new Database())->connect());

if ($method === 'GET') {
    Response::success("Clients", $model->listPublic());
}

$data = Request::json();
$id = Request::id($data, 'client_id');

if (!$model->exists($id)) {
    Response::error('API client not found', 404);
}

$active = filter_var($data['is_active'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

if ($active === null) {
    Response::error('is_active must be true or false', 400);
}

$model->update($id, ['is_active' => $active ? 1 : 0]);

AuditHelper::log($user['user_id'], 'UPDATE', 'API_CLIENT', $id, $active ? 'Enabled client' : 'Disabled client');

Response::success('Client Updated');
