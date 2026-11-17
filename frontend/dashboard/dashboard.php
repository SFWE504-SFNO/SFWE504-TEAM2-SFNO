<?php

require_once
'../includes/auth.php';

require_once
'../includes/header.php';

require_once
'../includes/navbar.php';

require_once
'../includes/sidebar.php';

require_once
'../services/AssetService.php';

require_once
'../services/TelemetryService.php';

require_once
'../services/AlertService.php';

require_once
'../services/ReportService.php';

/*
|--------------------------------------------------------------------------
| Load Dashboard Data
|--------------------------------------------------------------------------
*/

$assetService = new AssetService();

$telemetryService = new TelemetryService();

$alertService = new AlertService();

$reportService = new ReportService();

$assets = $assetService->getAll();

$telemetry = $telemetryService->list();

$alerts = $alertService->getAll();

$reports = $reportService->getAll();

/*
|--------------------------------------------------------------------------
| Dashboard Metrics
|--------------------------------------------------------------------------
*/

$assetCount =
    count(
        $assets['data']
        ?? []
    );

$alertCount =
    count(
        $alerts['data']
        ?? []
    );

$reportCount =
    count(
        $reports['data']
        ?? []
    );

$telemetryCount =
    count(
        $telemetry['data']
        ?? []
    );
?>

<div class="content">

<h1 class="page-title">
Dashboard
</h1>

<!-- Dashboard Cards -->

<div class="cards">

    <div class="card online">
        <h3>Assets</h3>
        <span>
        <?= $assetCount ?>
        </span>
    </div>

    <div class="card alert">
        <h3>Open Alerts</h3>
        <span>
        <?= $alertCount ?>
        </span>
    </div>

    <div class="card report">
        <h3>Reports</h3>
        <span>
        <?= $reportCount ?>
        </span>
    </div>

    <div class="card telemetry">
        <h3>Telemetry</h3>
        <span>
        <?= $telemetryCount ?>
        </span>
    </div>

</div>

<!-- Telemetry Chart -->

<div class="chart-card">

    <h2>
        Telemetry Trend
    </h2>

    <canvas
        id="telemetryChart">
    </canvas>

</div>

<!-- Alert Status Chart -->

<div class="chart-card">

    <h2>
        Alert Summary
    </h2>

    <canvas
        id="alertChart">
    </canvas>

</div>

<!-- Recent Telemetry -->

<div class="table-container">

<h2>

Recent Telemetry

</h2>

<table>

<thead>

<tr>

<th>ID</th>
<th>Asset</th>
<th>Metric</th>
<th>Value</th>

</tr>

</thead>

<tbody>

<?php

$recentTelemetry =
array_slice(
    $telemetry['data']
    ?? [],
    0,
    10
);

foreach (
    $recentTelemetry
    as
    $row
):
?>

<tr>

<td>

<?= htmlspecialchars(
$row['telemetry_id']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$row['asset_id']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$row['metric_id']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$row['metric_value']
?? ''
) ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

<!-- Recent Alerts -->

<div class="table-container">

<h2>

Recent Alerts

</h2>

<table>

<thead>

<tr>

<th>ID</th>
<th>Severity</th>
<th>Status</th>
<th>Title</th>

</tr>

</thead>

<tbody>

<?php

$recentAlerts =
array_slice(
    $alerts['data']
    ?? [],
    0,
    10
);

foreach (
    $recentAlerts
    as
    $alert
):
?>

<tr>

<td>

<?= htmlspecialchars(
$alert['alert_id']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$alert['severity']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$alert['status']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$alert['alert_title']
?? ''
) ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php

/*
|--------------------------------------------------------------------------
| Chart Data
|--------------------------------------------------------------------------
*/

$telemetryLabels = [];
$telemetryValues = [];

foreach (
    array_slice(
        $telemetry['data']
        ?? [],
        0,
        10
    )
    as
    $record
) {

    $telemetryLabels[] =
        $record['telemetry_id'];

    $telemetryValues[] =
        $record['metric_value'];
}

$open = 0;
$ack = 0;
$closed = 0;

foreach (
    $alerts['data']
    ?? []
    as
    $alert
) {

    switch (
        $alert['status']
    ) {

        case 'OPEN':
            $open++;
            break;

        case 'ACKNOWLEDGED':
            $ack++;
            break;

        case 'CLOSED':
            $closed++;
            break;
    }
}
?>

<script>

buildTelemetryChart(
    <?= json_encode(
        $telemetryLabels
    ) ?>,
    <?= json_encode(
        $telemetryValues
    ) ?>
);

buildAlertChart(
    <?= $open ?>,
    <?= $ack ?>,
    <?= $closed ?>
);

</script>

<?php

require_once
'../includes/footer.php';

?>

