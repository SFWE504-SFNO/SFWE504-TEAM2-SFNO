<?php

# Author: Simon Gawar
# Date: 2026-11-19

require_once __DIR__ . '/BaseModel.php';

class NetworkAnalytics extends BaseModel
{
    protected string $table = 'assets';
    protected string $primaryKey = 'asset_id';

    public function getNetworkHealth(): array
    {
        $assets = $this->conn->query("
            SELECT
                COUNT(*) AS total_assets,
                COALESCE(SUM(status = 'ONLINE'), 0) AS online_assets,
                COALESCE(SUM(status = 'OFFLINE'), 0) AS offline_assets,
                COALESCE(SUM(status = 'MAINTENANCE'), 0) AS maintenance_assets
            FROM assets
            WHERE status <> 'RETIRED'
        ")->fetch(PDO::FETCH_ASSOC);

        $alerts = $this->conn->query("
            SELECT
                COUNT(*) AS open_alerts,
                COALESCE(SUM(severity = 'CRITICAL'), 0) AS critical_alerts,
                COALESCE(SUM(severity = 'WARNING'), 0) AS warning_alerts
            FROM alerts
            WHERE status <> 'CLOSED'
        ")->fetch(PDO::FETCH_ASSOC);

        $signal = $this->conn->query("
            SELECT
                ROUND(AVG(CASE WHEN m.code = 'RSRP' THEN t.value END), 2) AS avg_rsrp_dbm,
                ROUND(AVG(CASE WHEN m.code = 'SINR' THEN t.value END), 2) AS avg_sinr_db,
                COUNT(*) AS readings_last_24h,
                MAX(t.recorded_at) AS last_reading_at
            FROM telemetry_records t
            JOIN telemetry_metrics m ON m.metric_id = t.metric_id
            WHERE t.recorded_at >= NOW() - INTERVAL 1 DAY
        ")->fetch(PDO::FETCH_ASSOC);

        $lowBattery = $this->conn->query("
            SELECT COUNT(DISTINCT t.asset_id)
            FROM telemetry_records t
            JOIN telemetry_metrics m ON m.metric_id = t.metric_id
            WHERE m.code = 'BATTERY' AND t.value < 20
              AND t.recorded_at >= NOW() - INTERVAL 1 DAY
        ")->fetchColumn();

        $result = array_map(fn ($v) => $v === null ? null : (is_numeric($v) ? $v + 0 : $v), array_merge($assets, $alerts, $signal));
        $result['low_battery_assets'] = (int) $lowBattery;

        return $result;
    }

    /**
     * Average throughput per asset over the last $hours hours, highest first.
     */
    public function getUtilization(int $hours = 24): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                a.asset_id,
                a.name AS asset_name,
                a.identifier,
                a.source_type,
                a.status,
                ROUND(AVG(t.value), 3) AS average_throughput_mbps,
                ROUND(MAX(t.value), 3) AS peak_throughput_mbps,
                COUNT(t.record_id) AS samples
            FROM assets a
            LEFT JOIN telemetry_records t
                ON t.asset_id = a.asset_id
               AND t.metric_id = (SELECT metric_id FROM telemetry_metrics WHERE code = 'THROUGHPUT')
               AND t.recorded_at >= NOW() - INTERVAL :hours HOUR
            WHERE a.status <> 'RETIRED'
            GROUP BY a.asset_id, a.name, a.identifier, a.source_type, a.status
            ORDER BY AVG(t.value) IS NULL, AVG(t.value) DESC, a.asset_id
        ");
        $stmt->bindValue(':hours', $hours, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHeatmapData(?int $importId = null): array
    {
        return (new RFMeasurement(
            $this->conn
        ))->getHeatmapData($importId);
    }

    public function compareSurveys(): array
    {
        return (new RFMeasurement(
            $this->conn
        ))->compareSurveys();
    }

    public function getApRecommendations(float $threshold = -95.0): array
    {
        return (new RFMeasurement(
            $this->conn
        ))->getCoverageGaps($threshold);
    }
}
