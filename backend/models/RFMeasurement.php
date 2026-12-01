<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class RFMeasurement extends BaseModel
{
    protected string $table = "rf_measurements";
    protected string $primaryKey = "measurement_id";
    protected array $fillable = [
        'import_id', 'asset_id', 'frequency_mhz', 'power_dbm', 'noise_floor_dbm',
        'snr_db', 'latitude', 'longitude', 'measured_at'
    ];

    /** Located measurements for the coverage heatmap, newest first */
    public function getHeatmapData(?int $importId = null, int $limit = 5000): array
    {
        $sql = "SELECT measurement_id, import_id, latitude, longitude, frequency_mhz,
                       power_dbm, snr_db, measured_at
                FROM rf_measurements
                WHERE latitude IS NOT NULL AND longitude IS NOT NULL"
            . ($importId ? ' AND import_id = :import_id' : '')
            . ' ORDER BY measured_at DESC LIMIT ' . (int) $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($importId ? [':import_id' => $importId] : []);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** One row per RF import (survey) with its averages */
    public function compareSurveys(): array
    {
        return $this->conn->query(
            "SELECT i.import_id, i.filename, i.source_type, i.imported_at,
                    COUNT(m.measurement_id) AS measurements,
                    ROUND(AVG(m.power_dbm), 2) AS avg_power_dbm,
                    ROUND(MIN(m.power_dbm), 2) AS min_power_dbm,
                    ROUND(AVG(m.snr_db), 2) AS avg_snr_db,
                    SUM(m.power_dbm < -95) AS weak_points
             FROM rf_imports i
             LEFT JOIN rf_measurements m ON m.import_id = i.import_id
             GROUP BY i.import_id
             ORDER BY i.import_id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Locations whose average received power is below $threshold dBm,
     * weakest first: candidate spots for a new access point.
     */
    public function getCoverageGaps(float $threshold = -95.0): array
    {
        $stmt = $this->conn->prepare(
            "SELECT ROUND(latitude, 4) AS latitude, ROUND(longitude, 4) AS longitude,
                    COUNT(*) AS samples,
                    ROUND(AVG(power_dbm), 2) AS avg_power_dbm,
                    ROUND(AVG(snr_db), 2) AS avg_snr_db
             FROM rf_measurements
             WHERE latitude IS NOT NULL AND longitude IS NOT NULL
             GROUP BY ROUND(latitude, 4), ROUND(longitude, 4)
             HAVING AVG(power_dbm) < :threshold
             ORDER BY avg_power_dbm ASC"
        );
        $stmt->execute([':threshold' => $threshold]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
