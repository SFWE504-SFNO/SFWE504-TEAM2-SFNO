<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class RFImport extends BaseModel
{
    protected string $table = "rf_imports";
    protected string $primaryKey = "import_id";
    protected array $fillable = ['asset_id', 'source_type', 'filename', 'record_count', 'status', 'imported_by'];
}
