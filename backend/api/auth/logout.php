<?php

# Author:Simon Gawar
# Date: 2026-11-03

/*
| POST /api/auth/logout.php   (Bearer token)
| Tokens are stateless JWTs: the client deletes its token. The server
| records the logout in the audit log. Tokens expire after JWT_EXPIRATION.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

$user = AuthMiddleware::verify();

AuditHelper::log($user['user_id'], 'LOGOUT', 'USER', $user['user_id'], 'Signed out');

Response::success(
    "Logout successful"
);
