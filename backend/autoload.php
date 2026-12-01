<?php

/*
|--------------------------------------------------------------------------
| SFNO bootstrap
|--------------------------------------------------------------------------
| Every endpoint starts with: require_once dirname(__DIR__, 2) . '/autoload.php';
|
| 1. Loads Composer packages (firebase/php-jwt, dompdf).
| 2. Autoloads the project's own classes from config/, helpers/,
|    middleware/, models/ and exceptions/, so new classes work without
|    running "composer dump-autoload".
| 3. Turns PHP warnings and uncaught exceptions into JSON error
|    responses instead of HTML pages, so clients always get JSON.
| 4. Starts API request logging for everything under /api/.
*/

$composerAutoload = __DIR__ . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

require_once __DIR__ . '/config/constants.php';

/* One clock for PHP and MySQL (the farm is in Arizona: no daylight saving) */
date_default_timezone_set(getenv('SFNO_TIMEZONE') ?: 'America/Phoenix');
require_once __DIR__ . '/config/database.php';

spl_autoload_register(function (string $class): void {
    foreach (['helpers', 'middleware', 'models', 'exceptions', 'config'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';

        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

/* Errors go to the PHP error log, never into the response body */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity) || $severity & (E_DEPRECATED | E_USER_DEPRECATED)) {
        return false; // deprecation notices are only logged
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $e): void {
    error_log('[SFNO] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    $message = 'Internal server error';

    if ($e instanceof PDOException) {
        $message = 'Database error';
    }

    Response::error($message, 500);
});

if (PHP_SAPI !== 'cli' && str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {

    /* CORS: lets the HMI frontend call the API from another origin.
       Tokens travel in headers (no cookies), so any origin is safe to allow. */
    header('Access-Control-Allow-Origin: ' . (getenv('SFNO_CORS_ORIGIN') ?: '*'));
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, Content-Type, X-API-KEY');
    header('Access-Control-Max-Age: 600');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }

    ApiLogger::start();
}
