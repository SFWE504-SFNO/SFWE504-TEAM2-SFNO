<?php

/*
| Builds report datasets and writes them as CSV, JSON or PDF.
| Used by api/reports/create.php and the export endpoints.
|
| Datasets: TELEMETRY, ALERTS, RF_SUMMARY, AUDIT
| Filters (optional): asset_id, metric_id, from, to, limit
*/
class ReportData
{
    public static function rows(PDO $conn, string $type, array $filters = []): array
    {
        $limit = (int) ($filters['limit'] ?? 5000);

        switch (strtoupper($type)) {

            case 'TELEMETRY':
                return array_map(function ($r) {
                    return [
                        'record_id' => $r['record_id'],
                        'asset' => $r['asset_identifier'],
                        'asset_name' => $r['asset_name'],
                        'metric' => $r['metric_code'],
                        'value' => $r['value'],
                        'unit' => $r['unit'],
                        'recorded_at' => $r['recorded_at'],
                        'source_system' => $r['raw_payload']['source_system'] ?? null,
                        'quality_flag' => $r['raw_payload']['quality_flag'] ?? null
                    ];
                }, (new TelemetryRecord($conn))->search($filters, $limit));

            case 'ALERTS':
                return array_map(fn ($a) => [
                    'alert_id' => $a['alert_id'],
                    'created_at' => $a['created_at'],
                    'severity' => $a['severity'],
                    'status' => $a['status'],
                    'asset' => $a['asset_identifier'],
                    'title' => $a['title'],
                    'message' => $a['message'],
                    'acknowledged_by' => $a['acknowledged_by_user'],
                    'acknowledged_at' => $a['acknowledged_at'],
                    'closed_at' => $a['closed_at']
                ], (new Alert($conn))->search($filters, $limit));

            case 'RF_SUMMARY':
                return (new RFMeasurement($conn))->compareSurveys();

            case 'AUDIT':
                return array_map(fn ($l) => [
                    'log_id' => $l['log_id'],
                    'created_at' => $l['created_at'],
                    'username' => $l['username'],
                    'role' => $l['role_name'],
                    'action' => $l['action'],
                    'entity_type' => $l['entity_type'],
                    'entity_id' => $l['entity_id'],
                    'details' => $l['details'],
                    'ip_address' => $l['ip_address']
                ], (new AuditLog($conn))->search($filters, $limit));
        }

        Response::error('Unknown report type. Use one of: ' . implode(', ', REPORT_TYPES), 400);
    }

    /** Reads the common filters from the query string */
    public static function filtersFromQuery(): array
    {
        return array_filter([
            'asset_id' => Request::id($_GET, 'asset_id', false),
            'metric_id' => Request::id($_GET, 'metric_id', false),
            'from' => Request::dateParam('from'),
            'to' => Request::dateParam('to'),
            'limit' => Request::limit(5000, 50000)
        ], fn ($v) => $v !== null);
    }

    public static function toCsv(array $rows): string
    {
        $out = fopen('php://temp', 'r+');

        if ($rows) {
            fputcsv($out, array_keys($rows[0]));

            foreach ($rows as $row) {
                fputcsv($out, array_map(
                    fn ($v) => is_array($v) ? json_encode($v) : $v,
                    array_values($row)
                ));
            }
        } else {
            fputcsv($out, ['no_data']);
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    public static function toPdf(string $title, array $rows, string $generatedBy): string
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            throw new RuntimeException('Dompdf is not installed. Run "composer install" in the backend folder.');
        }

        $h = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $html = '<html><head><meta charset="utf-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 9px; }
            h1 { font-size: 16px; margin: 0 0 4px; }
            p { margin: 0 0 10px; color: #555; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #bbb; padding: 3px 4px; text-align: left; }
            th { background: #e7eae1; }
        </style></head><body>';

        $html .= '<h1>' . $h($title) . '</h1>';
        $html .= '<p>Smart Farm Network Observatory &middot; generated ' . $h(date('Y-m-d H:i'))
            . ' by ' . $h($generatedBy) . ' &middot; ' . count($rows) . ' rows</p>';

        if ($rows) {
            $html .= '<table><thead><tr>';
            foreach (array_keys($rows[0]) as $col) {
                $html .= '<th>' . $h($col) . '</th>';
            }
            $html .= '</tr></thead><tbody>';

            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach ($row as $value) {
                    $html .= '<td>' . $h(is_array($value) ? json_encode($value) : $value) . '</td>';
                }
                $html .= '</tr>';
            }

            $html .= '</tbody></table>';
        } else {
            $html .= '<p>No data for the selected filters.</p>';
        }

        $html .= '</body></html>';

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    /** Writes $content under storage/reports and returns the relative path */
    public static function save(string $filename, string $content): string
    {
        $dir = STORAGE_PATH . '/reports';

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create ' . $dir);
        }

        file_put_contents($dir . '/' . $filename, $content);

        return 'storage/reports/' . $filename;
    }
}
