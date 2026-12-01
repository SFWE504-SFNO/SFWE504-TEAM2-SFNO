<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class TelemetryRecord extends BaseModel
{
    protected string $table = "telemetry_records";
    protected string $primaryKey = "record_id";
    protected array $fillable = ['asset_id', 'metric_id', 'value', 'raw_payload', 'recorded_at'];

    private const SELECT = "SELECT t.record_id, t.asset_id, a.name AS asset_name, a.identifier AS asset_identifier,
                                   a.source_type, t.metric_id, m.code AS metric_code, m.name AS metric_name,
                                   m.unit, t.value, t.raw_payload, t.recorded_at, t.ingested_at
                            FROM telemetry_records t
                            JOIN assets a ON a.asset_id = t.asset_id
                            JOIN telemetry_metrics m ON m.metric_id = t.metric_id";

    /**
     * Newest first. Filters: asset_id, metric_id, source_type, from, to (all optional).
     */
    public function search(array $filters = [], int $limit = 100): array
    {
        $where = [];
        $params = [];

        foreach (['asset_id' => 't.asset_id', 'metric_id' => 't.metric_id'] as $key => $col) {
            if (!empty($filters[$key])) {
                $where[] = "{$col} = :{$key}";
                $params[":{$key}"] = (int) $filters[$key];
            }
        }

        if (!empty($filters['source_type'])) {
            $where[] = 'a.source_type = :source_type';
            $params[':source_type'] = strtoupper($filters['source_type']);
        }

        if (!empty($filters['from'])) {
            $where[] = 't.recorded_at >= :from';
            $params[':from'] = $filters['from'];
        }

        if (!empty($filters['to'])) {
            $where[] = 't.recorded_at <= :to';
            $params[':to'] = $filters['to'];
        }

        $sql = self::SELECT
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY t.recorded_at DESC, t.record_id DESC LIMIT ' . (int) $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'decode'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findDetailed(int $id): ?array
    {
        $stmt = $this->conn->prepare(self::SELECT . ' WHERE t.record_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->decode($row) : null;
    }

    public function getByAsset(
        int $assetId,
        int $limit = 100
    ): array {

        return $this->search(['asset_id' => $assetId], $limit);
    }

    public function getByMetric(
        int $metricId,
        int $limit = 100
    ): array {

        return $this->search(['metric_id' => $metricId], $limit);
    }

    private function decode(array $row): array
    {
        if (isset($row['raw_payload']) && is_string($row['raw_payload'])) {
            $row['raw_payload'] = json_decode($row['raw_payload'], true);
        }

        return $row;
    }
}
