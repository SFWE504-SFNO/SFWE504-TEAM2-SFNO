<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class Role extends BaseModel
{
    protected string $table = "roles";
    protected string $primaryKey = "role_id";
    protected array $fillable = ['name', 'description'];

    public function findByName(string $name): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM roles WHERE name = :n");
        $stmt->execute([':n' => $name]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function userCount(int $roleId): int
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE role_id = :id");
        $stmt->execute([':id' => $roleId]);

        return (int) $stmt->fetchColumn();
    }
}
