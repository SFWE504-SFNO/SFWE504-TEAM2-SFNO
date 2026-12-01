<?php
# Author: Simon Gawar
# Date: 2026-11-28

require_once dirname(__DIR__, 2)
. '/autoload.php';

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

$conn =
    (new Database())
    ->connect();

$model =
    new AuditLog($conn);

Response::success(
    'Audit Logs',
    $model->getRecent()
);
