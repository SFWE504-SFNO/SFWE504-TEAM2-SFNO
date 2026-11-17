<?php

require_once '../includes/auth.php';
require_once '../includes/csrf.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AssetService.php';

$service =
    new AssetService();

$id =
    (int) ($_GET['id'] ?? 0);

$response =
    $service->getById($id);

$asset =
    $response['data'] ?? [];

$message = '';

if (
    $_SERVER['REQUEST_METHOD']
    === 'POST'
) {

    if (
        validateCsrfToken(
            $_POST['csrf_token']
        )
    ) {

        $result =
            $service->update([

                'asset_id' =>
                    $id,

                'asset_name' =>
                    $_POST['asset_name'],

                'manufacturer' =>
                    $_POST['manufacturer'],

                'model' =>
                    $_POST['model'],

                'status' =>
                    $_POST['status']
            ]);

        $message =
            $result['message']
            ?? '';
    }
}
?>

<div class="content">

<h1 class="page-title">

Update Asset

</h1>

<div class="form-container">

<form method="POST">

<input
type="hidden"
name="csrf_token"
value="<?= generateCsrfToken() ?>">

<div class="form-group">

<label>Asset Name</label>

<input
type="text"
name="asset_name"
value="<?= htmlspecialchars(
$asset['asset_name']
?? ''
) ?>">

</div>

<div class="form-group">

<label>Manufacturer</label>

<input type="text" name="manufacturer" value="<?= htmlspecialchars(
$asset['manufacturer']
?? ''
) ?>">

</div>

<div class="form-group">

<label>Model</label>

<input
type="text"
name="model"
value="<?= htmlspecialchars(
$asset['model']
?? ''
) ?>">

</div>

<div class="form-group">

<label>Status</label>

<select
name="status">

<option value="ONLINE">
ONLINE
</option>

<option value="OFFLINE">
OFFLINE
</option>

<option value="DEGRADED">
DEGRADED
</option>

</select>

</div>

<button type="submit">

Update Asset

</button>

</form>

<?php if ($message): ?>

<br>

<p>

<?= htmlspecialchars(
$message
) ?>

</p>

<?php endif; ?>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>

