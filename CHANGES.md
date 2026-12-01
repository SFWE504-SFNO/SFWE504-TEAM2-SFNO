# SFNO backend – fixes in version 1.1.0

All 118 API checks in `tests/run_api_tests.py` pass on Apache + PHP 8.3 + MariaDB (the XAMPP stack).
`database/SFNO.sql` is the single source of truth: every model and query now uses its column names.

## How to install

1. Copy the `SFNO` folder to `C:\xampp\htdocs\SFNO`.
2. Start Apache and MySQL in XAMPP.
3. phpMyAdmin → Import → `database/SFNO.sql` (it creates the database itself).
4. Open `http://localhost/SFNO/backend/test_autoload.php` and log in with `admin@sfno.com` / `Admin123`.

`backend/vendor` is complete, so `composer install` isn't needed.

## Setup

- `SFNO.sql` now runs `CREATE DATABASE IF NOT EXISTS SFNO; USE SFNO;` and is safe to import twice.
- Seed data added: 3 roles, 8 permissions, 3 users (one per role), 4 categories, 4 assets, 5 metrics, 4 alert rules.
- `rf_measurements` gained `latitude` and `longitude` (needed by the heatmap and AP placement).
- Asset status values are `ONLINE`, `OFFLINE`, `MAINTENANCE`, `RETIRED` (default `ONLINE`), matching network health.
- `vendor/` is complete (php-jwt, dompdf and its dependencies). `exceptions/` was added to the classmap.
- `database.php` no longer prints `use PDO` warnings, accepts `SFNO_DB_*` environment variables, and shares one connection per request.
- PHP and MySQL use the same time zone (`SFNO_TIMEZONE`, default `America/Phoenix`).
- `backend/.htaccess` passes the `Authorization` header to PHP on Apache and blocks `vendor/`, `config/`, `storage/` and the other internal folders.
- API responses send CORS headers (`SFNO_CORS_ORIGIN`, default `*`), so the HMI frontend can call the API from another address; OPTIONS preflight returns 204.
- Removed debug files: `phpinfo.php`, `curltest.php`, `api/auth/pathtest.php`, `api/auth/testautoload.php`.

## Login and security

- Login joins `roles`, so the JWT now carries the role. Role-checked endpoints work with a real login token.
- Login returns `username` (the old code returned `first_name`/`last_name`, which don't exist).
- Deactivated users can't log in, and their existing tokens stop working.
- Register uses `username`. Self-registration always creates an `AG_RESEARCHER`; only an operator can pick another role.
- `users.php` and `permissions.php` start with `<?php` and no longer print their source code.
- Every user endpoint now checks the token, and the role where needed (see the table in `backend/README`).
- `BaseModel` only writes each model's `$fillable` columns, so JSON keys can't inject SQL or set fields like `password_hash`.
- `Response::error()` stops the script, so no code can run after an error.
- PHP errors and exceptions return JSON (500 "Internal server error" or "Database error"). Details go to the PHP error log, never to the client.
- JWT secret comes from `SFNO_JWT_SECRET` (local fallback in `constants.php`).
- Failed logins, logins and logouts are written to the audit log.

## API gateway

- `registerClient.php` stores the client: `api_key` plus a bcrypt hash of a new `api_secret` (shown once).
- `validateKey.php` really checks the key (401 for a missing, wrong or disabled key).
- Every ingest endpoint requires `X-API-KEY`.
- `clients.php` masks keys and can disable or enable a client.
- `ApiLogger` writes one `api_logs` row per API request (endpoint, method, status, time, user or client).
- `RateLimitMiddleware` is implemented: 100 requests per minute per IP, with separate limits for login (30) and ingest (600). It returns 429.

## Telemetry and ingest

- All ingest endpoints share `helpers/TelemetryIngest.php` and write `value`, `recorded_at` and `raw_payload` (source_system, quality_flag, original payload).
- Ingest accepts one reading, several readings from one device, or a batch from several devices. Readings are matched by `asset_id` or `identifier`, and by `metric_id` or `metric_code`. The old `metric_value` field still works.
- Values are validated (known asset and metric, number, physical range, valid timestamp that isn't in the future). If any reading is bad, nothing is stored and the response lists every error.
- `rf.php` uses the schema columns (`frequency_mhz`, `power_dbm`, `snr_db`, `noise_floor_dbm`, `measured_at`) plus latitude/longitude. It also accepts `rsrp`/`sinr`, takes a whole survey in one request, creates an `rf_imports` row, and reports rejected rows.
- `TelemetryRecord` uses primary key `record_id`. `view.php` works again.
- Telemetry reads have filters (`asset_id`, `metric_id`, `source_type`, `since`, `from`, `to`, `limit`) and return 400 or 404 instead of crashing on bad input.
- New `telemetry/metrics.php`: manage telemetry metrics (BR-2.4).

## Alerts

- New `helpers/AlertEngine.php`, used by ingest (new readings are checked straight away) and by `cron/checkAlerts.php` (latest value per asset and metric). It uses the schema columns and `ACTIVE` status, and never opens a second alert for the same asset and rule.
- `cron/checkAlerts.php` uses `__DIR__`, so it runs from any folder.
- `acknowledge.php` records the real user (it no longer crashes on a missing `Auth` class).
- `close.php` no longer crashes on an undefined `$conn`.
- `escalate.php` returns a response and raises severity one step, or to the severity you ask for.
- State checks were added: you can't acknowledge a non-active alert, or close or escalate a closed one (409). Optional `notes` are saved to `alert_history`.
- `INPUT_STREAM` is defined in `constants.php`, so `assets/delete.php`, `alerts/update.php` and `alerts/delete.php` work.
- `alerts/delete.php` no longer requires `BaseModel.php` from the wrong folder.
- `view.php` includes the alert's history.
- New `alerts/rules.php`: manage alert rules (thresholds).

## Assets

- `categories.php` returns the category list (it used to return an asset) and supports create, update and delete for operators.
- Create and update validate category, status, source type, IP and unique identifier. Updating or deleting a missing asset returns 404.
- List supports `category_id`, `status`, `source_type` and `q` (search).

## Reports

- CSV, JSON (new) and PDF exports use the schema columns and support `dataset=telemetry|alerts|rf_summary|audit` plus filters.
- `reports/create.php` generates a real CSV or PDF file in `backend/storage/reports`. The new `download.php` returns it.
- Audit data is operator-only.

## Audit

- `AuditHelper` writes `entity_type` (the old `entity_name` column doesn't exist), `details` and the IP. `AuditLog` uses primary key `log_id`.
- Every create, update, delete, acknowledge, escalate, close, login, logout, export, report and backup is audited.
- `audit/list.php` is operator-only and supports filters.

## Network analytics

- `health.php` returns asset status counts, open alerts by severity, average RSRP and SINR, readings in the last 24 hours and low-battery assets.
- `utilization.php` returns average and peak throughput per asset (it used to reference a column `asset_name` that doesn't exist).
- `heatmap.php`, `surveyComparison.php` and `apPlacement.php` use the RF schema.

## Backup (BR-7)

- New `cron/backupDatabase.php`: writes a full SQL dump to `backend/storage/backups` and keeps the newest 14.

## Frontend

- Added `frontend/agtech-hmi.html` (the HMI prototype, FR-01 to FR-15). Open it in a browser, demo password `demo`.
- Added `tests/run_ui_tests.py`: 66 browser checks across all 15 requirements and all 5 roles. 65 pass. The one failure is expected for now: data lives only in the browser, so a user added in Users & roles is gone after a page reload.

## Not changed

- The frontend (`agtech-hmi.html`) still uses simulated data. Its DATA LAYER functions need to call these endpoints.
- Frontend grid cells (x, y) and backend latitude/longitude need a shared conversion. The frontend already has `cellLat` and `cellLon`.
