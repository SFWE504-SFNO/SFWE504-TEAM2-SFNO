<?php

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$data = json_decode(
    file_get_contents("php://input"),
    true
);

try {

    foreach ($data['metrics'] as $metric) {

        $sql = "
        INSERT INTO telemetry_records
        (
            asset_id,
            metric_id,
            metric_value,
            recorded_at
        )
        VALUES
        (
            :asset_id,
            :metric_id,
            :metric_value,
            NOW()
        )
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':asset_id' => $metric['asset_id'],
            ':metric_id' => $metric['metric_id'],
            ':metric_value' => $metric['metric_value']
        ]);
    }

    Response::success(
        'Gateway telemetry imported'
    );

} catch(Exception $e) {

    Response::error(
        $e->getMessage(),
        500
    );
}
