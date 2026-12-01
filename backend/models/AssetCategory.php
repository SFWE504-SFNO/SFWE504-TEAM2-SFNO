<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class AssetCategory extends BaseModel
{
    protected string $table = "asset_categories";
    protected string $primaryKey = "category_id";
    protected array $fillable = ['name', 'description'];

    /** Categories with how many assets each holds */
    public function listWithCounts(): array
    {
        return $this->conn->query(
            "SELECT c.*, COUNT(a.asset_id) AS asset_count
             FROM asset_categories c
             LEFT JOIN assets a ON a.category_id = c.category_id
             GROUP BY c.category_id
             ORDER BY c.category_id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
