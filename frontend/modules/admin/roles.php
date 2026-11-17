<?php

require_once '../includes/auth.php';
require_once '../includes/rbac.php';

requireRole('AG_NETWORK_OPERATOR');

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/RoleService.php';

$service = new RoleService();

$response = $service->getRoles();

$roles = $response['data'] ?? [];
?>

<div class="content">

<h1 class="page-title">
Roles
</h1>

<div class="table-container">

<table>

<thead>

<tr>
<th>ID</th>
<th>Role Name</th>
<th>Description</th>
</tr>

</thead>

<tbody>

<?php foreach($roles as $role): ?>

<tr>

<td>
<?= htmlspecialchars(
$role['role_id'] ?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$role['role_name'] ?? ''
) ?>
</td>

<td>
<?= htmlspecialchars(
$role['description'] ?? ''
) ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
