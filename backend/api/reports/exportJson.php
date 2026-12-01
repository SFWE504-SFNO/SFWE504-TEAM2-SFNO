<?php

/*
| GET /api/reports/exportJson.php   (any signed-in user)
| Same datasets and filters as exportCsv.php, returned as JSON (FR-15 JSON export).
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

$user = AuthMiddleware::verify();

$type = strtoupper($_GET['dataset'] ?? 'TELEMETRY');

if ($type === 'AUDIT' && $user['role'] !== ROLE_AG_NETWORK_OPERATOR) {
    Response::error('Access Denied', 403);
}

$rows = ReportData::rows((new Database())->connect(), $type, ReportData::filtersFromQuery());

AuditHelper::log($user['user_id'], 'EXPORT', 'REPORT', null, "Exported {$type} as JSON (" . count($rows) . ' rows)');

Response::success(ucfirst(strtolower($type)) . ' export', $rows);
