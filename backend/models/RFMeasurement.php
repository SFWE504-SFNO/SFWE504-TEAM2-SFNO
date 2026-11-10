<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class RFMeasurement extends BaseModel
{
    protected string $table = "rf_measurements";
    protected string $primaryKey = "measurement_id";
}
