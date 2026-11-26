-- SFNO Database Schema Synchronization & Integration
-- Target: MySQL 8.0+ / PHP 8 Backend Integration
-- Author: Tousar
-- Description: Complete synchronized schema covering RBAC, Assets, Telemetry, Alerts, RF Imports, Reports, Audit Logs, and API Clients.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- 1. Roles, Users, Permissions, Role Permissions
-- ============================================================================
CREATE TABLE IF NOT EXISTS roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_role FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    permission_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(permission_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. Asset Categories & Assets (Synchronized with Asset PHP Model)
-- ============================================================================
CREATE TABLE IF NOT EXISTS asset_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assets (
    asset_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    identifier VARCHAR(100) NOT NULL UNIQUE, -- MAC address, Serial Number (Peplink, MikroTik, RF, Gateways)
    source_type VARCHAR(50) DEFAULT 'GATEWAY', -- 'PEPLINK', 'MIKROTIK', 'RF_EQUIPMENT', 'GATEWAY', 'EXTERNAL'
    ip_address VARCHAR(45) DEFAULT NULL,
    location VARCHAR(255) DEFAULT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_asset_category FOREIGN KEY (category_id) REFERENCES asset_categories(category_id) ON DELETE RESTRICT,
    INDEX idx_asset_identifier (identifier),
    INDEX idx_asset_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. Telemetry Metrics & Telemetry Records
-- ============================================================================
CREATE TABLE IF NOT EXISTS telemetry_metrics (
    metric_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(50) NOT NULL UNIQUE,
    unit VARCHAR(20) NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS telemetry_records (
    record_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    metric_id INT NOT NULL,
    value DOUBLE NOT NULL,
    raw_payload JSON DEFAULT NULL,
    recorded_at DATETIME NOT NULL,
    ingested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_telemetry_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_telemetry_metric FOREIGN KEY (metric_id) REFERENCES telemetry_metrics(metric_id) ON DELETE RESTRICT,
    INDEX idx_telemetry_asset_time (asset_id, recorded_at),
    INDEX idx_telemetry_metric_time (metric_id, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. Alert Rules, Alerts, & Alert History (Synchronized with Alert PHP Endpoints)
-- ============================================================================
CREATE TABLE IF NOT EXISTS alert_rules (
    rule_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    metric_id INT NOT NULL,
    operator VARCHAR(20) NOT NULL, -- '>', '<', '>=', '<=', '=', '!='
    threshold DOUBLE NOT NULL,
    severity VARCHAR(50) NOT NULL DEFAULT 'WARNING', -- 'INFO', 'WARNING', 'CRITICAL'
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rule_metric FOREIGN KEY (metric_id) REFERENCES telemetry_metrics(metric_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alerts (
    alert_id INT AUTO_INCREMENT PRIMARY KEY,
    rule_id INT DEFAULT NULL,
    asset_id INT NOT NULL,
    title VARCHAR(200) DEFAULT NULL,
    message TEXT,
    status VARCHAR(50) NOT NULL DEFAULT 'ACTIVE', -- 'ACTIVE', 'ACKNOWLEDGED', 'CLOSED'
    severity VARCHAR(50) NOT NULL DEFAULT 'CRITICAL', -- 'INFO', 'WARNING', 'CRITICAL'
    acknowledged_at DATETIME DEFAULT NULL,
    acknowledged_by INT DEFAULT NULL,
    closed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_alert_rule FOREIGN KEY (rule_id) REFERENCES alert_rules(rule_id) ON DELETE SET NULL,
    CONSTRAINT fk_alert_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_alert_user FOREIGN KEY (acknowledged_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_alert_status_severity (status, severity),
    INDEX idx_alert_asset (asset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alert_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    alert_id INT NOT NULL,
    previous_status VARCHAR(50) DEFAULT NULL,
    new_status VARCHAR(50) NOT NULL,
    previous_severity VARCHAR(50) DEFAULT NULL,
    new_severity VARCHAR(50) DEFAULT NULL,
    changed_by INT DEFAULT NULL,
    notes TEXT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_alert FOREIGN KEY (alert_id) REFERENCES alerts(alert_id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_history_alert (alert_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. RF Imports & RF Measurements
-- ============================================================================
CREATE TABLE IF NOT EXISTS rf_imports (
    import_id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT DEFAULT NULL,
    source_type VARCHAR(50) NOT NULL, -- 'RF_EQUIPMENT', 'SPECTRUM_ANALYZER', 'GATEWAY'
    filename VARCHAR(255) NOT NULL,
    record_count INT DEFAULT 0,
    status VARCHAR(50) DEFAULT 'COMPLETED',
    imported_by INT DEFAULT NULL,
    imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rf_import_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE SET NULL,
    CONSTRAINT fk_rf_import_user FOREIGN KEY (imported_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rf_measurements (
    measurement_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    import_id INT NOT NULL,
    asset_id INT DEFAULT NULL,
    frequency_mhz DOUBLE NOT NULL,
    power_dbm DOUBLE NOT NULL,
    noise_floor_dbm DOUBLE DEFAULT NULL,
    snr_db DOUBLE DEFAULT NULL,
    measured_at DATETIME NOT NULL,
    CONSTRAINT fk_rf_measurement_import FOREIGN KEY (import_id) REFERENCES rf_imports(import_id) ON DELETE CASCADE,
    CONSTRAINT fk_rf_measurement_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE SET NULL,
    INDEX idx_rf_measured_at (measured_at),
    INDEX idx_rf_frequency (frequency_mhz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. Reports (Dompdf Integration)
-- ============================================================================
CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    report_type VARCHAR(50) NOT NULL, -- 'TELEMETRY', 'ALERTS', 'RF_SUMMARY', 'AUDIT'
    file_path VARCHAR(255) NOT NULL,
    parameters JSON DEFAULT NULL,
    generated_by INT DEFAULT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_report_user FOREIGN KEY (generated_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_report_type_date (report_type, generated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. Audit Logs
-- ============================================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) DEFAULT NULL,
    entity_id INT DEFAULT NULL,
    details TEXT,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_audit_user_time (user_id, created_at),
    INDEX idx_audit_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. API Clients & API Logs (Telemetry Ingestion & External Sources)
-- ============================================================================
CREATE TABLE IF NOT EXISTS api_clients (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    source_type VARCHAR(50) NOT NULL DEFAULT 'EXTERNAL', -- 'PEPLINK', 'MIKROTIK', 'GATEWAY', 'EXTERNAL'
    api_key VARCHAR(64) NOT NULL UNIQUE,
    secret_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_logs (
    api_log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    client_id INT DEFAULT NULL,
    user_id INT DEFAULT NULL,
    endpoint VARCHAR(255) NOT NULL,
    method VARCHAR(10) NOT NULL,
    response_code INT NOT NULL,
    execution_time_ms INT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_apilog_client FOREIGN KEY (client_id) REFERENCES api_clients(client_id) ON DELETE SET NULL,
    CONSTRAINT fk_apilog_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_apilog_requested (requested_at),
    INDEX idx_apilog_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. Automated Alert History Trigger & Reporting Views
-- ============================================================================
DROP TRIGGER IF EXISTS trg_alerts_after_update;
DELIMITER //
CREATE TRIGGER trg_alerts_after_update
AFTER UPDATE ON alerts
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status OR OLD.severity <> NEW.severity THEN
        INSERT INTO alert_history (
            alert_id,
            previous_status,
            new_status,
            previous_severity,
            new_severity,
            changed_by
        ) VALUES (
            NEW.alert_id,
            OLD.status,
            NEW.status,
            OLD.severity,
            NEW.severity,
            NEW.acknowledged_by
        );
    END IF;
END //
DELIMITER ;

CREATE OR REPLACE VIEW vw_active_alerts_summary AS
SELECT 
    a.alert_id,
    a.status,
    a.severity,
    a.created_at,
    a.acknowledged_at,
    ast.name AS asset_name,
    ast.identifier AS asset_identifier,
    ast.source_type,
    ar.name AS rule_name,
    u.username AS acknowledged_by_user
FROM alerts a
JOIN assets ast ON a.asset_id = ast.asset_id
LEFT JOIN alert_rules ar ON a.rule_id = ar.rule_id
LEFT JOIN users u ON a.acknowledged_by = u.user_id
WHERE a.status <> 'CLOSED';

SET FOREIGN_KEY_CHECKS = 1;