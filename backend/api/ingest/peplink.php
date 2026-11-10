<?php

# Author: Simon Gawar
# Date: 2026-11-03

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$data = json_decode(
    file_get_contents("php://input"),
    true
);

try {

    $sql = "
    INSERT INTO telemetry_records
    (
        asset_id,
        metric_id,
        metric_value,
        source_system,
        quality_flag,
        device_timestamp
    )
    VALUES
    (
        :asset_id,
        :metric_id,
        :metric_value,
        :source_system,
        :quality_flag,
        :device_timestamp
    )
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':asset_id'         => $data['asset_id'],
        ':metric_id'        => $data['metric_id'],
        ':metric_value'     => $data['metric_value'],
        ':source_system'    => $data['source_system'],
        ':quality_flag'     => $data['quality_flag'],
        ':device_timestamp' => $data['device_timestamp']
    ]);

    Response::success(
        'Telemetry Received Successfully'
    );

} catch (Exception $e) {

    Response::error(
        $e->getMessage(),
        500
    );
}
