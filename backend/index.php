<?php

header('Content-Type: application/json');

echo json_encode([
    'application' => 'SFNO Backend',
    'version' => '1.0.0',
    'status' => 'Running',
    'timestamp' => date('Y-m-d H:i:s')
]);
