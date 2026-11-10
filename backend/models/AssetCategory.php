<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class AssetCategory extends BaseModel
{
    protected string $table = "asset_categories";
    protected string $primaryKey = "category_id";
}
