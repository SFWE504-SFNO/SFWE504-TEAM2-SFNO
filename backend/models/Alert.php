<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class Alert extends BaseModel
{
    protected string $table = "alerts";
    protected string $primaryKey = "alert_id";
    protected array $fillable = [
        'rule_id', 'asset_id', 'title', 'message', 'status', 'severity',
        'acknowledged_at', 'acknowledged_by', 'closed_at'
    ];

    private const SELECT = "SELECT al.*, a.name AS asset_name, a.identifier AS asset_identifier,
                                   r.name AS rule_name, u.username AS acknowledged_by_user
                            FROM alerts al
                            JOIN assets a ON a.asset_id = al.asset_id
                            LEFT JOIN alert_rules r ON r.rule_id = al.rule_id
                            LEFT JOIN users u ON u.user_id = al.acknowledged_by";

    /** Filters: status, severity, asset_id (all optional). Newest first. */
    public function search(array $filters = [], int $limit = 200): array
    {
        $where = [];
        $params = [];

        foreach (['status', 'severity'] as $key) {
            if (!empty($filters[$key])) {
                $where[] = "al.{$key} = :{$key}";
                $params[":{$key}"] = strtoupper($filters[$key]);
            }
        }

        if (!empty($filters['open'])) {
            $where[] = "al.status <> 'CLOSED'";
        }

        if (!empty($filters['asset_id'])) {
            $where[] = 'al.asset_id = :asset_id';
            $params[':asset_id'] = (int) $filters['asset_id'];
        }

        $sql = self::SELECT
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY al.created_at DESC, al.alert_id DESC LIMIT ' . (int) $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findDetailed(int $id): ?array
    {
        $stmt = $this->conn->prepare(self::SELECT . ' WHERE al.alert_id = :id');
        $stmt->execute([':id' => $id]);
        $alert = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$alert) {
            return null;
        }

        $history = $this->conn->prepare(
            "SELECT * FROM alert_history WHERE alert_id = :id ORDER BY history_id"
        );
        $history->execute([':id' => $id]);
        $alert['history'] = $history->fetchAll(PDO::FETCH_ASSOC);

        return $alert;
    }

    /** Alerts that are not closed (ACTIVE or ACKNOWLEDGED) */
    public function getOpenAlerts(): array
    {
        return $this->search(['open' => true]);
    }

    public function hasOpenAlert(int $assetId, int $ruleId): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM alerts
             WHERE asset_id = :a AND rule_id = :r AND status <> 'CLOSED'
             LIMIT 1"
        );
        $stmt->execute([':a' => $assetId, ':r' => $ruleId]);

        return (bool) $stmt->fetchColumn();
    }

    /** Writes a note on the latest history row (the trigger creates the row) */
    public function noteLatestHistory(int $alertId, ?int $userId, string $note): void
    {
        $this->conn->prepare(
            "UPDATE alert_history SET notes = :note, changed_by = COALESCE(:user, changed_by)
             WHERE alert_id = :id ORDER BY history_id DESC LIMIT 1"
        )->execute([':note' => $note, ':user' => $userId, ':id' => $alertId]);
    }
}
