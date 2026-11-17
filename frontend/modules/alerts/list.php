<?php

require_once '../includes/auth.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AlertService.php';

$service = new AlertService();

$response = $service->getAll();

$alerts = $response['data'] ?? [];

?>

<div class="content">

<h1 class="page-title">
Alerts Dashboard
</h1>

<div class="table-container">

<table>

<thead>

<tr>

<th>ID</th>
<th>Severity</th>
<th>Status</th>
<th>Title</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php foreach($alerts as $alert): ?>

<tr>

<td>
<?= htmlspecialchars($alert['alert_id']) ?>
</td>

<td>

<?php
$severity =
    strtolower(
        $alert['severity']
    );
?>

<span class="badge badge-open">

<?= htmlspecialchars(
$alert['severity']
) ?>

</span>

</td>

<td>

<?= htmlspecialchars(
$alert['status']
) ?>

</td>

<td>

<?= htmlspecialchars(
$alert['alert_title']
) ?>

</td>

<td>

<a href="view.php?id=<?= $alert['alert_id'] ?>">
View
</a>

|

<a href="manage.php?id=<?= $alert['alert_id'] ?>">
Manage
</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
