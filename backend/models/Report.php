<?php


# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class Report extends BaseModel
{
    protected string $table = "reports";
    protected string $primaryKey = "report_id";
}
