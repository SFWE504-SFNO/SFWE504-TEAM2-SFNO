<?php

require_once __DIR__ . '/BaseModel.php';

class Permission extends BaseModel
{
    protected string $table = "permissions";
    protected string $primaryKey = "permission_id";
    protected array $fillable = ['name', 'slug', 'description'];

    /** Permissions with the roles that hold each one */
    public function listWithRoles(): array
    {
        $rows = $this->conn->query(
            "SELECT p.*, GROUP_CONCAT(r.name ORDER BY r.role_id) AS roles
             FROM permissions p
             LEFT JOIN role_permissions rp ON rp.permission_id = p.permission_id
             LEFT JOIN roles r ON r.role_id = rp.role_id
             GROUP BY p.permission_id
             ORDER BY p.permission_id"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['roles'] = $row['roles'] ? explode(',', $row['roles']) : [];
        }

        return $rows;
    }

    public function setRoles(int $permissionId, array $roleIds): void
    {
        $this->conn->prepare("DELETE FROM role_permissions WHERE permission_id = :p")
            ->execute([':p' => $permissionId]);

        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (:r, :p)"
        );

        foreach ($roleIds as $roleId) {
            $stmt->execute([':r' => (int) $roleId, ':p' => $permissionId]);
        }
    }
}
