<?php

# Author:Simon Gawar
# Date: 2026-11-04

/*
| GET /api/auth/profile.php   (Bearer token)
| Returns the signed-in user's account.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

$token = AuthMiddleware::verify();

$user = (new User((new Database())->connect()))->findPublic($token['user_id']);

Response::success(
    "Profile",
    $user + ['token_expires_at' => date('c', (int) $token['exp'])]
);
