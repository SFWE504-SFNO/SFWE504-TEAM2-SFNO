<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class AlertRule extends BaseModel
{
    protected string $table = "alert_rules";
    protected string $primaryKey = "rule_id";
    protected array $fillable = ['name', 'metric_id', 'operator', 'threshold', 'severity', 'is_active'];

    public function listDetailed(): array
    {
        return $this->conn->query(
            "SELECT r.*, m.code AS metric_code, m.unit
             FROM alert_rules r
             JOIN telemetry_metrics m ON m.metric_id = r.metric_id
             ORDER BY r.rule_id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
