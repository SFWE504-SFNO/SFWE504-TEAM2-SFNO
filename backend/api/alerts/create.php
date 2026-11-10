<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$data = json_decode(
file_get_contents("php://input"),
true
);

$model = new Alert($conn);

$id = $model->create($data);

Response::success(
    "Alert Created",
    ["id"=>$id]
);
