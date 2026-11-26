<?php

# Author: Simon Gawar
# Date: 2026-11-19


require_once 'BaseModel.php';

class NetworkAnalytics extends BaseModel
{
    public function getNetworkHealth(): array
    {
        $stmt = $this->conn->query("
            SELECT
                COUNT(*) AS total_assets,
                SUM(
                    CASE
                        WHEN status='ONLINE'
                        THEN 1
                        ELSE 0
                    END
                ) AS online_assets,
                SUM(
                    CASE
                        WHEN status='OFFLINE'
                        THEN 1
                        ELSE 0
                    END
                ) AS offline_assets
            FROM assets
        ");

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        );
    }

    public function getUtilization(): array
    {
        $stmt = $this->conn->query("
            SELECT
                a.asset_name,
                AVG(
                    tr.metric_value
                ) AS average_utilization
            FROM telemetry_records tr
            INNER JOIN assets a
                ON tr.asset_id =
                   a.asset_id
            GROUP BY
                a.asset_id,
                a.asset_name
        ");

        return $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

    public function getHeatmapData(): array
    {
        return (new RFMeasurement(
            $this->conn
        ))->getHeatmapData();
    }

    public function compareSurveys(): array
    {
        return (new RFMeasurement(
            $this->conn
        ))->compareSurveys();
    }

    public function getApRecommendations(): array
    {
        return (new RFMeasurement(
            $this->conn
        ))->getCoverageGaps();
    }
}
