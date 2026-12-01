<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class TelemetryMetric extends BaseModel
{
    protected string $table = "telemetry_metrics";
    protected string $primaryKey = "metric_id";
    protected array $fillable = ['name', 'code', 'unit', 'description'];

    public function getAll(): array
    {
        return $this->conn->query("SELECT * FROM telemetry_metrics ORDER BY metric_id")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM telemetry_metrics WHERE code = :c");
        $stmt->execute([':c' => strtoupper($code)]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function inUse(int $metricId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM telemetry_records WHERE metric_id = :m LIMIT 1");
        $stmt->execute([':m' => $metricId]);

        return (bool) $stmt->fetchColumn();
    }
}
