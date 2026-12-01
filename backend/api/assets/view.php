<?php

/*
| GET /api/assets/view.php?id=1   (any signed-in user)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

if (!isset($_GET['id']) || filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
    Response::error('Invalid asset id', 400);
}

$asset = (new Asset((new Database())->connect()))->findWithCategory((int) $_GET['id']);

if (!$asset) {
    Response::error('Asset not found', 404);
}

Response::success(
    'Asset retrieved successfully',
    $asset
);
