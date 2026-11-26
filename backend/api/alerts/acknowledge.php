<?php

# Author:Simon Gawar
# Date: 2026-11-03
require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$model = new Alert($conn);

$data = json_decode(
    file_get_contents("php://input"),
    true
);

if (!$data || !isset($data['alert_id'])) {
    Response::error('Alert ID is required', 400);
    exit;
}

/*
 * Get currently authenticated user
 * Replace this with your JWT/Auth implementation
 */
$userId = Auth::user()['user_id'];

$model->update(
    $data['alert_id'],
    [
        'status' => 'ACKNOWLEDGED',
        'acknowledged_at' => date('Y-m-d H:i:s'),
        'acknowledged_by' => $userId
    ]
);

Response::success(
    "Alert Acknowledged"
);
