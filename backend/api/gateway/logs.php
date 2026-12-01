<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| GET /api/gateway/logs.php   (AG_NETWORK_OPERATOR)
| Optional: ?client_id=1&user_id=1&response_code=401&limit=200
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$model = new ApiLog((new Database())->connect());

Response::success(
    'API Logs',
    $model->search([
        'client_id' => Request::id($_GET, 'client_id', false),
        'user_id' => Request::id($_GET, 'user_id', false),
        'response_code' => Request::id($_GET, 'response_code', false)
    ], Request::limit(200, 5000))
);
