<?php

# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$data = json_decode(
    file_get_contents("php://input"),
    true
);

$model = new Asset($conn);

$model->update(
    $data['asset_id'],
    $data
);

Response::success(
    "Asset Updated"
);

