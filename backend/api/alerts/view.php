<?php
# Author: Simon Gawar
# Date: 2026-11-19

/*
| GET /api/alerts/view.php?id=5   (any signed-in user)
| Returns the alert with its status/severity history.
*/

require_once dirname(__DIR__, 2). '/autoload.php';

Request::allow('GET');

RateLimitMiddleware::check();

AuthMiddleware::verify();

$alert = (new Alert((new Database())->connect()))->findDetailed(Request::id($_GET, 'id'));

if (!$alert) {
    Response::error('Alert not found', 404);
}

Response::success(
    'Alert',
    $alert
);
