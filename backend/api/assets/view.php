<?php

require_once dirname(__DIR__, 2) . '/autoload.php';

AuthMiddleware::verify();

$conn = (new Database())->connect();

$model = new Asset($conn);

$assetId = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($assetId <= 0) {

    Response::error(
        'Invalid asset id',
        400
    );

    exit;
}

$asset = $model->getById($assetId);

if (!$asset) {

    Response::error(
        'Asset not found',
        404
    );

    exit;
}

Response::success(
    'Asset retrieved successfully',
    $asset
);
