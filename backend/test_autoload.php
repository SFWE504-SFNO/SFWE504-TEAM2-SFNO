<?php

/*
| GET /backend/test_autoload.php -> checks that Composer packages and project classes load
*/

require_once __DIR__ . '/autoload.php';

$checks = [
    'firebase/php-jwt' => class_exists(\Firebase\JWT\JWT::class),
    'dompdf/dompdf' => class_exists(\Dompdf\Dompdf::class),
    'project classes' => class_exists('User') && class_exists('RateLimitMiddleware') && class_exists('AlertEngine')
];

if (in_array(false, $checks, true)) {
    Response::error('Autoload problem. Run "composer install" in the backend folder.', 500, $checks);
}

Response::success('Composer Autoload Working', $checks);
