<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class AlertRule extends BaseModel
{
    protected string $table = "alert_rules";
    protected string $primaryKey = "rule_id";
}
