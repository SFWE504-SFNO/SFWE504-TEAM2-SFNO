<?php

/*
| Database backup (BR-7). Run daily:
|
|   php cron/backupDatabase.php            (from the backend folder)
|   0 2 * * * php /path/to/backend/cron/backupDatabase.php
|
| Writes a full SQL dump (structure + data) of every SFNO table to
| backend/storage/backups/SFNO_YYYYmmdd_His.sql and keeps the newest 14.
| Restore with phpMyAdmin > Import, or: mysql -u root SFNO < file.sql
*/

require_once __DIR__ . '/../autoload.php';

const KEEP_BACKUPS = 14;

$conn = (new Database())->connect();

$dir = STORAGE_PATH . '/backups';

if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    fwrite(STDERR, "Cannot create {$dir}" . PHP_EOL);
    exit(1);
}

$file = $dir . '/SFNO_' . date('Ymd_His') . '.sql';
$out = fopen($file, 'w');

fwrite($out, "-- SFNO backup " . date('c') . PHP_EOL);
fwrite($out, "SET FOREIGN_KEY_CHECKS = 0;" . PHP_EOL . "SET NAMES utf8mb4;" . PHP_EOL . PHP_EOL);

$tables = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
$rowsTotal = 0;

foreach ($tables as [$table]) {

    $create = $conn->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM)[1];

    fwrite($out, "DROP TABLE IF EXISTS `{$table}`;" . PHP_EOL . $create . ';' . PHP_EOL . PHP_EOL);

    $stmt = $conn->query("SELECT * FROM `{$table}`");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $values = array_map(
            fn ($v) => $v === null ? 'NULL' : $conn->quote((string) $v),
            array_values($row)
        );

        fwrite($out, "INSERT INTO `{$table}` VALUES (" . implode(', ', $values) . ');' . PHP_EOL);
        $rowsTotal++;
    }

    fwrite($out, PHP_EOL);
}

fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;" . PHP_EOL);
fclose($out);

/* Keep only the newest KEEP_BACKUPS files */
$files = glob($dir . '/SFNO_*.sql');
rsort($files);

foreach (array_slice($files, KEEP_BACKUPS) as $old) {
    unlink($old);
}

AuditHelper::log(null, 'BACKUP', 'DATABASE', null, basename($file) . " ({$rowsTotal} rows)");

echo 'Backup written: ' . $file . ' (' . count($tables) . " tables, {$rowsTotal} rows)" . PHP_EOL;
echo 'Note: the alert-history trigger and the summary view are recreated by importing database/SFNO.sql first.' . PHP_EOL;
