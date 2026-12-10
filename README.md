# Procurement Management System - Built Environs Ltd

Web-based procurement system with AI-assisted supplier evaluation (Final Year Project).

## Current state

Implemented: database schema and seed data; authentication and RBAC with one-time account activation (staff choose their own passwords); real company hierarchy with designations, supervisors and an organisation chart; rule-based approvals with amount thresholds, blocking/advisory reviews and audited emergency waivers; supplier registration with tax information, product categories, certificates and officer approval; procurement requests with project tagging, mandatory quantity verification, project-manager material verification, finance budget verification and real-time budget commitment; tenders, sealed bids, AI evaluation, purchase orders, delivery tracking, supplier invoices, budget alerts, financial reporting, profiles, notifications, a combined admin console (system metrics plus user management) and audit logging.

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

   For an existing installation, apply migrations `001_add_profile_picture.sql`, `002_roles_projects_invoices.sql` and `003_hierarchy_activation_approval_rules.sql` instead of re-importing the seed data.
3. (Optional) copy `app/config/config.example.php` to `app/config/config.local.php` to change DB credentials, app URL, or Gemini settings. `config.local.php` is git-ignored.
4. Open: http://localhost/Procurement%20Management%20System/index.php?route=login

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | admin@built-environs.mw | (local password was changed) |
| Procurement Officer | officer@built-environs.mw | Officer@123 |
| Procurement Manager | manager@built-environs.mw | Manager@123 |
| Budget Officer / Finance | chimphanga@built-environs.mw | Finance@123 |
| Requester | staff@built-environs.mw | Staff@123 |
| Supplier | supplier@chikondi.mw | Supplier@123 |
| Project Manager | pm@built-environs.mw | Project@123 |

Do not use these passwords in production.

The real staff accounts (Benjamin Katola, Angela Katola, Robert Mtambo, Christian Mandalasi, Crispin Changwera, the quantity surveyors, site staff, foremen and finance team) are loaded from the company hierarchy but are **not activated**. An administrator opens **Users**, chooses **Setup link**, and privately sends the one-time link (valid 24 hours) to the staff member, who chooses their own password. No shared demo password is used for real accounts.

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
