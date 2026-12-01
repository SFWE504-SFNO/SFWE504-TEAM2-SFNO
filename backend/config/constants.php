<?php

# Author:Simon Gawar
# Date: 2026-11-03

define('APP_NAME', 'SFNO');
define('APP_VERSION', '1.1.0');

/*
| JWT settings. Set SFNO_JWT_SECRET as an environment variable in
| production; the fallback below is for local XAMPP development only.
*/
define(
    'JWT_SECRET',
    getenv('SFNO_JWT_SECRET') ?: 'SFNO_LOCAL_DEV_SECRET_change_me_2026_xampp'
);

define('JWT_EXPIRATION', 3600);

/* Roles (must match the roles table) */
define('ROLE_AG_NETWORK_OPERATOR', 'AG_NETWORK_OPERATOR');
define('ROLE_FIELD_TECHNICIAN', 'FIELD_TECHNICIAN');
define('ROLE_AG_RESEARCHER', 'AG_RESEARCHER');

define('ALL_ROLES', [
    ROLE_AG_NETWORK_OPERATOR,
    ROLE_FIELD_TECHNICIAN,
    ROLE_AG_RESEARCHER
]);

/* Requests allowed per client IP per minute on rate-limited endpoints */
define('API_RATE_LIMIT', 100);

/* Raw request body stream, shared by every endpoint */
const INPUT_STREAM = 'php://input';

/* Allowed values */
define('ASSET_STATUSES', ['ONLINE', 'OFFLINE', 'MAINTENANCE', 'RETIRED']);
define('SOURCE_TYPES', ['PEPLINK', 'MIKROTIK', 'GATEWAY', 'RF_EQUIPMENT', 'SENSOR', 'EXTERNAL']);
define('ALERT_STATUSES', ['ACTIVE', 'ACKNOWLEDGED', 'CLOSED']);
define('ALERT_SEVERITIES', ['INFO', 'WARNING', 'CRITICAL']);
define('RULE_OPERATORS', ['>', '<', '>=', '<=', '=', '!=']);
define('REPORT_TYPES', ['TELEMETRY', 'ALERTS', 'RF_SUMMARY', 'AUDIT']);

/* Where generated report files and database backups are written */
define('STORAGE_PATH', dirname(__DIR__) . '/storage');
