<?php

require_once 'session.php';

if (!isset($_SESSION['token'])) {

    header(
        'Location: /SFNO/frontend/auth/login.php'
    );

    exit;
}
