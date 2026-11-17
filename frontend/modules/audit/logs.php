<?php

require_once '../includes/auth.php';
require_once '../includes/rbac.php';

requireRole(
    'AG_NETWORK_OPERATOR'
);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AuditService.php';

$service = new AuditService();

$response = $service->getLogs();

$logs = $response['data'] ?? [];
?>

<div class="content">

<h1 class="page-title">
Audit Logs
</h1>

<div class="table-container">

<table>

<thead>

<tr>
<th>ID</th>
<th>User</th>
<th>Action</th>
<th>Entity</th>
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
$log['user_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['action']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['entity_name']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$log['action_timestamp']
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
