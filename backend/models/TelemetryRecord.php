<?php


# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class TelemetryRecord extends BaseModel
{
    protected string $table = "telemetry_records";
    protected string $primaryKey = "telemetry_id";

    public function getByAsset(
        int $assetId
    ): array {

        $stmt = $this->conn->prepare(
            "SELECT *
             FROM telemetry_records
             WHERE asset_id=:asset_id"
        );

        $stmt->execute([
            ':asset_id'=>$assetId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByMetric(
        int $metricId
    ): array {

        $stmt = $this->conn->prepare(
            "SELECT *
             FROM telemetry_records
             WHERE metric_id=:metric_id"
        );

        $stmt->execute([
            ':metric_id'=>$metricId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
