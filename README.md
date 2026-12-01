## Smart Farm Network Operations (SFNO)

SFNO is a web-based Smart Farm Network Operations platform developed by SFWE504 Team 2. The platform provides authentication, asset management, telemetry monitoring, network analytics, alert management, audit logging, reporting, and gateway integration.

---

# 1.Project Structure

```text
SFWE504-TEAM2-SFNO/
│
├── .github/
├── .vscode/
│
├── backend/
│   │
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
│   │
│   ├── config/
│   │   ├── constants.php
│   │   └── database.php
│   │
│   ├── cron/
│   ├── exceptions/
│   ├── helpers/
│   ├── middleware/
│   ├── models/
│   ├── storage/
│   │   ├── logs/
│   │   ├── uploads/
│   │   └── exports/
│   │
│   ├── vendor/
│   ├── .htaccess
│   ├── autoload.php
│   ├── composer.json
│   ├── composer.lock
│   └── index.php
│
├── database/
│   ├── sfno.sql
│
├── frontend/
│   ├── agtech-hmi.html
│
├── tests/
│   ├── backend/
│   ├── integration/
│   └── postman/
│
├── docs/
├── .gitignore
└── README.md
```

---

# 2. System Features

## Authentication
- JWT-based authentication
- Login and logout
- Role-based access control
- Protected API endpoints

## Asset Management
- Register assets
- Update assets
- Delete assets
- View asset inventory

## Telemetry Monitoring
- Device telemetry collection
- Status monitoring
- Sensor data management

## Alert Management
- Alert generation
- Alert acknowledgment
- Alert escalation
- Alert closure

## Audit Logging
- LOGIN
- LOGIN_FAILED
- CREATE
- UPDATE
- DELETE
- ACKNOWLEDGE
- ESCALATE
- CLOSE

## Reporting
- Operational reports
- Asset reports
- Network reports

## Network Analytics
- Heatmaps
- Survey Comparison
- AP Placement Analysis

---

# 3. Technology Stack

## Backend
- PHP 8+
- MySQL
- Composer
- Apache
- JWT Authentication

## Frontend
- HTML5
- CSS3
- JavaScript

## Infrastructure
- XAMPP
- MySQL Database
- GitHub

---

# 4. Installation Guide

## Step 1: Install Software

Install:

- XAMPP
- Git
- Composer
- VS Code

## Step 2: Clone Repository

```bash
git clone <repository-url>
cd SFWE504-TEAM2-SFNO
```

## Step 3: Install Dependencies

```bash
cd backend
composer install
```

## Step 4: Create Database

Open phpMyAdmin.

Create database:

```sql
CREATE DATABASE sfno;
```

Import:

```text
database/schema.sql
```

Optionally import:

```text
database/seed.sql
```

## Step 5: Configure Database Connection

Update:

```text
backend/config/database.php
```

Example:

```php
private $host = 'localhost';
private $db_name = 'sfno';
private $username = 'root';
private $password = '';
```

---

# 5. XAMPP Deployment

## Copy Project

Copy project to:

```text
C:\xampp\htdocs\SFNO
```

## Start Services

Start:

- Apache
- MySQL

from the XAMPP Control Panel.

## Verify Deployment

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

```http
POST /api/auth/login.php
POST /api/auth/logout.php
```

## Assets

```http
GET    /api/assets/list.php
GET    /api/assets/view.php
POST   /api/assets/create.php
PUT    /api/assets/update.php
DELETE /api/assets/delete.php
```

## Telemetry

```http
GET  /api/telemetry/list.php
POST /api/telemetry/create.php
```

## Alerts

```http
GET  /api/alerts/list.php
POST /api/alerts/acknowledge.php
POST /api/alerts/escalate.php
POST /api/alerts/close.php
```

## Reports

```http
GET /api/reports/list.php
```

## Network Analytics

```http
GET /api/network/heatmap.php
GET /api/network/surveyComparison.php
GET /api/network/apPlacement.php
```

## Audit Logs

```http
GET /api/audit/logs.php
```

---

# 7. Authentication Testing

1. Login using:

```http
POST /api/auth/login.php
```

2. Copy JWT token from response.

3. Add header:

```http
Authorization: Bearer <token>
```

4. Test protected endpoints.

---

# 8. Backend Validation Checklist

Verified APIs:

- Authentication
- Assets
- Reports
- Network Analytics
- Audit Logs

Validation Areas:

- Authentication
- Authorization
- Database Connectivity
- Error Handling
- JSON Responses
- JWT Token Validation
- Audit Logging

---

# 9. Frontend Integration Checklist

- Login screen connected to login API
- JWT stored securely
- Authorization header sent with requests
- Dashboard connected to backend APIs
- Assets screen connected
- Reports screen connected
- Network analytics connected
- Audit logs connected
- Error messages displayed correctly
- End-to-end testing completed

---

# 10. Security Controls

- JWT Authentication
- Role-Based Authorization
- Input Validation
- Prepared Statements
- Audit Logging
- Rate Limiting Middleware
- Secure Password Hashing

---

# 11. Testing

## Connection Test

```bash
php test_connection.php
```

## Autoload Test

```bash
php test_autoload.php
```

## API Testing

Recommended Tool:

- Postman

Test:

- Login
- Assets
- Telemetry
- Alerts
- Reports
- Network Analytics
- Audit Logs

---

# 12. Team Responsibilities

## System Requirements Lead

- Gather, analyze, and document functional and non-functional requirements.
- Develop and maintain the Software Requirements Specification (SRS).
- Create use cases, user stories, and requirements traceability documentation.
- Validate requirements with stakeholders and support development and testing teams.

## Frontend Requirements Lead

- UI Development
- API Integration
- End-to-End Testing
- User Experience Validation

## Backend Requirements Lead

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

# 13. License

# Note: This is Academic SFWE504 Team 2 Project 
