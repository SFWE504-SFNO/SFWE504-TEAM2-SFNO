<?php

# Author: Simon Gawar
# Date: 2026-11-29

require_once dirname(__DIR__, 2)
. '/autoload.php';

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

$id =
    (int) ($_GET['id'] ?? 0);

if ($id <= 0) {

    Response::error(
        'Report ID is required',
        400
    );

    exit;
}

$conn =
    (new Database())
    ->connect();

$model =
    new Report($conn);

$report =
    $model->getById($id);

if (!$report) {

    Response::error(
        'Report not found',
        404
    );

    exit;
}

Response::success(
    'Report',
    $report
);
