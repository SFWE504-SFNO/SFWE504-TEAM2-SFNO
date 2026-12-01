<?php

/*
| GET /api/reports/exportPdf.php   (any signed-in user)
| Same datasets and filters as exportCsv.php, as a PDF (Dompdf).
| Default: telemetry -> SFNO_Telemetry_Report.pdf
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('GET');

$user = AuthMiddleware::verify();

$type = strtoupper($_GET['dataset'] ?? 'TELEMETRY');

if ($type === 'AUDIT' && $user['role'] !== ROLE_AG_NETWORK_OPERATOR) {
    Response::error('Access Denied', 403);
}

$filters = ReportData::filtersFromQuery();
$filters['limit'] = min($filters['limit'] ?? 500, 2000); // keep PDFs printable

$rows = ReportData::rows((new Database())->connect(), $type, $filters);

$pdf = ReportData::toPdf(
    'SFNO ' . ucwords(strtolower(str_replace('_', ' ', $type))) . ' Report',
    $rows,
    $user['username'] ?? $user['email']
);

AuditHelper::log($user['user_id'], 'EXPORT', 'REPORT', null, "Exported {$type} as PDF (" . count($rows) . ' rows)');

$name = 'SFNO_' . ucwords(strtolower($type), '_') . '_Report.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . strlen($pdf));

echo $pdf;
exit;
