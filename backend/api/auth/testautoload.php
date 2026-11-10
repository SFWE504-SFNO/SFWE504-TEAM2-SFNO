<?php

require_once dirname(__DIR__, 2) . '/autoload.php';

echo json_encode([
    'Database' => class_exists('Database'),
    'User' => class_exists('User')
]);
