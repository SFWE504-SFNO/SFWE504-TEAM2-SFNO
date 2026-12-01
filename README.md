# Smart Farm Network Operations (SFNO)

**Version:** 1.2.0

SFNO is a web-based Smart Farm Network Operations platform developed by SFWE504 Team 2. The platform provides authentication, asset management, telemetry monitoring, network analytics, alert management, audit logging, reporting, and gateway integration.

## Repository

https://github.com/SFWE504-SFNO/SFWE504-TEAM2-SFNO.git

---

# 1. Project Structure

```text
SFWE504-TEAM2-SFNO/
│
├── .github/
├── .vscode/
├── backend/
│   ├── api/
│   │   ├── alerts/
│   │   ├── assets/
│   │   ├── audit/
│   │   ├── auth/
│   │   ├── gateway/
│   │   ├── ingest/
│   │   ├── network/
│   │   ├── reports/
│   │   └── telemetry/
│   ├── config/
│   ├── cron/
│   ├── exceptions/
│   ├── helpers/
│   ├── middleware/
│   ├── models/
│   ├── storage/
│   ├── vendor/
│   ├── autoload.php
│   ├── composer.json
│   └── index.php
├── database/
│   └── sfno.sql
├── frontend/
│   └── agtech-hmi.html
├── tests/
├── docs/
└── README.md
```

---

# 2. System Features

## Authentication
- JWT Authentication
- Login and Logout
- Role-Based Access Control
- Protected API Endpoints

## Asset Management
- Register Assets
- View Assets
- Update Assets
- Delete Assets

## Telemetry Monitoring
- Telemetry Collection
- Asset Telemetry History
- Metric-Based Queries
- Monitoring Dashboard

## Alert Management
- Alert Generation
- Alert Acknowledgement
- Alert Escalation
- Alert Closure

## Reporting
- Operational Reports
- Network Reports
- CSV Export
- PDF Export

## Network Analytics
- Network Health (FR-4)
- Network Utilization (FR-7)
- Coverage Heatmaps (FR-11)
- Survey Comparison (FR-12)
- AP Placement Analysis (FR-13)
- AP Placement Recommendations (FR-14)

## Audit Logging
- LOGIN
- LOGIN_FAILED
- CREATE
- UPDATE
- DELETE
- ACKNOWLEDGE
- ESCALATE
- CLOSE

---

# 3. Technology Stack

## Backend
- PHP 8+
- MariaDB / MySQL
- Composer
- Apache
- JWT Authentication

## Frontend
- HTML5
- CSS3
- JavaScript

## Tools
- XAMPP
- phpMyAdmin
- Postman
- GitHub

---

# 4. Installation Guide

## Prerequisites
- XAMPP
- Composer
- Git
- VS Code
- Postman

## Clone Repository

```bash
git clone https://github.com/SFWE504-SFNO/SFWE504-TEAM2-SFNO.git
cd SFWE504-TEAM2-SFNO
```

## Install Dependencies

```bash
cd backend
composer install
```

## Create Database

```sql
CREATE DATABASE sfno;
```

Import:

```text
database/sfno.sql
```

## Configure Database

Update:

```text
backend/config/database.php
```

---

# 5. XAMPP Deployment

Copy project to:

```text
C:\xampp\htdocs\SFNO
```

Start:
- Apache
- MySQL / MariaDB

Frontend:

```text
http://localhost/SFNO/frontend/
```

Backend:

```text
http://localhost/SFNO/backend/
```

---

# 6. API Endpoints

## Authentication
POST /api/auth/login.php

## Assets
GET /api/assets/list.php
GET /api/assets/view.php
POST /api/assets/create.php
PUT /api/assets/update.php
DELETE /api/assets/delete.php

## Alerts
GET /api/alerts/list.php
POST /api/alerts/acknowledge.php
POST /api/alerts/escalate.php
POST /api/alerts/close.php

## Telemetry
GET /api/telemetry/list.php
GET /api/telemetry/view.php
GET /api/telemetry/byAsset.php
GET /api/telemetry/byMetric.php
GET /api/telemetry/history.php

## Network Analytics
GET /api/network/health.php
GET /api/network/utilization.php
GET /api/network/heatmap.php
GET /api/network/surveyComparison.php
GET /api/network/apPlacement.php

## Reports
GET /api/reports/list.php

## Audit Logs
GET /api/audit/logs.php

---

# 7. Requirements Verification Summary

## Functional Requirements Verified

- FR-1 Login
- FR-4 Network Health
- FR-7 Network Utilization
- FR-11 Heatmap
- FR-12 Survey Comparison
- FR-13 AP Placement Analysis
- FR-14 AP Placement Recommendation
- FR-15 Reporting

## Integration Testing Performed

- Authentication
- Assets
- Alerts
- Telemetry
- Reports
- Audit Logs
- Network Health
- Network Utilization
- Heatmap
- Survey Comparison
- AP Placement

## Demonstration Performed

- User Login and JWT Authentication
- Asset Retrieval and Management
- Alert Management
- Telemetry Retrieval
- Network Health Analytics
- Network Utilization Analytics
- Heatmap Analytics
- Survey Comparison Analytics
- AP Placement Analytics
- Reporting APIs
- Audit Logging

---

# 8. Frontend Integration Checklist

Phase 1
- Login
- Assets
- Alerts

Phase 2
- Telemetry
- Network Health
- Network Utilization

Phase 3
- Reports
- Audit Logs

Phase 4
- Heatmap
- Survey Comparison
- AP Placement

Use:

Authorization: Bearer <token>

---

# 9. Security Controls

- JWT Authentication
- Role-Based Authorization
- Input Validation
- Prepared Statements
- Rate Limiting
- Audit Logging
- API Key Validation
- Password Hashing

---

# 10.Team Responsibilities

## System Requirements Lead

- Lead team in Gathering, analysing, and document system requirements.
- Lead team in developing and maintaining the Software Requirements Specification (SRS).
- Create use cases, user stories, and requirements traceability documentation.
- Validate requirements with stakeholders and support development and testing teams.

## Frontend Requirements Lead

- Lead team in Gathering, analysing, and documenting functional requirements.
- UI Development
- API Integration
- End-to-End Testing
- User Experience Validation

## Backend Requirements Lead

- Lead team in Gathering, analysing, and documenting backend functional requirements.
- API Services development
- Authentication
- Database Development
- Security
- Integration Support

## Database Lead

- Design and maintain the database schema and Entity Relationship Diagram (ERD).
- Implement database tables, relationships, constraints, and SQL scripts.
- Ensure data integrity, security, backup, and performance optimization.
- Support backend integration and maintain database documentation.

---

# 11. Current Status

- Backend Development Complete
- Backend Integration Testing Complete
- Authentication Tested
- Assets Tested
- Alerts Tested
- Telemetry Tested
- Reports Tested
- Network Analytics Tested
- Audit Logging Verified
- Frontend Integration In Progress
- End-to-End Testing Pending
- Final Deployment Pending

---

# 12. License

Developed as part of the SFWE 504 Software Engineering course by Team 2.