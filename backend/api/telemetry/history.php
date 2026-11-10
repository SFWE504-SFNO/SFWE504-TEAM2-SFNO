<?php


require_once dirname(__DIR__, 2) . '/autoload.php';

$conn =
(new Database())->connect();

$sql = "
SELECT *
FROM telemetry_records
ORDER BY recorded_at DESC
";

$stmt =
$conn->query($sql);

Response::success(
    "History",
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    )
);
