<?php

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$model = new Report($conn);

Response::success(
    "Reports",
    $model->getAll()
);
