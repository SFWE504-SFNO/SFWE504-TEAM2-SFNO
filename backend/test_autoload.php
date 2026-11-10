<?php

require_once __DIR__ . '/vendor/autoload.php';

header('Content-Type: application/json');

try {

    $db = new Database();

    $conn = $db->connect();

    $user = new User($conn);

    echo json_encode([
        'success' => true,
        'message' => 'Composer Autoload Working'
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

