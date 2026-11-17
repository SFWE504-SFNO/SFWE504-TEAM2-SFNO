<?php

require_once '../includes/auth.php';
require_once '../includes/csrf.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AssetService.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !validateCsrfToken(
            $_POST['csrf_token']
        )
    ) {

        $message =
            'Invalid CSRF Token';

    } else {

        $service =
            new AssetService();

        $response =
            $service->create([

                'asset_code' =>
                    $_POST['asset_code'],

                'asset_name' =>
                    $_POST['asset_name'],

                'category_id' =>
                    (int)$_POST['category_id'],

                'manufacturer' =>
                    $_POST['manufacturer'],

                'model' =>
                    $_POST['model'],

                'status' =>
                    $_POST['status'],

                'protocol' =>
                    $_POST['protocol']
            ]);

        $message =
            $response['message']
            ?? '';
    }
}
?>

<div class="content">

<h1 class="page-title">
Create Asset
</h1>

<div class="form-container">

<form method="POST">

<input
type="hidden"
name="csrf_token"
value="<?= generateCsrfToken() ?>">

<div class="form-group">

<label>Asset Code</label>

<input
type="text"
name="asset_code"
required>

</div>

<div class="form-group">

<label>Asset Name</label>

<input
type="text"
name="asset_name"
required>

</div>

<div class="form-group">

<label>Category ID</label>

<input
type="number"
name="category_id"
required>

</div>

<div class="form-group">

<label>Manufacturer</label>

<input
type="text"
name="manufacturer">

</div>

<div class="form-group">

<label>Model</label>

<input
type="text"
name="model">

</div>

<div class="form-group">

<label>Status</label>

<select name="status">

<option value="ONLINE">ONLINE</option>

<option value="OFFLINE">OFFLINE</option>

<option value="DEGRADED">DEGRADED</option>

</select>

</div>

<div class="form-group">

<label>Protocol</label>

<input type="text" name="protocol">

</div>

<button type="submit">

Save Asset

</button>

</form>

<?php if ($message): ?>

<p style="margin-top:15px;">

<?= htmlspecialchars($message) ?>

</p>

<?php endif; ?>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
