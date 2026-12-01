<?php

/*
| GET /api/reports/exportCsv.php   (any signed-in user)
| Streams a CSV download. Optional: ?dataset=telemetry|alerts|rf_summary|audit
|   &asset_id=1&metric_id=1&from=2026-11-01&to=2026-11-28&limit=5000
| Default dataset: telemetry -> telemetry_report.csv
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

$user = AuthMiddleware::verify();

$type = strtoupper($_GET['dataset'] ?? 'TELEMETRY');

if ($type === 'AUDIT' && $user['role'] !== ROLE_AG_NETWORK_OPERATOR) {
    Response::error('Access Denied', 403);
}

$rows = ReportData::rows((new Database())->connect(), $type, ReportData::filtersFromQuery());

AuditHelper::log($user['user_id'], 'EXPORT', 'REPORT', null, "Exported {$type} as CSV (" . count($rows) . ' rows)');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . strtolower($type) . '_report.csv"');

echo ReportData::toCsv($rows);
exit;
