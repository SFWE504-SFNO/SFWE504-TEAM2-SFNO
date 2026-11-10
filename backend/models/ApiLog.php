<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';
class ApiLog extends BaseModel
{
    protected string $table = 'api_logs';
    protected string $primaryKey = 'log_id';
}
