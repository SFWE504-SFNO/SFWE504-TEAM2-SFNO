<?php

/*
| Alert engine: compares telemetry values with the active alert rules
| and opens an alert when a rule is broken. An asset never gets a second
| open alert for the same rule until the first one is closed.
|
| Runs in two places:
|   - right after ingestion, on the new records (TelemetryIngest)
|   - from cron/checkAlerts.php, on the latest value of every asset/metric
*/
class AlertEngine
{
    /** Evaluates the given telemetry record ids; returns new alert ids */
    public static function evaluateRecords(PDO $conn, array $recordIds): array
    {
        if (!$recordIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($recordIds), '?'));

        $stmt = $conn->prepare("
            SELECT t.record_id, t.asset_id, t.value, t.recorded_at,
                   r.rule_id, r.name AS rule_name, r.operator, r.threshold, r.severity,
                   m.code AS metric_code, m.unit
            FROM telemetry_records t
            JOIN alert_rules r ON r.metric_id = t.metric_id AND r.is_active = 1
            JOIN telemetry_metrics m ON m.metric_id = t.metric_id
            WHERE t.record_id IN ({$placeholders})
            ORDER BY t.record_id
        ");
        $stmt->execute(array_values($recordIds));

        return self::raise($conn, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Evaluates the latest value of every asset/metric pair; returns new alert ids */
    public static function evaluateLatest(PDO $conn): array
    {
        $rows = $conn->query("
            SELECT t.record_id, t.asset_id, t.value, t.recorded_at,
                   r.rule_id, r.name AS rule_name, r.operator, r.threshold, r.severity,
                   m.code AS metric_code, m.unit
            FROM telemetry_records t
            JOIN (
                SELECT asset_id, metric_id, MAX(record_id) AS record_id
                FROM telemetry_records
                GROUP BY asset_id, metric_id
            ) latest ON latest.record_id = t.record_id
            JOIN alert_rules r ON r.metric_id = t.metric_id AND r.is_active = 1
            JOIN telemetry_metrics m ON m.metric_id = t.metric_id
            ORDER BY t.record_id
        ")->fetchAll(PDO::FETCH_ASSOC);

        return self::raise($conn, $rows);
    }

    public static function breaks(float $value, string $operator, float $threshold): bool
    {
        return match ($operator) {
            '>' => $value > $threshold,
            '<' => $value < $threshold,
            '>=' => $value >= $threshold,
            '<=' => $value <= $threshold,
            '=' => abs($value - $threshold) < 1e-9,
            '!=' => abs($value - $threshold) >= 1e-9,
            default => false
        };
    }

    private static function raise(PDO $conn, array $rows): array
    {
        $alerts = new Alert($conn);
        $created = [];

        foreach ($rows as $row) {
            if (!self::breaks((float) $row['value'], $row['operator'], (float) $row['threshold'])) {
                continue;
            }

            if ($alerts->hasOpenAlert((int) $row['asset_id'], (int) $row['rule_id'])) {
                continue;
            }

            $created[] = $alerts->create([
                'rule_id' => (int) $row['rule_id'],
                'asset_id' => (int) $row['asset_id'],
                'title' => $row['rule_name'],
                'message' => sprintf(
                    '%s = %s %s (rule: %s %s %s) at %s',
                    $row['metric_code'],
                    rtrim(rtrim(number_format((float) $row['value'], 4, '.', ''), '0'), '.'),
                    $row['unit'],
                    $row['metric_code'],
                    $row['operator'],
                    rtrim(rtrim(number_format((float) $row['threshold'], 4, '.', ''), '0'), '.'),
                    $row['recorded_at']
                ),
                'severity' => $row['severity'],
                'status' => 'ACTIVE'
            ]);
        }

        return $created;
    }
}
