<?php


# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class RFImport extends BaseModel
{
    protected string $table = "rf_imports";
    protected string $primaryKey = "import_id";
}
