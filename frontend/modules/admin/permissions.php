<?php

require_once '../includes/auth.php';
require_once '../includes/rbac.php';

requireRole('AG_NETWORK_OPERATOR');

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/PermissionService.php';

$service = new PermissionService();

$response =
    $service->getPermissions();

$permissions =
    $response['data']
    ?? [];

?>

<div class="content">

<h1 class="page-title">
Permissions
</h1>

<div class="table-container">

<table>

<thead>

<tr>
<th>ID</th>
<th>Permission</th>
<th>Description</th>
</tr>

</thead>

<tbody>

<?php foreach(
$permissions as $permission
): ?>

<tr>

<td>
<?= htmlspecialchars(
$permission['permission_id']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$permission['permission_name']
?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$permission['description']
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
