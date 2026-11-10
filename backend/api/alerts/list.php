<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn =
(new Database())->connect();

$model =
new Alert($conn);

Response::success(
    "Alerts",
    $model->getAll()
);
