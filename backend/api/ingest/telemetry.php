<?php
require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$data = json_decode(
    file_get_contents("php://input"),
    true
);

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
 :recorded_at
)
";

$stmt = $conn->prepare($sql);

$stmt->execute([
 ':asset_id'     => $data['asset_id'],
 ':metric_id'    => $data['metric_id'],
 ':metric_value' => $data['metric_value'],
 ':recorded_at'  => $data['timestamp']
]);

Response::success(
    "Telemetry Stored"
);
