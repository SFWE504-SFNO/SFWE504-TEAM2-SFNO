<?php


# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$model = new ApiClient($conn);

Response::success(
    "Clients",
    $model->getAll()
);
