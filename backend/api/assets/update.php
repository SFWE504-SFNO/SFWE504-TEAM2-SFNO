<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| PUT /api/assets/update.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"asset_id": 1, "status": "OFFLINE", ...any asset field}
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('PUT', 'PATCH');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

$conn = (new Database())->connect();

$body = Request::json();
$id = Request::id($body, 'asset_id');

$model = new Asset($conn);

if (!$model->exists($id)) {
    Response::error('Asset not found', 404);
}

$data = AssetInput::clean($body, $conn, false, $id);

if (!$data) {
    Response::error('Nothing to update', 400);
}

$model->update($id, $data);

AuditHelper::log($user['user_id'], 'UPDATE', 'ASSET', $id, 'Updated ' . implode(', ', array_keys($data)));

Response::success(
    "Asset Updated",
    $model->findWithCategory($id)
);
