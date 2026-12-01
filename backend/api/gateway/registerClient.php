<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| POST /api/gateway/registerClient.php   (AG_NETWORK_OPERATOR)
| Body: {"client_name": "Truck 07 Peplink", "source_type": "PEPLINK"}
| Returns api_key and api_secret ONCE. The key is sent by the device in
| the X-API-KEY header; only a hash of the secret is stored.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$data = Request::json();

Request::requireFields($data, ['client_name']);

$sourceType = strtoupper((string) ($data['source_type'] ?? 'EXTERNAL'));

if (!in_array($sourceType, SOURCE_TYPES, true)) {
    Response::error('source_type must be one of: ' . implode(', ', SOURCE_TYPES), 400);
}

$apiKey = bin2hex(random_bytes(32));
$secret = bin2hex(random_bytes(24));

$model = new ApiClient((new Database())->connect());

$id = $model->create([
    'client_name' => substr(trim((string) $data['client_name']), 0, 100),
    'source_type' => $sourceType,
    'api_key' => $apiKey,
    'secret_hash' => password_hash($secret, PASSWORD_DEFAULT),
    'is_active' => 1
]);

AuditHelper::log($user['user_id'], 'CREATE', 'API_CLIENT', $id, 'Registered API client ' . $data['client_name']);

Response::success(
    "Client Created",
    [
        'client_id' => $id,
        'client_name' => trim((string) $data['client_name']),
        'source_type' => $sourceType,
        'api_key' => $apiKey,
        'api_secret' => $secret,
        'note' => 'Store these now; the secret cannot be shown again.'
    ],
    201
);
