-- Remove all demo accounts and data; leave only real staff and reference data.
-- Benjamin Katola becomes the bootstrap administrator.

SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM invoices;
DELETE FROM deliveries;
DELETE FROM po_items;
DELETE FROM purchase_orders;
DELETE FROM evaluation_scores;
DELETE FROM evaluations;
DELETE FROM bid_items;
DELETE FROM bids;
DELETE FROM tender_invitations;
DELETE FROM tender_documents;
DELETE FROM tenders;
DELETE FROM budget_commitments;
DELETE FROM approvals;
DELETE FROM request_attachments;
DELETE FROM request_items;
DELETE FROM procurement_requests;
DELETE FROM budgets;
DELETE FROM notifications;
DELETE FROM audit_logs;
DELETE FROM supplier_documents;
DELETE FROM suppliers;
DELETE FROM projects;

-- Demo accounts: old admin/officer/manager/finance/requester/supplier, Ndago and demo PM
DELETE FROM users WHERE id IN (1,2,3,4,5,6,11,12);
DELETE FROM users WHERE email = 'katolab@built-environs.mw';
SET FOREIGN_KEY_CHECKS = 1;

-- Bootstrap administrator: Benjamin Katola sets his own password on first login.
UPDATE users
SET role_id = 1, designation_id = 1, supervisor_id = NULL, active = 1,
    password_hash = '', password_setup_token_hash = NULL, token_expires_at = NULL,
    activated_at = NULL, must_change_password = 0
WHERE id = 20;

-- Real staff are inactive until an administrator issues an activation link.
UPDATE users
SET active = 0, password_hash = '', password_setup_token_hash = NULL,
    token_expires_at = NULL, activated_at = NULL
WHERE id >= 21;

UPDATE users SET failed_logins = 0, locked_until = NULL;
