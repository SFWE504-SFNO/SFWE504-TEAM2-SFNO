<?php

require_once '../../includes/auth.php';

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
require_once '../../includes/sidebar.php';

require_once '../../services/TelemetryService.php';

$service = new TelemetryService();

$response = $service->history();

$records =
    $response['data']
    ?? [];

$labels = [];
$values = [];

foreach (
    array_slice(
        $records,
        0,
        15
    )
    as $record
) {

    $labels[] =
        $record['telemetry_id'];

    $values[] =
        $record['metric_value'];
}
?>

<div class="content">

<h1 class="page-title">
Telemetry Analytics
</h1>

<div class="chart-card">

<h2>
Telemetry Trend
</h2>

<canvas
id="telemetryChart">
</canvas>

</div>

<div class="table-container">

<h2>
Latest Telemetry Statistics
</h2>

<table>

<thead>

<tr>

<th>Telemetry ID</th>
<th>Metric</th>
<th>Value</th>
<th>Source</th>

</tr>

</thead>

<tbody>

<?php foreach (
array_slice(
    $records,
    0,
    15
) as $record
): ?>

<tr>

<td>
<?= htmlspecialchars(
$record['telemetry_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$record['metric_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$record['metric_value']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$record['source_system']
?? ''
) ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<script>

buildTelemetryChart(
    <?= json_encode(
        $labels
    ) ?>,
    <?= json_encode(
        $values
    ) ?>
);

</script>

<?php

require_once '../../includes/footer.php';

?>
