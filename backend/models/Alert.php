<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class Alert extends BaseModel
{
    protected string $table = "alerts";
    protected string $primaryKey = "alert_id";

    public function getOpenAlerts(): array
    {
        $stmt = $this->conn->query(
            "SELECT *
             FROM alerts
             WHERE status='OPEN'"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
