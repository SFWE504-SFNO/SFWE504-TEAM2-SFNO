<?php

require_once '../includes/auth.php';
require_once '../includes/csrf.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/AlertService.php';

$service =
    new AlertService();

$message = '';

$alertId =
    (int) (
        $_GET['id']
        ?? 0
    );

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

        $action =
            $_POST['action'];

        switch ($action) {

            case 'acknowledge':

                $result =
                    $service
                    ->acknowledge(
                        $alertId
                    );
                break;

            case 'close':

                $result =
                    $service
                    ->close(
                        $alertId
                    );
                break;

            case 'escalate':

                $result =
                    $service
                    ->escalate(
                        $alertId
                    );
                break;

            default:

                $result = [
                    'message' =>
                    'Invalid action'
                ];
        }

        $message =
            $result['message']
            ?? '';
    }
}
?>

<div class="content">

<h1 class="page-title">

Manage Alert

</h1>

<div class="form-container">

<form method="POST">

<input
type="hidden"
name="csrf_token"
value="<?= generateCsrfToken() ?>">

<button
type="submit"
name="action"
value="acknowledge">

Acknowledge Alert

</button>

<br><br>

<button
type="submit"
name="action"
value="escalate">

Escalate Alert

</button>

<br><br>

<button
type="submit"
name="action"
value="close">

Close Alert

</button>

</form>

<?php if($message): ?>

<br>

<div
style="
padding:12px;
background:#ecfdf5;
border-radius:6px;">

<?= htmlspecialchars(
$message
) ?>

</div>

<?php endif; ?>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>
