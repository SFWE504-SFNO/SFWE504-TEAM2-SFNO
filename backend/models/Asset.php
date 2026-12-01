<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class Asset extends BaseModel
{
    protected string $table = "assets";
    protected string $primaryKey = "asset_id";
    protected array $fillable = [
        'category_id', 'name', 'identifier', 'source_type',
        'ip_address', 'location', 'status'
    ];

    /**
     * Assets with their category name. All filters are optional.
     */
    public function search(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = 'a.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['status'])) {
            $where[] = 'a.status = :status';
            $params[':status'] = strtoupper($filters['status']);
        }

        if (!empty($filters['source_type'])) {
            $where[] = 'a.source_type = :source_type';
            $params[':source_type'] = strtoupper($filters['source_type']);
        }

        if (!empty($filters['q'])) {
            $where[] = '(a.name LIKE :q1 OR a.identifier LIKE :q2 OR a.location LIKE :q3)';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $filters['q'] . '%';
        }

        $sql = "SELECT a.*, c.name AS category_name
                FROM assets a
                JOIN asset_categories c ON c.category_id = a.category_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY a.asset_id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithCategory(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT a.*, c.name AS category_name
             FROM assets a
             JOIN asset_categories c ON c.category_id = a.category_id
             WHERE a.asset_id = :id"
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByIdentifier(string $identifier): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM assets WHERE identifier = :i");
        $stmt->execute([':i' => $identifier]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getByCategory(
        int $categoryId
    ): array {

        return $this->search(['category_id' => $categoryId]);
    }
}
