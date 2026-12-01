<?php

/*
| GET /api/reports/list.php   (any signed-in user)   Optional: ?report_type=TELEMETRY
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

$model = new Report((new Database())->connect());

Response::success(
    "Reports",
    $model->listDetailed($_GET['report_type'] ?? null)
);
