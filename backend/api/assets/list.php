<?php
# Author:Simon Gawar
# Date: 2026-11-04

/*
| GET /api/assets/list.php   (any signed-in user)
| Optional filters: ?category_id=1&status=ONLINE&source_type=PEPLINK&q=truck
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$model = new Asset((new Database())->connect());

Response::success(
    "Assets",
    $model->search([
        'category_id' => Request::id($_GET, 'category_id', false),
        'status' => $_GET['status'] ?? null,
        'source_type' => $_GET['source_type'] ?? null,
        'q' => $_GET['q'] ?? null
    ])
);
