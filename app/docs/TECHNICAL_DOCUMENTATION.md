# Technical Documentation - Procurement Management System

## Diagrams

Mermaid sources for the ERD, use case, class, sequence and activity diagrams are in `app/docs/diagrams/` (see `app/docs/diagrams/README.md`). They can be rendered in Markdown viewers or imported into draw.io.

## Architecture

Layered PHP application (Object-Oriented Methodology):

- **Presentation:** Bootstrap 5 views in `app/views/`; front controller `index.php?route=...`.
- **Application:** controllers in `app/src/Controllers/`, services in `app/src/Services/`, models in `app/src/Models/`, core infrastructure in `app/src/Core/`.
- **Data:** MySQL database `ruth_procurement`; uploaded files under `app/storage/uploads/` (outside the web-visible `public` path).
- **Integration:** optional Google Gemini API for rationale wording; optional scheduled CLI escalation job.

Core classes: `App` (container/config/URL), `Database` (PDO singleton), `Auth` (sessions, RBAC), `Router`, `Controller` (views, CSRF, redirects), `Model` (basic CRUD).

Browser pages use relative asset/link URLs (`assets/...`, `index.php?route=...`) so the project works unchanged on another PC, a different hostname/port, or a different subdirectory. `App::baseUrl()` derives an absolute URL from the current request for emails, falling back to `app.url` in CLI/test runs.

OOM principles: `User` is the parent of role-specific users (inheritance); `Supplier`, `ProcurementRequest`, `Budget`, `Bid`, `PurchaseOrder` encapsulate their data behind methods; `Approver`/`Notifiable` responsibilities are implemented by service interfaces/classes (polymorphism).

## Environment

- XAMPP with Apache, MySQL and PHP 8.2.
- Use `C:\xampp\php\php.exe` for CLI scripts (the system PHP 8.5 CLI lacks `pdo_mysql`).
- No Composer dependencies are required.

## Installation

1. Start Apache and MySQL in XAMPP.
2. Create the database and import `app/database/schema.sql` then `app/database/seed.sql`.
3. Copy `app/config/config.example.php` to `app/config/config.local.php` and edit credentials / app URL / LLM settings if needed. `config.local.php` is git-ignored.
4. Open `http://localhost/Procurement%20Management%20System/index.php?route=login`.

## Email (SMTP)

Copy `app/config/config.example.php` to `app/config/config.local.php` and set the `mail` block:

```php
'mail' => [
    'enabled'    => true,
    'host'       => 'smtp.example.com',
    'port'       => 587,
    'user'       => 'account@example.com',
    'pass'       => 'app-password',
    'encryption' => 'tls', // 'none' for local relays such as Mailpit on 127.0.0.1:1025
    'from_email' => 'noreply@built-environs.mw',
    'from_name'  => 'Built Environs Procurement System',
],
```

`MailService` speaks SMTP directly (STARTTLS + LOGIN supported). Set `mail.test_recipient` to a real inbox during development to redirect every message there; the subject is prefixed with the intended recipient and `app/storage/logs/mail.log` records both addresses. With email disabled, activation/reset links are still shown once to the administrator. All attempts are logged in `app/storage/logs/mail.log`.

Administrators can test delivery from **Admin console → SMTP test** (`?route=mail_test`) instead of using the CLI helper. Genuine user email addresses are required for delivery — placeholder addresses will bounce or fail.

## Database

Main tables: `users`, `roles`, `permissions`, `role_permission`, `departments`, `suppliers`, `supplier_documents`, `procurement_requests`, `request_items`, `approvals`, `escalations`, `budgets`, `budget_commitments`, `tenders`, `tender_documents`, `tender_invitations`, `bids`, `bid_items`, `evaluation_criteria`, `evaluations`, `evaluation_scores`, `purchase_orders`, `po_items`, `deliveries`, `notifications`, `audit_logs`.

Relationships use InnoDB foreign keys; monetary values are `DECIMAL(14,2)`. The full DDL is in `schema.sql`.

## Security

- Password hashing via `password_hash()` / `password_verify()`.
- CSRF tokens on all state-changing forms.
- Prepared statements everywhere (PDO, emulated prepares off).
- Role-based access control via `permissions` and per-route checks.
- Uploads validated by extension and size, stored outside the web root.
- All approvals, evaluations and awards are recorded in `audit_logs`.

## AI evaluation (Tier 1 / Tier 2 / Tier 3)

**Tier 1 (authoritative):** `App\Services\EvaluationService::score()` computes `total = sum(normalised criterion x weight / 100)`. Criteria and weights live in `evaluation_criteria` (5 Rs + compliance). Price and lead time are normalised relative to the bids in that tender; quality uses past on-time delivery (neutral 80 prior when no history); place uses a documented location heuristic; compliance uses verification status and document count. Every sub-score is stored in `evaluation_scores` with a snapshot of the evaluation, so results are explainable and auditable.

**Tier 2 (optional):** if `llm.enabled` and `llm.api_key` are set in `config.local.php`, the service calls Google Gemini (`gemini-3.5-flash-lite` by default) with **only** criterion names, weights and 0–100 scores, requesting a JSON object with a `rationale` string. The call uses Windows `curl.exe` with a temporary config file (so the key is never in process arguments) because PHP's OpenSSL cURL cannot complete TLS to Google on this machine; a current CA bundle is installed at `C:\xampp\php\extras\ssl\cacert.pem`. If the call fails or is disabled, a deterministic template rationale is used. Supplier names, prices and confidential figures are never sent. The free tier states that submitted content may be used to improve Google's products; therefore real supplier documents must not be sent. Use the paid tier or redact data before enabling with real data.

**Tier 3 (optional):** budget utilisation and supplier ranking analytics in `ReportController`.

No tier awards a contract automatically; a human confirms the award.

## Embedded AI assistants

`App\Services\AiAssistantService` provides workflow-grounded assistants for bid comparison, request explanation, policy questions and supplier performance. Each assistant builds a sanitized payload, requests a strict JSON schema from Gemini, stores the response in `ai_outputs`, and writes an audit entry. Gemini is optional; if disabled, rate-limited or unavailable, the service uses a deterministic template fallback. The provider call uses Windows `curl.exe` and a temporary config file so the API key is not present in process arguments.

The bid payload contains criterion names, weights, normalised scores, ranks and status labels only. Request summaries contain reference, status, amount/availability bands, approval step/status values and project/category flags. Policy answers use seeded `approval_rules`, `roles`, `designations` and fixed manual guidance. Supplier summaries contain average evaluation score, evaluation count, on-time delivery rate and rejected invoice count. Names, raw prices, tax IDs, emails and confidential notes are excluded.

Feature switches are in `config.example.php` under `ai.features`. `ai.rate_limit_per_hour`, `ai.prompt_max_chars` and `ai.response_max_chars` limit abuse and cost. `AiController` exposes the policy endpoint, AI audit page and AI health page. All AI output is labelled `AI-generated decision aid — verify before acting.` and cannot change records.

### AI ethics and human oversight

AI is an assistive explanation layer, not a decision maker. Deterministic scores and database state remain authoritative. A person must verify every output and perform approvals, awards or record changes. Prompts are minimized and structured, outputs are length-limited, calls are rate-limited and auditable, and raw supplier documents are never sent by the free-tier assistant.

## Hierarchy and account activation

`designations` holds job titles; `users.designation_id`, `users.supervisor_id` and `users.project_id` place each person in the hierarchy. `OrgController` renders the reporting tree. Real staff accounts are seeded with an empty `password_hash` and must be activated: `UserController::setupLinkPost()` generates a 24-hour single-use token (hash stored in `users.password_setup_token_hash`), `accountSetup()` validates it and `accountSetupPost()` stores the self-chosen password and sets `activated_at`. Password resets use the same flow instead of a fixed temporary password. The lifetime is configured in `app/config/config.example.php` under `auth.activation_hours`. When `mail.enabled` is set, `MailService::sendToAddress()` emails the one-time link to the registered address and `accountSetupPost()` emails an activation confirmation; the admin still sees the link as a fallback. Supplier approval/rejection also emails the supplier account.

## Rule-based approvals

`approval_rules` replaces the old fixed chain. Rules are matched by amount range and condition (`all`, `quantity`, `project`, `contract`, `safety`). `WorkflowService::start()` creates approval rows with `rule_id`, `is_advisory` and a 48-hour due date for blocking steps. Advisory rules create `noted` rows that do not block completion. Blocking steps can be waived by users with `requests.waive` (Director, Finance Director, Admin) via `RequestController::waivePost()`; the waiver stores `waived_by`, `waived_reason` and an audit entry. Safety requests are detected by `procurement_requests.category_id` matching the "Safety equipment" product category.

Migration `app/database/migrations/003_hierarchy_activation_approval_rules.sql` applies these structures and loads the real staff.

## Role responsibility modules

- **Supplier approval:** `SupplierController::verifyPost()` sets `status`, `verified_by` and `verified_at`. Only verified suppliers are invited when a tender is published, and `TenderController::bidPost()` checks the invitation.
- **Supplier registration data:** `suppliers.tax_id`, `suppliers.product_categories` (JSON array of `product_categories.id`) and `supplier_documents.doc_type` values `registration`, `certificate` and `tax`.
- **Projects / Project Manager:** `projects` links a manager user (`role_id = 7`). `procurement_requests.project_id` tags requests to a project. `WorkflowService::start()` inserts an approval step for the project manager before the officer. `RequestController::materialsVerifyPost()` sets `materials_verified_by/at`.
- **Budget verification:** `RequestController::budgetVerifyPost()` sets `budget_verified_by/at` for users with `budgets.manage` (admin and Budget Officer/Finance).
- **Invoices:** suppliers submit against a purchase order (`InvoiceController::submitPost()`); finance users with `invoices.verify` verify or reject. Files are stored in `app/storage/uploads/invoices/{po_id}/`.
- **Budget alerts and financial reporting:** `ReportController` lists budgets at 90%+ utilisation and offers a `finance` CSV report.

Migration `app/database/migrations/002_roles_projects_invoices.sql` applies all of the above to an existing installation.

## User profiles

`UserController::profile()` renders `app/views/user/profile.php`, which combines personal-detail editing and password change in one place. The legacy `password_change` route now redirects to `profile`.

Profile pictures are stored in `app/storage/uploads/profiles/{user_id}/` and the database stores a relative path in `users.profile_picture`. `profile_picture` route streams the image after a `realpath()` containment check. Upgrades apply `app/database/migrations/001_add_profile_picture.sql`.

## Administration

`UserController` provides account creation, editing, deactivation and administrator password reset (temporary `Temp@12345`), plus a self-service password change for any signed-in user. `AuditController` lists `audit_logs` (latest 200) with optional action/entity filters. Both are linked from the Reports page so the primary navigation file can remain independently customised.

## Email notifications

In-app notifications are always stored in `notifications`. Email delivery is optional and controlled by the `mail` block in `app/config/config.local.php`:

```
'mail' => [
    'enabled' => true,
    'host' => '127.0.0.1',
    'port' => 1025,
    'user' => '',
    'pass' => '',
    'encryption' => 'none', // or 'tls' for STARTTLS
    'from_email' => 'noreply@built-environs.mw',
    'from_name' => 'Built Environs Procurement System',
]
```

`App\Services\MailService` speaks SMTP directly (no Composer dependency), supports STARTTLS and LOGIN authentication, and logs every attempt to `app/storage/logs/mail.log`. For local development, run Mailpit on port 1025; `app/tests/smtp_sink.php` is a minimal single-message sink used by the integration test. Sending is triggered automatically from `NotificationService::notify()`.

## Scheduled escalation

`app/scripts/escalate.php` finds approvals past `due_at` (48 hours), escalates them to the procurement manager, records the escalation and sends a notification. `app/scripts/escalate_task.bat` wraps it and appends output to `app/storage/logs/escalate.log`.

Register it in Windows Task Scheduler (run as administrator in Command Prompt):

```
schtasks /create /tn "RuthProcurementSLA" /tr "\"C:\xampp\htdocs\Procurement Management System\app\scripts\escalate_task.bat\"" /sc hourly /ru SYSTEM /f
```

Verify with `schtasks /query /tn "RuthProcurementSLA"`.

## Tests

The test suite is self-contained: scripts create their own temporary users and data and clean up afterwards. There are no demo accounts to depend on.

Integration scripts in `app/tests/`:

- `bootstrap_flow.php` - first-run administrator setup form and password policy.
- `activation_flow.php` - one-time activation link and self-chosen password.
- `admin_console_flow.php` - admin console metrics and quick user creation.
- `self_contained_flow.php` - full request workflow: QS -> PM -> procurement -> accountant -> Finance Director, budget commitment.
- `gemini_flow.php` - verifies the Tier 2 rationale comes from Gemini rather than the template fallback.
- `sample_upload_flow.php` - uploads the sample documents through supplier registration and verifies the three document types.
- `role_flow.php` - role permission editing and self-lockout guard.
- `profile_flow.php` - profile edit, picture upload and password change.
- `user_flow.php` - user create/edit/reset flows.
- `smtp_sink.php` - local SMTP capture helper for email tests.

Run each with `C:\xampp\php\php.exe app\tests\<name>.php` from the project folder.

## Unit tests

PHPUnit 10 covers the scoring engine, budget service, approval workflow and authentication. The PHAR is not committed; download it once:

```
curl.exe -fsSL https://phar.phpunit.de/phpunit-10.phar -o app\tests\phpunit.phar
C:\xampp\php\php.exe app\tests\phpunit.phar --configuration phpunit.xml.dist
```

Tests boot the application with `app/tests/bootstrap.php`, use the seeded database and wrap each test in a transaction that is rolled back in `tearDown()`.

## Future work

Production HTTPS host and user acceptance testing sign-off.
