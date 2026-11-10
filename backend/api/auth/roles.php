<?php

# Author: Simon Gawar
# Date: 2026-11-03

require_once dirname(__DIR__, 2) . '/autoload.php';

const INPUT_STREAM = 'php://input';

$user = AuthMiddleware::verify();

RoleMiddleware::check(
    $user['role'],
    [
        ROLE_AG_NETWORK_OPERATOR
    ]
);

$conn = (new Database())->connect();

$model = new Role($conn);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':

        Response::success(
            'Roles',
            $model->getAll()
        );

        break;

    case 'POST':

        $data = json_decode(
            file_get_contents(INPUT_STREAM),
            true
        );

        $id = $model->create($data);

        Response::success(
            'Role Created',
            ['role_id' => $id]
        );

        break;

    case 'PUT':

        $data = json_decode(
            file_get_contents(INPUT_STREAM),
            true
        );

        $model->update(
            $data['role_id'],
            $data
        );

        Response::success(
            'Role Updated'
        );

        break;

    case 'DELETE':

        $data = json_decode(
            file_get_contents(INPUT_STREAM),
            true
        );

        $model->delete(
            $data['role_id']
        );

        Response::success(
            'Role Deleted'
        );

        break;

    default:

        Response::error(
            'Method Not Allowed',
            405
        );

        break;
}
