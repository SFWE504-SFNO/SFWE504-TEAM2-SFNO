<?php

require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AssetService.php';

$service = new AssetService();

$response = $service->getAll();

$assets = $response['data'] ?? [];
?>

<div class="content">

<h1 class="page-title">
Assets
</h1>

<a href="create.php">
    <button>Create Asset</button>
</a>

<div class="table-container">

<table>

<thead>

<tr>
    <th>ID</th>
    <th>Code</th>
    <th>Name</th>
    <th>Status</th>
    <th>Action</th>
</tr>

</thead>

<tbody>

<?php foreach ($assets as $asset): ?>

<tr>

<td>
<?= htmlspecialchars($asset['asset_id']) ?>
</td>

<td>
<?= htmlspecialchars($asset['asset_code']) ?>
</td>

<td>
<?= htmlspecialchars($asset['asset_name']) ?>
</td>

<td>

<span class="badge badge-online">

<?= htmlspecialchars($asset['status']) ?>

</span>

</td>

<td>

<a href="view.php?id=<?= $asset['asset_id'] ?>">
View
</a>

|

<a href="update.php?id=<?= $asset['asset_id'] ?>">
Edit
</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
