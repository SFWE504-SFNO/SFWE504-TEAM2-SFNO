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

?>

<div class="content">

<h1 class="page-title">
Telemetry History
</h1>

<div class="table-container">

<table>

<thead>

<tr>

<th>ID</th>
<th>Asset</th>
<th>Metric</th>
<th>Value</th>
<th>Quality Flag</th>
<th>Date</th>

</tr>

</thead>

<tbody>

<?php foreach ($records as $record): ?>

<tr>

<td>
<?= htmlspecialchars(
$record['telemetry_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$record['asset_id']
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
$record['quality_flag']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$record['ingestion_timestamp']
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

require_once '../../includes/footer.php';

?>
