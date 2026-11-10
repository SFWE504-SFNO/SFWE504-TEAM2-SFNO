<?php

require_once '../../vendor/autoload.php';
require_once '../../config/database.php';

use Dompdf\Dompdf;

$conn = (new Database())->connect();

$sql = "
SELECT
    telemetry_id,
    asset_id,
    metric_id,
    metric_value,
    recorded_at
FROM telemetry_records
ORDER BY recorded_at DESC
LIMIT 500
";

$stmt = $conn->query($sql);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$html = '
<h1>SFNO Telemetry Report</h1>

<table border="1" cellpadding="5" cellspacing="0" width="100%">
<tr>
    <th>ID</th>
    <th>Asset</th>
    <th>Metric</th>
    <th>Value</th>
    <th>Recorded At</th>
</tr>
';

foreach ($rows as $row) {

    $html .= '
    <tr>
        <td>' . $row['telemetry_id'] . '</td>
        <td>' . $row['asset_id'] . '</td>
        <td>' . $row['metric_id'] . '</td>
        <td>' . $row['metric_value'] . '</td>
        <td>' . $row['recorded_at'] . '</td>
    </tr>';
}

$html .= '</table>';

$dompdf = new Dompdf();

$dompdf->loadHtml($html);

$dompdf->setPaper(
    'A4',
    'landscape'
);

$dompdf->render();

$dompdf->stream(
    'SFNO_Telemetry_Report.pdf',
    [
        'Attachment' => true
    ]
);



