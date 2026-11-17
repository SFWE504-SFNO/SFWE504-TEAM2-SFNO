<?php

require_once '../includes/auth.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AssetService.php';

$id =
    (int) ($_GET['id'] ?? 0);

$service =
    new AssetService();

$response =
    $service->getById($id);

$asset =
    $response['data']
    ?? [];
?>

<div class="content">

<h1 class="page-title">

Asset Details

</h1>

<div class="form-container">

<p>

<strong>ID:</strong>

<?= htmlspecialchars(
$asset['asset_id']
?? ''
) ?>

</p>

<br>

<p>

<strong>Code:</strong>

<?= htmlspecialchars(
$asset['asset_code']
?? ''
) ?>

</p>

<br>

<p>

<strong>Name:</strong>

<?= htmlspecialchars(
$asset['asset_name']
?? ''
) ?>

</p>

<br>

<p>

<strong>Status:</strong>

<?= htmlspecialchars(
$asset['status']
?? ''
) ?>

</p>

<br>

<p>

<strong>Manufacturer:</strong>

<?= htmlspecialchars(
$asset['manufacturer']
?? ''
) ?>

</p>

<br>

<p>

<strong>Model:</strong>

<?= htmlspecialchars(
$asset['model']
?? ''
) ?>

</p>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
