<?php

require_once '../includes/auth.php';
require_once '../includes/csrf.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/ReportService.php';

$message = '';

if (
    $_SERVER['REQUEST_METHOD']
    === 'POST'
) {

    if (
        !validateCsrfToken(
            $_POST['csrf_token']
        )
    ) {

        $message =
            'Invalid CSRF Token';

    } else {

        $service =
            new ReportService();

        $response =
            $service->create([

                'report_name' =>
                    $_POST['report_name'],

                'report_type' =>
                    $_POST['report_type']
            ]);

        $message =
            $response['message']
            ?? '';
    }
}
?>

<div class="content">

<h1 class="page-title">
Generate Report
</h1>

<div class="form-container">

<form method="POST">

<input
type="hidden"
name="csrf_token"
value="<?= generateCsrfToken() ?>">

<div class="form-group">

<label>
Report Name
</label>

<input
type="text"
name="report_name"
required>

</div>

<div class="form-group">

<label>
Report Type
</label>

<select
name="report_type">

<option value="UPTIME">
UPTIME
</option>

<option value="HEALTH">
HEALTH
</option>

<option value="UTILIZATION">
UTILIZATION
</option>

<option value="SURVEY">
SURVEY
</option>

<option value="CUSTOM">
CUSTOM
</option>

</select>

</div>

<button type="submit">

Generate Report

</button>

</form>

<?php if($message): ?>

<br>

<div
style="
background:#ecfdf5;
padding:12px;
border-radius:6px;">

<?= htmlspecialchars(
$message
) ?>

</div>

<?php endif; ?>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
