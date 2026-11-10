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
$model->update(
    $data['alert_id'],
    [
        'severity' => 'CRITICAL'
    ]
);
