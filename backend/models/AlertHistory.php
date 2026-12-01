<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class AlertHistory extends BaseModel
{
    protected string $table = "alert_history";
    protected string $primaryKey = "history_id";
    protected array $fillable = [
        'alert_id', 'previous_status', 'new_status', 'previous_severity',
        'new_severity', 'changed_by', 'notes'
    ];
}
