<?php
# Author: Simon Gawar
# Date: 2026-11-03

require_once '../autoload.php';

try {

    $conn = (new Database())->connect();

    $sql = "
    SELECT
        tr.telemetry_id,
        tr.asset_id,
        tr.metric_id,
        tr.metric_value,
        tr.device_timestamp,
        tr.ingestion_timestamp,

        ar.rule_id,
        ar.rule_name,
        ar.threshold_value,
        ar.operator,
        ar.severity,
        ar.notification_channel

    FROM telemetry_records tr

    INNER JOIN alert_rules ar
        ON tr.metric_id = ar.metric_id

    WHERE ar.is_active = TRUE
    ";

    $records = $conn
        ->query($sql)
        ->fetchAll(PDO::FETCH_ASSOC);

    foreach ($records as $record) {

        $triggerAlert = false;

        switch ($record['operator']) {

            case '>':
                $triggerAlert =
                    $record['metric_value'] >
                    $record['threshold_value'];
                break;

            case '<':
                $triggerAlert =
                    $record['metric_value'] <
                    $record['threshold_value'];
                break;

            case '>=':
                $triggerAlert =
                    $record['metric_value'] >=
                    $record['threshold_value'];
                break;

            case '<=':
                $triggerAlert =
                    $record['metric_value'] <=
                    $record['threshold_value'];
                break;

            case '=':
                $triggerAlert =
                    $record['metric_value'] ==
                    $record['threshold_value'];
                break;

            case '!=':
                $triggerAlert =
                    $record['metric_value'] !=
                    $record['threshold_value'];
                break;

            default:
                $triggerAlert = false;
                break;
        }

        if (!$triggerAlert) {
            continue;
        }

        /*
         * Prevent duplicate OPEN alerts
         */

        $checkSql = "
        SELECT alert_id
        FROM alerts
        WHERE asset_id = :asset_id
          AND rule_id = :rule_id
          AND status = 'OPEN'
        LIMIT 1
        ";

        $checkStmt = $conn->prepare($checkSql);

        $checkStmt->execute([
            ':asset_id' => $record['asset_id'],
            ':rule_id'  => $record['rule_id']
        ]);

        if ($checkStmt->fetch()) {
            continue;
        }

        /*
         * Generate Alert
         */

        $insertSql = "
        INSERT INTO alerts
        (
            asset_id,
            rule_id,
            severity,
            alert_title,
            alert_message,
            status
        )
        VALUES
        (
            :asset_id,
            :rule_id,
            :severity,
            :alert_title,
            :alert_message,
            'OPEN'
        )
        ";

        $insertStmt = $conn->prepare($insertSql);

        $insertStmt->execute([

            ':asset_id' => $record['asset_id'],

            ':rule_id' => $record['rule_id'],

            ':severity' => $record['severity'],

            ':alert_title' => $record['rule_name'],

            ':alert_message' =>
                sprintf(
                    'Rule "%s" triggered. Metric value %.4f %s threshold %.4f.',
                    $record['rule_name'],
                    $record['metric_value'],
                    $record['operator'],
                    $record['threshold_value']
                )
        ]);
    }

    echo "Alert scan completed successfully";

} catch (Exception $e) {

    error_log(
        'Alert Processing Error: ' .
        $e->getMessage()
    );

    echo 'Alert processing failed: ' .
         $e->getMessage();
}
