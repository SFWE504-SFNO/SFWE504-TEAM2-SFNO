<?php

require_once 'includes/session.php';

if (isset($_SESSION['token'])) {

    header(
        'Location: dashboard/dashboard.php'
    );

    exit;
}

header(
    'Location: auth/login.php'
);

exit;
