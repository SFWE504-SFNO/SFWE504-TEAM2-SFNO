<?php

# Author: Simon Gawar
# Date: 2026-11-19

require_once dirname(__DIR__, 2). '/autoload.php';

RateLimitMiddleware::check();

$user = AuthMiddleware::verify();

if (!isset($_GET['id'])) {

    Response::error(
        'Alert ID is required',
        400
    );

    exit;
}

$conn =
    (new Database())
    ->connect();

$model =
    new Alert($conn);

$alert =
    $model->getById(
        (int) $_GET['id']
    );

if (!$alert) {

    Response::error(
        'Alert not found',
        404
    );

    exit;
}

Response::success(
    'Alert',
    $alert
);
