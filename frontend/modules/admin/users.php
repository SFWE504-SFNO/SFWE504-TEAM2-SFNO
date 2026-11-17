<?php

require_once '../includes/auth.php';
require_once '../includes/rbac.php';

requireRole('AG_NETWORK_OPERATOR');

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/UserService.php';

$service = new UserService();

$response = $service->getUsers();

$users = $response['data'] ?? [];
?>

<div class="content">

<h1 class="page-title">
User Management
</h1>

<div class="table-container">

<table>

<thead>

<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Role</th>
<th>Status</th>
</tr>

</thead>

<tbody>

<?php foreach($users as $user): ?>

<tr>

<td><?= htmlspecialchars($user['user_id'] ?? '') ?></td>

<td>
<?= htmlspecialchars(
($user['first_name'] ?? '') . ' ' .
($user['last_name'] ?? '')
) ?>
</td>

<td><?= htmlspecialchars($user['email'] ?? '') ?></td>

<td><?= htmlspecialchars($user['role_name'] ?? '') ?></td>

<td>
<?= ($user['is_active'] ?? 0)
? 'Active'
: 'Inactive'
?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
