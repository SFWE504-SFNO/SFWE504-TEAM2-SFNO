<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class ApiLog extends BaseModel
{
    protected string $table = 'api_logs';
    protected string $primaryKey = 'api_log_id';
    protected array $fillable = [];

    /** Filters: client_id, user_id, response_code. Newest first. */
    public function search(array $filters = [], int $limit = 200): array
    {
        $where = [];
        $params = [];

        foreach (['client_id', 'user_id', 'response_code'] as $key) {
            if (!empty($filters[$key])) {
                $where[] = "l.{$key} = :{$key}";
                $params[":{$key}"] = (int) $filters[$key];
            }
        }

        $sql = "SELECT l.*, c.client_name, u.username
                FROM api_logs l
                LEFT JOIN api_clients c ON c.client_id = l.client_id
                LEFT JOIN users u ON u.user_id = l.user_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY l.api_log_id DESC LIMIT ' . (int) $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
