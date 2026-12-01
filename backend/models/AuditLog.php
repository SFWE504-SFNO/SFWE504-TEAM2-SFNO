<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class AuditLog extends BaseModel
{
    protected string $table = "audit_logs";
    protected string $primaryKey = "log_id";
    protected array $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'details', 'ip_address'];

    /** Filters: user_id, action, entity_type, q (searches details). Newest first. */
    public function search(array $filters = [], int $limit = 200): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['user_id'])) {
            $where[] = 'l.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }

        foreach (['action', 'entity_type'] as $key) {
            if (!empty($filters[$key])) {
                $where[] = "l.{$key} = :{$key}";
                $params[":{$key}"] = strtoupper($filters[$key]);
            }
        }

        if (!empty($filters['q'])) {
            $where[] = '(l.details LIKE :q1 OR u.username LIKE :q2)';
            $params[':q1'] = $params[':q2'] = '%' . $filters['q'] . '%';
        }

        $sql = "SELECT l.*, u.username, r.name AS role_name
                FROM audit_logs l
                LEFT JOIN users u ON u.user_id = l.user_id
                LEFT JOIN roles r ON r.role_id = u.role_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY l.log_id DESC LIMIT ' . (int) $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function log(
        int $userId,
        string $action,
        string $details
    ): bool {

        AuditHelper::log($userId, $action, null, null, $details);

        return true;
    }
}
