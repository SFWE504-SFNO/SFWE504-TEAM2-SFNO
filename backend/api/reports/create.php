<?php

/*
| POST /api/reports/create.php   (AG_RESEARCHER, AG_NETWORK_OPERATOR)
| Generates a report file under backend/storage/reports and records it.
| Body: {"title": "Weekly telemetry", "report_type": "TELEMETRY",
|        "format": "csv" | "pdf", "asset_id"?: 1, "metric_id"?: 1, "from"?: "2026-11-01", "to"?: "2026-11-28"}
| report_type: TELEMETRY, ALERTS, RF_SUMMARY, AUDIT (AUDIT is operator-only)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

$user = AuthMiddleware::requireRole([ROLE_AG_RESEARCHER, ROLE_AG_NETWORK_OPERATOR]);

$data = Request::json();

Request::requireFields($data, ['title', 'report_type']);

$type = strtoupper((string) $data['report_type']);

if (!in_array($type, REPORT_TYPES, true)) {
    Response::error('report_type must be one of: ' . implode(', ', REPORT_TYPES), 400);
}

if ($type === 'AUDIT' && $user['role'] !== ROLE_AG_NETWORK_OPERATOR) {
    Response::error('Only an AG_NETWORK_OPERATOR can generate audit reports', 403);
}

$format = strtolower((string) ($data['format'] ?? 'csv'));

if (!in_array($format, ['csv', 'pdf'], true)) {
    Response::error('format must be csv or pdf', 400);
}

$filters = array_filter([
    'asset_id' => Request::id($data, 'asset_id', false),
    'metric_id' => Request::id($data, 'metric_id', false),
    'from' => isset($data['from']) ? (Validator::datetime($data['from']) ?? Response::error('from is not a valid date', 400)) : null,
    'to' => isset($data['to']) ? (Validator::datetime($data['to']) ?? Response::error('to is not a valid date', 400)) : null
], fn ($v) => $v !== null);

$conn = (new Database())->connect();

$rows = ReportData::rows($conn, $type, $filters);

$title = substr(trim((string) $data['title']), 0, 150);
$filename = strtolower($type) . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $format;

$content = $format === 'pdf'
    ? ReportData::toPdf($title, $rows, $user['username'] ?? $user['email'])
    : ReportData::toCsv($rows);

$path = ReportData::save($filename, $content);

$model = new Report($conn);

$id = $model->create([
    'title' => $title,
    'report_type' => $type,
    'file_path' => $path,
    'parameters' => $filters + ['format' => $format, 'rows' => count($rows)],
    'generated_by' => $user['user_id']
]);

AuditHelper::log($user['user_id'], 'REPORT', 'REPORT', $id, "Generated {$type} report ({$format}, " . count($rows) . ' rows)');

Response::success(
    "Report Generated",
    [
        'report_id' => $id,
        'title' => $title,
        'report_type' => $type,
        'format' => $format,
        'rows' => count($rows),
        'file_path' => $path,
        'download' => 'api/reports/download.php?id=' . $id
    ],
    201
);
