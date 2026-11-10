<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class Asset extends BaseModel
{
    protected string $table = "assets";
    protected string $primaryKey = "asset_id";

    public function getByCategory(
        int $categoryId
    ): array {

        $stmt = $this->conn->prepare(
            "SELECT *
             FROM assets
             WHERE category_id=:category_id"
        );

        $stmt->execute([
            ':category_id'=>$categoryId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
