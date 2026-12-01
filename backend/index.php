<?php

require_once __DIR__ . '/autoload.php';

header('Content-Type: application/json');

echo json_encode([
    'application' => 'SFNO Backend',
    'version' => APP_VERSION,
    'status' => 'Running',
    'timestamp' => date('Y-m-d H:i:s')
]);
