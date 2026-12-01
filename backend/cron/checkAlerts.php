<?php
# Author: Simon Gawar
# Date: 2026-11-03

/*
| Alert engine (run every 5 minutes)
|
|   php cron/checkAlerts.php            (from the backend folder)
|   C:\xampp\php\php.exe C:\xampp\htdocs\SFNO\backend\cron\checkAlerts.php   (Windows Task Scheduler)
|   Linux/macOS cron: see the crontab line below this comment
|
| Checks the latest value of every asset/metric against the active alert
| rules and opens an alert when a rule is broken. An asset never gets a
| second open alert for the same rule. Ingest endpoints already check new
| readings straight away; this job is the safety net.
*/

// crontab:  */5 * * * * php /path/to/backend/cron/checkAlerts.php

require_once __DIR__ . '/../autoload.php';

$conn = (new Database())->connect();

$created = AlertEngine::evaluateLatest($conn);

if ($created) {
    AuditHelper::log(null, 'ALERT_SCAN', 'ALERT', null, 'Alert scan opened ' . count($created) . ' alert(s): ' . implode(', ', $created));
}

echo 'Alert scan completed successfully: ' . count($created) . ' new alert(s)' . PHP_EOL;
