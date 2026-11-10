<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class AlertHistory extends BaseModel
{
    protected string $table = "alert_history";
    protected string $primaryKey = "history_id";
}
