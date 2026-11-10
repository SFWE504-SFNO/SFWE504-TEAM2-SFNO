<?php

# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

$user = AuthMiddleware::verify();

Response::success(
    "Profile",
    $user
);
