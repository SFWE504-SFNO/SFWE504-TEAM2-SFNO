<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class TelemetryMetric extends BaseModel
{
    protected string $table = "telemetry_metrics";
    protected string $primaryKey = "metric_id";
}
