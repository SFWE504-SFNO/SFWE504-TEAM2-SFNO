<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class Report extends BaseModel
{
    protected string $table = "reports";
    protected string $primaryKey = "report_id";
    protected array $fillable = ['title', 'report_type', 'file_path', 'parameters', 'generated_by'];

    public function listDetailed(?string $type = null): array
    {
        $sql = "SELECT r.*, u.username AS generated_by_user
                FROM reports r LEFT JOIN users u ON u.user_id = r.generated_by"
            . ($type ? ' WHERE r.report_type = :t' : '')
            . ' ORDER BY r.report_id DESC';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($type ? [':t' => strtoupper($type)] : []);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['parameters'] = $row['parameters'] ? json_decode($row['parameters'], true) : null;
        }

        return $rows;
    }
}
