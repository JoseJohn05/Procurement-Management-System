# Procurement Management System - Built Environs Ltd

Web-based procurement system with AI-assisted supplier evaluation (Final Year Project).

## Current state

Implemented: database schema and seed data; authentication and RBAC; role dashboards; supplier registration with document upload and verification; procurement requests with sequential multi-step approval, escalation and real-time budget commitment; tenders with supplier invitations and sealed bids; AI supplier evaluation (deterministic 5 Rs scoring with optional Gemini rationale); purchase orders and delivery tracking; reports and analytics with CSV export.

## Requirements

- XAMPP (Apache + MySQL + PHP 8.2)
- PHP CLI for tests: use `C:\xampp\php\php.exe` (the system PHP 8.5 CLI has no `pdo_mysql`)

## Setup

1. Start **Apache** and **MySQL** in XAMPP.
2. Create the database and import the schema and seed data:

   ```
   C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE IF NOT EXISTS ruth_procurement CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   C:\xampp\mysql\bin\mysql.exe -uroot ruth_procurement -e "source C:/xampp/htdocs/Procurement Management System/app/database/schema.sql"
   C:\xampp\mysql\bin\mysql.exe -uroot ruth_procurement -e "source C:/xampp/htdocs/Procurement Management System/app/database/seed.sql"
   ```

3. (Optional) copy `app/config/config.example.php` to `app/config/config.local.php` to change DB credentials, app URL, or Gemini settings. `config.local.php` is git-ignored.
4. Open: http://localhost/Procurement%20Management%20System/index.php?route=login

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | admin@built-environs.mw | Admin@123 |
| Procurement Officer | officer@built-environs.mw | Officer@123 |
| Procurement Manager | manager@built-environs.mw | Manager@123 |
| Finance Officer | finance@built-environs.mw | Finance@123 |
| Requester | staff@built-environs.mw | Staff@123 |
| Supplier | supplier@chikondi.mw | Supplier@123 |

Do not use these passwords in production.

## Structure

```
index.php                 front controller (?route=...)
app/config/               config template + local overrides
app/database/             schema.sql, seed.sql
app/src/Core/             App, Database, Auth, Router, Controller, Model
app/src/Controllers/      AuthController, DashboardController
app/views/                layouts, auth, dashboard
app/tests/                smoke.php, web_login.php
assets/                   Bootstrap + custom CSS/JS
app/storage/              uploads and logs (git-ignored content)
```

## AI design (agreed)

- **Tier 1:** deterministic weighted 5 Rs scoring engine in PHP (authoritative, explainable).
- **Tier 2:** optional hosted Google Gemini API for document field extraction and plain-language rationale. Key stays in `config.local.php`, never in the repo. Free-tier content is used to improve Google's products, so only redacted/non-sensitive data may be sent; Tier 2 is disabled by default.
- **Tier 3:** light budget/supplier analytics if time permits.
- No tier auto-awards a contract; humans approve.

## Deliverables

- `app/docs/USER_MANUAL.md` - user manual
- `app/docs/TECHNICAL_DOCUMENTATION.md` - technical documentation
- `app/docs/Ruth-Final-Report.docx` - final project report (regenerate with `python app/scripts/build_report.py`)
- `app/docs/diagrams/` - ERD, use case, class, sequence and activity diagrams (Mermaid)
- `app/docs/DATA_DICTIONARY.md` - table inventory and form-to-table matrix

## Remaining work

Production HTTPS host and user acceptance testing sign-off. PHPUnit tests are included; download the PHAR as described in `app/docs/TECHNICAL_DOCUMENTATION.md`.
