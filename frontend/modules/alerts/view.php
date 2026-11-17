<?php

require_once '../includes/auth.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AlertService.php';

$service =
    new AlertService();

$alertId =
    (int) (
        $_GET['id']
        ?? 0
    );

$alerts =
    $service->getAll();

$alertData = [];

foreach (
    $alerts['data']
    ?? []
    as
    $alert
) {

    if (
        $alert['alert_id']
        == $alertId
    ) {

        $alertData =
            $alert;

        break;
    }
}

?>

<div class="content">

<h1 class="page-title">

Alert Details

</h1>

<div class="form-container">

<p>

<strong>ID:</strong>

<?= htmlspecialchars(
$alertData['alert_id']
?? ''
) ?>

</p>

<br>

<p>

<strong>Severity:</strong>

<?= htmlspecialchars(
$alertData['severity']
?? ''
) ?>

</p>

<br>

<p>

<strong>Status:</strong>

<?= htmlspecialchars(
$alertData['status']
?? ''
) ?>

</p>

<br>

<p>

<strong>Title:</strong>

<?= htmlspecialchars(
$alertData['alert_title']
?? ''
) ?>

</p>

<br>

<p>

<strong>Message:</strong>

<?= htmlspecialchars(
$alertData['alert_message']
?? ''
) ?>

</p>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
