<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| DELETE /api/assets/delete.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"asset_id": 3}
| Deleting an asset also deletes its telemetry and alerts (ON DELETE CASCADE).
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('DELETE');

$user = AuthMiddleware::requireRole([
    ROLE_AG_NETWORK_OPERATOR,
    ROLE_FIELD_TECHNICIAN
]);

$data = Request::json();
$id = Request::id($data, 'asset_id');

$model = new Asset((new Database())->connect());

$asset = $model->getById($id);

if (!$asset) {
    Response::error('Asset not found', 404);
}

$model->delete($id);

AuditHelper::log($user['user_id'], 'DELETE', 'ASSET', $id, 'Deleted asset ' . $asset['identifier']);

Response::success(
    'Asset Deleted Successfully'
);
