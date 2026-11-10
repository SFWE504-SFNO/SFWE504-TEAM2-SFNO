# Project: Smart Farm Network Observatory Software(SFNO)

# Team 2 Members: 1 Cayden Hearne, 2.Muntasir Mamun 3.Simon Gawar, 4.Tousar Mohammed
# Author:Simon Gawar

#  Backend Functional Requirements Implementation

# CREATE DATABASE SFNO;

# Roles Table

CREATE TABLE roles (
    role_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT
);

# Users Table

CREATE TABLE users (
    user_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id BIGINT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
);

# Permissions Table

CREATE TABLE permissions (
    permission_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    permission_name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT
);


# Role Permissions Table

CREATE TABLE role_permissions (
    role_id BIGINT NOT NULL,
    permission_id BIGINT NOT NULL,
    PRIMARY KEY(role_id, permission_id),
    FOREIGN KEY(role_id)REFERENCES roles(role_id),
    FOREIGN KEY(permission_id)REFERENCES permissions(permission_id)
);


# Asset Categories Table

CREATE TABLE asset_categories (
    category_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);

# Assets Table

CREATE TABLE assets (
    asset_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    asset_code VARCHAR(100) UNIQUE NOT NULL,
    asset_name VARCHAR(150) NOT NULL,
    category_id BIGINT NOT NULL,
    manufacturer VARCHAR(100),
    model VARCHAR(100),
    firmware_version VARCHAR(50),
    serial_number VARCHAR(100),
    status ENUM('ONLINE','OFFLINE','DEGRADED') DEFAULT 'ONLINE',
    installation_date DATE,
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    asset_type VARCHAR(100),
    protocol VARCHAR(50),
    ip_address VARCHAR(50),
    gps_coordinates VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(category_id) REFERENCES asset_categories(category_id)
);

# telemetry_metrics Table

CREATE TABLE telemetry_metrics (
    metric_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    metric_name VARCHAR(100) UNIQUE NOT NULL,
    unit VARCHAR(30),
    data_type VARCHAR(20),
    minimum_value DECIMAL(12,4),
    maximum_value DECIMAL(12,4),
    description TEXT
);

# ALT  telemetry_records Table

CREATE TABLE telemetry_records (
    telemetry_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    asset_id BIGINT NOT NULL,
    metric_id BIGINT NOT NULL,
    metric_value DECIMAL(12,4) NOT NULL,
    source_system VARCHAR(100),
    quality_flag ENUM(
    'VALID',
    'INVALID',
    'SUSPECT'
),
    device_timestamp TIMESTAMP,
    ingestion_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(asset_id) REFERENCES assets(asset_id),
    FOREIGN KEY(metric_id) REFERENCES telemetry_metrics(metric_id)
);

# Alert Rules Table

CREATE TABLE alert_rules (
    rule_id BIGINT PRIMARY KEY AUTO_INCREMENT,

    metric_id BIGINT NOT NULL,

    rule_name VARCHAR(150) NOT NULL,

    threshold_value DECIMAL(12,4) NOT NULL,

    operator ENUM(
        '>',
        '<',
        '>=',
        '<=',
        '=',
        '!='
    ) NOT NULL,

    severity ENUM(
        'CRITICAL',
        'WARNING',
        'INFO'
    ) NOT NULL DEFAULT 'WARNING',

    notification_channel ENUM(
        'EMAIL',
        'SMS',
        'DASHBOARD'
    ) NOT NULL DEFAULT 'DASHBOARD',

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (metric_id)
        REFERENCES telemetry_metrics(metric_id)
);


# alert Table

CREATE TABLE alerts (
    alert_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    asset_id BIGINT NOT NULL,
    rule_id BIGINT,
    severity ENUM(
        'CRITICAL',
        'WARNING',
        'INFO'
    ),
    alert_title VARCHAR(200),
    alert_message TEXT,
    status ENUM(
        'OPEN',
        'ACKNOWLEDGED',
        'CLOSED'
    ) DEFAULT 'OPEN',
    closed_at TIMESTAMP NULL,
    resolved_by BIGINT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    acknowledged_at TIMESTAMP NULL,
    acknowledged_by BIGINT NULL,
    FOREIGN KEY(asset_id)
        REFERENCES assets(asset_id),
        FOREIGN KEY(rule_id)
        REFERENCES alert_rules(rule_id),
        FOREIGN KEY(acknowledged_by)
        REFERENCES users(user_id)
);


# Alert History Table

CREATE TABLE alert_history (
    history_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    alert_id BIGINT NOT NULL,
    changed_by BIGINT NOT NULL,
    old_status VARCHAR(30),
    new_status VARCHAR(30),
    change_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(alert_id) REFERENCES alerts(alert_id),
    FOREIGN KEY(changed_by) REFERENCES users(user_id)
);


# rf_imports Table

CREATE TABLE rf_imports (
    import_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    uploaded_by BIGINT NOT NULL,
    file_name VARCHAR(255),
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_records INT DEFAULT 0,
    accepted_records INT DEFAULT 0,
    rejected_records INT DEFAULT 0,
    FOREIGN KEY(uploaded_by) REFERENCES users(user_id)
);

# rf_measurements Table

CREATE TABLE rf_measurements (
    measurement_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    import_id BIGINT NOT NULL,
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    rsrp DECIMAL(10,2),
    sinr DECIMAL(10,2),
    recorded_at TIMESTAMP,
    FOREIGN KEY(import_id) REFERENCES rf_imports(import_id)
);


# RF Reporting Table

CREATE TABLE reports (
    report_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    report_name VARCHAR(200),
    report_type ENUM(
    'UPTIME',
    'HEALTH',
    'UTILIZATION',
    'SURVEY',
    'CUSTOM'
    ),
    generated_by BIGINT,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(500),
    FOREIGN KEY(generated_by) REFERENCES users(user_id)
);


# Audit Logging Table

CREATE TABLE audit_logs (
log_id BIGINT PRIMARY KEY AUTO_INCREMENT,
user_id BIGINT,
action VARCHAR(200),
entity_name VARCHAR(100),
entity_id BIGINT,
ip_address VARCHAR(50),

action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY(user_id) REFERENCES users(user_id)
);


# API Clients Table

CREATE TABLE api_clients (
    client_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    client_name VARCHAR(150) NOT NULL,
    api_key VARCHAR(255) UNIQUE NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

# API Logs Table

CREATE TABLE api_logs (
    log_id BIGINT PRIMARY KEY AUTO_INCREMENT,
    client_id BIGINT,
    endpoint VARCHAR(255),
    request_method VARCHAR(10),
    response_code INT,
    request_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(client_id) REFERENCES api_clients(client_id)
);

# Indexes 

/* =====================================================
   USERS
   ===================================================== */

/*
 * Not needed because UNIQUE(email)
 * automatically creates an index.
 */

/* =====================================================
   ASSETS
   ===================================================== */

CREATE INDEX idx_assets_status
ON assets(status);

CREATE INDEX idx_assets_category
ON assets(category_id);

/* =====================================================
   TELEMETRY RECORDS
   ===================================================== */

CREATE INDEX idx_asset_time
ON telemetry_records(asset_id, ingestion_timestamp);

CREATE INDEX idx_metric_time
ON telemetry_records(metric_id, ingestion_timestamp);

CREATE INDEX idx_telemetry_source
ON telemetry_records(source_system);

/* =====================================================
   ALERT RULES
   ===================================================== */

CREATE INDEX idx_alert_rules_metric
ON alert_rules(metric_id);

CREATE INDEX idx_alert_rules_active
ON alert_rules(is_active);

/* =====================================================
   ALERTS
   ===================================================== */

CREATE INDEX idx_alerts_status
ON alerts(status);

CREATE INDEX idx_alerts_severity
ON alerts(severity);

CREATE INDEX idx_alert_asset
ON alerts(asset_id);

CREATE INDEX idx_alert_rule
ON alerts(rule_id);

CREATE INDEX idx_alert_generated
ON alerts(generated_at);

/* =====================================================
   ALERT HISTORY
   ===================================================== */

CREATE INDEX idx_alert_history_alert
ON alert_history(alert_id);

CREATE INDEX idx_alert_history_date
ON alert_history(change_timestamp);

/* =====================================================
   RF IMPORTS
   ===================================================== */

CREATE INDEX idx_rf_import_date
ON rf_imports(upload_date);

CREATE INDEX idx_rf_import_user
ON rf_imports(uploaded_by);

/* =====================================================
   RF MEASUREMENTS
   ===================================================== */

CREATE INDEX idx_rf_import_measurements
ON rf_measurements(import_id);

CREATE INDEX idx_rf_recorded
ON rf_measurements(recorded_at);

/* =====================================================
   REPORTS
   ===================================================== */

CREATE INDEX idx_reports_date
ON reports(generated_at);

CREATE INDEX idx_reports_type
ON reports(report_type);

/* =====================================================
   AUDIT LOGS
   ===================================================== */

CREATE INDEX idx_audit_date
ON audit_logs(action_timestamp);

CREATE INDEX idx_audit_user
ON audit_logs(user_id);

CREATE INDEX idx_audit_entity
ON audit_logs(entity_name, entity_id);

/* =====================================================
   API CLIENTS
   ===================================================== */

/*
 * api_key already has a UNIQUE constraint,
 * therefore MySQL automatically creates an index.
 */

/* =====================================================
   API LOGS
   ===================================================== */

CREATE INDEX idx_api_logs_client
ON api_logs(client_id);

CREATE INDEX idx_api_logs_date
ON api_logs(request_timestamp);

CREATE INDEX idx_api_logs_endpoint
ON api_logs(endpoint);