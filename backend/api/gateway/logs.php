
<?php


# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

$user = AuthMiddleware::verify();

RoleMiddleware::check(
    $user['role'],
    [
        ROLE_AG_NETWORK_OPERATOR
    ]
);

$conn = (new Database())->connect();

$model = new ApiLog($conn);

Response::success(
    'API Logs',
    $model->getAll()
);


