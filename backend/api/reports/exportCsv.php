<?php
require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

header('Content-Type: text/csv');
header(
    'Content-Disposition: attachment; filename="telemetry_report.csv"'
);

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Telemetry ID',
    'Asset ID',
    'Metric ID',
    'Metric Value',
    'Recorded At'
]);

$sql = "
SELECT
    telemetry_id,
    asset_id,
    metric_id,
    metric_value,
    recorded_at
FROM telemetry_records
ORDER BY recorded_at DESC
";

$stmt = $conn->query($sql);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    fputcsv($output, [
        $row['telemetry_id'],
        $row['asset_id'],
        $row['metric_id'],
        $row['metric_value'],
        $row['recorded_at']
    ]);
}

fclose($output);

exit;
