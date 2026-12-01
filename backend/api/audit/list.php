<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| GET /api/audit/list.php   (AG_NETWORK_OPERATOR)
| Optional: ?user_id=1&action=LOGIN&entity_type=ASSET&q=text&limit=200
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$model = new AuditLog((new Database())->connect());

Response::success(
    "Audit Logs",
    $model->search([
        'user_id' => Request::id($_GET, 'user_id', false),
        'action' => $_GET['action'] ?? null,
        'entity_type' => $_GET['entity_type'] ?? null,
        'q' => $_GET['q'] ?? null
    ], Request::limit(200, 5000))
);
