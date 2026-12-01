<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| POST /api/assets/create.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Body: {"category_id": 1, "name": "Peplink MAX BR1", "identifier": "PEP002",
|        "source_type": "PEPLINK", "ip_address": "10.0.1.9", "location": "Block 2", "status": "ONLINE"}
| Required: category_id, name, identifier
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR, ROLE_FIELD_TECHNICIAN]);

$conn = (new Database())->connect();

$data = AssetInput::clean(Request::json(), $conn, true);

$model = new Asset($conn);

$id = $model->create($data);

AuditHelper::log($user['user_id'], 'CREATE', 'ASSET', $id, 'Created asset ' . $data['identifier']);

Response::success(
    "Asset Created",
    $model->findWithCategory($id),
    201
);
