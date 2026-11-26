<?php

# Author: Simon Gawar
# Date: 2026-11-19

require_once dirname(__DIR__, 2). '/autoload.php';

require_once 'BaseModel.php';


RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

RoleMiddleware::check(
    $user['role'],
    [
        ROLE_AG_NETWORK_OPERATOR
    ]
);

if (
    $_SERVER['REQUEST_METHOD']
    !== 'DELETE'
) {

    Response::error(
        'DELETE request required',
        405
    );

    exit;
}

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

try {

    $conn =
        (new Database())
        ->connect();

    $model =
        new Alert($conn);

    $alertId =
        (int) $data['alert_id'];

    $alert =
        $model->getById(
            $alertId
        );

    if (!$alert) {

        Response::error(
            'Alert not found',
            404
        );

        exit;
    }

    $model->delete(
        $alertId
    );

    ApiLogger::log(
        $user['user_id'],
        'DELETE',
        'ALERT',
        $alertId,
        $_SERVER[
            'REMOTE_ADDR'
        ]
    );

    Response::success(
        'Alert Deleted Successfully'
    );

} catch (
    InvalidArgumentException $e
) {

    Response::error(
        $e->getMessage(),
        400
    );

} catch (
    RuntimeException $e
) {

    Response::error(
        $e->getMessage(),
        500
    );

} catch (
    Exception $e
) {

    Response::error(
        'Failed to delete alert',
        500
    );
}
