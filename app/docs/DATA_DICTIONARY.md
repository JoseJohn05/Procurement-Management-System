# Data Dictionary & Form-to-Table Matrix

**System:** Procurement Management System - Built Environs Ltd
**Database:** `ruth_procurement` (MySQL, XAMPP). Schema: `app/database/schema.sql`.

## 1. Table inventory (what each table stores)

| Table | Purpose |
|---|---|
| `roles`, `permissions`, `role_permission` | Role-based access control. Permissions are assigned to roles; users inherit them at login. |
| `departments` | Organisational departments used on requests, budgets and tenders. |
| `users` | Accounts with role, designation, supervisor, project, password hash, one-time activation token fields, active flag and optional profile picture. |
| `suppliers`, `supplier_documents`, `product_categories` | Supplier profiles, tax ID, selected product categories, verification status and uploaded company/certificate/tax documents. |
| `projects` | Construction projects and their assigned project manager. |
| `designations` | Real job titles used to place staff in the company hierarchy. |
| `approval_rules` | Amount thresholds, conditions, blocking/advisory flags and override roles for approval routing. |
| `budgets`, `budget_commitments` | Annual departmental budgets and the amounts reserved by approved requests. |
| `procurement_requests`, `request_items`, `request_attachments` | Requisitions, their line items and optional files. |
| `approvals`, `escalations` | Sequential approval steps, SLA due dates, decisions and escalation history. |
| `tenders`, `tender_documents`, `tender_invitations` | Tender notices, documents and invited suppliers. |
| `bids`, `bid_items` | Sealed supplier bids with price, lead time, items and integrity hash. |
| `evaluation_criteria`, `evaluations`, `evaluation_scores` | Weighted 5 Rs criteria and stored per-criterion evaluation results. |
| `purchase_orders`, `po_items`, `deliveries` | Awards, PO lines and delivery tracking. |
| `invoices` | Supplier invoices against purchase orders and finance verification status. |
| `notifications` | In-app notices; optional SMTP email is sent from the same events. |
| `audit_logs` | Immutable record of state-changing actions. |

Reference tables `roles`, `permissions`, `role_permission`, `departments` and `evaluation_criteria` are seeded; only `role_permission` is editable in the UI (Reports / Users -> Role permissions).

## 2. Form-to-table matrix

GET pages only read data. Login/logout change the session, not the database. Every POST below also validates CSRF and the user's permission.

| Form / route | Action | Tables written (operation) |
|---|---|---|
| `login_post` | Sign in | None - reads `users`, `roles`, `role_permission`, `permissions`; writes `$_SESSION` |
| `supplier_register_post` | Register supplier | `suppliers` INSERT, `users` INSERT (role 6), `supplier_documents` INSERT per file, `notifications` INSERT to staff, `audit_logs` INSERT |
| `supplier_verify_post` | Verify/reject supplier | `suppliers` UPDATE status/verifier, `notifications` INSERT to supplier, `audit_logs` INSERT |
| `request_store` | Submit request | `procurement_requests` INSERT, `request_items` INSERT, `procurement_requests` UPDATE to pending, `approvals` INSERT per step, `notifications` INSERT, `audit_logs` INSERT |
| `request_decision_post` | Approve/reject step | `approvals` UPDATE; on reject: `procurement_requests` UPDATE, `budget_commitments` DELETE, `budgets` UPDATE (subtract); on final approve: `procurement_requests` UPDATE, `budgets` UPDATE (add), `budget_commitments` INSERT; `notifications` INSERT, `audit_logs` INSERT |
| `request_escalate_post` | Escalate step | `approvals` UPDATE (escalated, then reassigned), `escalations` INSERT, `notifications` INSERT, `audit_logs` INSERT |
| `tender_store` | Create tender | `tenders` INSERT, `tender_documents` INSERT per file, `audit_logs` INSERT |
| `tender_publish_post` | Publish/invite | `tenders` UPDATE, `tender_invitations` INSERT per verified supplier, `notifications` INSERT, `audit_logs` INSERT |
| `tender_bid_post` | Submit sealed bid | `bids` INSERT, `bid_items` INSERT, `tender_invitations` UPDATE, `notifications` INSERT to staff, `audit_logs` INSERT |
| `tender_close_post` | Close bidding | `tenders` UPDATE, `audit_logs` INSERT |
| `evaluation_run_post` | Score all bids | `evaluations` INSERT, `evaluation_scores` INSERT per criterion, `bids` UPDATE to evaluated, `audit_logs` INSERT |
| `evaluation_award_post` | Award bid | `evaluations` UPDATE, `bids` UPDATE accepted/rejected, `tenders` UPDATE awarded, `purchase_orders` INSERT, `po_items` INSERT, `deliveries` INSERT, `notifications` INSERT, `audit_logs` INSERT |
| `order_deliver_post` | Update delivery | `deliveries` UPDATE, `purchase_orders` UPDATE when complete, `notifications` INSERT, `audit_logs` INSERT |
| `notification_mark_read_post` | Mark one notice read | `notifications` UPDATE `read_at` |
| `notification_mark_all_post` | Mark all read | `notifications` UPDATE `read_at` for current user |
| `budget_store` | Create budget | `budgets` INSERT, `audit_logs` INSERT |
| `budget_update_post` | Edit budget | `budgets` UPDATE, `audit_logs` INSERT |
| `budget_close_post` | Close budget | `budgets` UPDATE status, `audit_logs` INSERT |
| `user_store` | Create account | `users` INSERT, `audit_logs` INSERT |
| `user_update_post` | Edit account | `users` UPDATE, `audit_logs` INSERT |
| `user_reset_post` | Admin password reset | `users` UPDATE `password_hash`, `audit_logs` INSERT |
| `password_change_post` | Self-service change (from My profile) | `users` UPDATE `password_hash`, `audit_logs` INSERT |
| `profile_update_post` | Edit name/email/phone/picture | `users` UPDATE `name`, `email`, `phone`, `profile_picture`; `audit_logs` INSERT; picture file written to filesystem |
| `profile_picture_remove_post` | Remove picture | `users` UPDATE `profile_picture` to NULL, `audit_logs` INSERT; file deleted from filesystem |
| `role_update_post` | Edit role permissions | `role_permission` DELETE + INSERT for that role, `audit_logs` INSERT |
| `budget_verify_post` | Finance budget verification | `procurement_requests` UPDATE `budget_verified_by/at`, `audit_logs` INSERT |
| `materials_verify_post` | Project manager material verification | `procurement_requests` UPDATE `materials_verified_by/at`, `audit_logs` INSERT |
| `invoice_submit_post` | Supplier submits invoice | `invoices` INSERT, `notifications` INSERT to finance, `audit_logs` INSERT, file stored on disk |
| `invoice_verify_post` | Finance verifies/rejects invoice | `invoices` UPDATE status/verifier/verified_at/note, `notifications` INSERT to supplier, `audit_logs` INSERT |
| `project_store` | Create project | `projects` INSERT, `audit_logs` INSERT |
| `user_setup_link_post` | Issue activation/reset link | `users` UPDATE token hash + expiry, `audit_logs` INSERT |
| `account_setup_post` | Staff choose own password | `users` UPDATE `password_hash`, `activated_at`, clear token, `audit_logs` INSERT; activation confirmation email when SMTP enabled |
| `approval_waive_post` | Waive a blocking step | `approvals` UPDATE status/comment/waiver fields, `audit_logs` INSERT |
| `report_download` | CSV export | None - read-only GET |

## 3. Non-form writers

| Process | Tables written |
|---|---|
| `app/scripts/escalate.php` (scheduled hourly) | `approvals` UPDATE, `escalations` INSERT, `notifications` INSERT, `audit_logs` INSERT |
| `NotificationService::notify()` called by any service | `notifications` INSERT; if SMTP enabled, `MailService` sends email and logs to `app/storage/logs/mail.log` |
| `AuditService::log()` called by controllers | `audit_logs` INSERT |

## 4. File storage (outside the database)

- Supplier documents: `app/storage/uploads/suppliers/{supplier_id}/`
- Tender documents: `app/storage/uploads/tenders/{tender_id}/`
- Profile pictures: `app/storage/uploads/profiles/{user_id}/`
- Invoices: `app/storage/uploads/invoices/{po_id}/`

Database rows in `supplier_documents` and `tender_documents` store the file path and original filename.

## 5. Notes

- `budget_commitments` is never edited by a form directly; it is managed by `BudgetService` during approval/rejection.
- The 48-hour SLA is stored in `approvals.due_at`; escalation is applied by the scheduled script, not by a form.
- Changing role permissions takes effect at the user's next login, because permissions are cached in the session.
