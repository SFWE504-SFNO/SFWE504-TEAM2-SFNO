<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

try {

    $db = new Database();

    $conn = $db->connect();

    echo json_encode([
        'success' => true,
        'message' => 'SFNO Database Connected'
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
