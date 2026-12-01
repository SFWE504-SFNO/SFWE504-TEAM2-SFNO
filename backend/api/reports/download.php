<?php

/*
| GET /api/reports/download.php?id=3   (any signed-in user; AUDIT reports: operator only)
| Downloads a file made by reports/create.php.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

$user = AuthMiddleware::verify();

$report = (new Report((new Database())->connect()))->getById(Request::id($_GET, 'id'));

if (!$report) {
    Response::error('Report not found', 404);
}

if ($report['report_type'] === 'AUDIT' && $user['role'] !== ROLE_AG_NETWORK_OPERATOR) {
    Response::error('Access Denied', 403);
}

$file = realpath(dirname(__DIR__, 2) . '/' . $report['file_path']);
$root = realpath(STORAGE_PATH . '/reports');

if (!$file || !$root || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
    Response::error('Report file is missing', 404);
}

$isPdf = str_ends_with($file, '.pdf');

header('Content-Type: ' . ($isPdf ? 'application/pdf' : 'text/csv; charset=utf-8'));
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('Content-Length: ' . filesize($file));

readfile($file);
exit;
