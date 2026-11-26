<?php

# Author: Simon Gawar
# Date: 2026-11-19

require_once dirname(__DIR__, 2)
. '/autoload.php';

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

RoleMiddleware::check(
    $user['role'],
    [
        ROLE_AG_NETWORK_OPERATOR,
        ROLE_FIELD_TECHNICIAN
    ]
);

$conn =
    (new Database())
    ->connect();

$model =
    new Alert($conn);

$data = json_decode(
    file_get_contents(
        INPUT_STREAM
    ),
    true
);

if (
    !$data ||
    !isset($data['alert_id'])
) {

    Response::error(
        'Alert ID is required',
        400
    );

    exit;
}

$alertId =
    (int) $data['alert_id'];

unset(
    $data['alert_id']
);

$model->update(
    $alertId,
    $data
);

ApiLogger::log(
    $user['user_id'],
    'UPDATE',
    'ALERT',
    $alertId,
    $_SERVER['REMOTE_ADDR']
);

Response::success(
    'Alert Updated'
);
