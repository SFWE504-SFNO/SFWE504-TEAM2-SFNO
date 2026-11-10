<?php


require_once dirname(__DIR__, 2) . '/autoload.php';

$conn =
(new Database())->connect();

$model =
new TelemetryRecord($conn);

Response::success(
    "Telemetry",
    $model->getByAsset(
        $_GET['asset_id']
    )
);
