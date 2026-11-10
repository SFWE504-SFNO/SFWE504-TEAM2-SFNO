<?php


# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

$user = AuthMiddleware::verify();

RoleMiddleware::check(
    $user['role'],
    [
        ROLE_AG_NETWORK_OPERATOR,
        ROLE_FIELD_TECHNICIAN
    ]
);

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {

    Response::error(
        'DELETE request required',
        405
    );

    exit;
}

$data = json_decode(
    file_get_contents(INPUT_STREAM),
    true
);

if (
    !$data ||
    !isset($data['asset_id'])
) {

    Response::error(
        'Asset ID is required',
        400
    );

    exit;
}

try {

    $conn = (new Database())->connect();

    $model = new Asset($conn);

    $asset = $model->getById(
        (int) $data['asset_id']
    );

    if (!$asset) {

        Response::error(
            'Asset not found',
            404
        );

        exit;
    }

    $model->delete(
        (int) $data['asset_id']
    );

    Response::success(
        'Asset Deleted Successfully'
    );

} catch (Exception $e) {

    Response::error(
        $e->getMessage(),
        500
    );
}
