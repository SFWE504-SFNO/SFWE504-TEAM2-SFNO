<?php

require_once '../includes/auth.php';
require_once '../includes/rbac.php';

requireRole(
    'AG_NETWORK_OPERATOR'
);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/GatewayService.php';

$service = new GatewayService();

$response = $service->logs();

$logs = $response['data'] ?? [];
?>

<div class="content">

<h1 class="page-title">

API Logs

</h1>

<div class="table-container">

<table>

<thead>

<tr>
<th>ID</th>
<th>Client</th>
<th>Endpoint</th>
<th>Method</th>
<th>Response</th>
<th>Date</th>
</tr>

</thead>

<tbody>

<?php foreach($logs as $log): ?>

<tr>

<td>
<?= htmlspecialchars(
$log['log_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['client_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['endpoint']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['request_method']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['response_code']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['request_timestamp']
?? ''
) ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>

API Logs

</h1>

<div class="table-container">

<table>

<thead>

<tr>
<th>ID</th>
<th>Client</th>
<th>Endpoint</th>
<th>Method</th>
<th>Response</th>
<th>Date</th>
</tr>

</thead>

<tbody>

<?php foreach($logs as $log): ?>

<tr>

<td>
<?= htmlspecialchars(
$log['log_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['client_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['endpoint']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['request_method']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['response_code']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['request_timestamp']
?? ''
) ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
