<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| GET /api/alerts/list.php   (any signed-in user)
| Optional: ?status=ACTIVE|ACKNOWLEDGED|CLOSED&severity=CRITICAL&asset_id=1&open=1&limit=200
| "open=1" returns every alert that is not CLOSED.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

AuthMiddleware::verify();

foreach (['status' => ALERT_STATUSES, 'severity' => ALERT_SEVERITIES] as $key => $allowed) {
    if (isset($_GET[$key]) && $_GET[$key] !== '' && !Validator::inList($_GET[$key], $allowed)) {
        Response::error("{$key} must be one of: " . implode(', ', $allowed), 400);
    }
}

$model = new Alert((new Database())->connect());

Response::success(
    "Alerts",
    $model->search([
        'status' => $_GET['status'] ?? null,
        'severity' => $_GET['severity'] ?? null,
        'asset_id' => Request::id($_GET, 'asset_id', false),
        'open' => !empty($_GET['open'])
    ], Request::limit(200))
);
