-- Procurement Management System - schema
-- MySQL 8 / MariaDB (XAMPP). Run: mysql -uroot < app/database/schema.sql

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS ai_outputs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS deliveries;
DROP TABLE IF EXISTS po_items;
DROP TABLE IF EXISTS purchase_orders;
DROP TABLE IF EXISTS evaluation_scores;
DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS evaluation_criteria;
DROP TABLE IF EXISTS bid_items;
DROP TABLE IF EXISTS bids;
DROP TABLE IF EXISTS tender_invitations;
DROP TABLE IF EXISTS tender_documents;
DROP TABLE IF EXISTS tenders;
DROP TABLE IF EXISTS budget_commitments;
DROP TABLE IF EXISTS budgets;
DROP TABLE IF EXISTS escalations;
DROP TABLE IF EXISTS approvals;
DROP TABLE IF EXISTS request_attachments;
DROP TABLE IF EXISTS request_items;
DROP TABLE IF EXISTS procurement_requests;
DROP TABLE IF EXISTS supplier_documents;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS role_permission;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE role_permission (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE departments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  designation_id INT UNSIGNED NULL,
  supervisor_id INT UNSIGNED NULL,
  project_id INT UNSIGNED NULL,
  password_setup_token_hash VARCHAR(255) NULL,
  token_expires_at DATETIME NULL,
  activated_at DATETIME NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  failed_logins INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  department_id INT UNSIGNED NULL,
  supplier_id INT UNSIGNED NULL,
  phone VARCHAR(40) NULL,
  profile_picture VARCHAR(500) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id),
  FOREIGN KEY (department_id) REFERENCES departments(id),
  INDEX idx_users_role (role_id),
  INDEX idx_users_supplier (supplier_id)
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(190) NOT NULL,
  registration_no VARCHAR(80) NULL,
  tax_id VARCHAR(80) NULL,
  product_categories TEXT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(40) NULL,
  address TEXT NULL,
  status ENUM('pending','verified','rejected','blacklisted') NOT NULL DEFAULT 'pending',
  verified_by INT UNSIGNED NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (verified_by) REFERENCES users(id),
  INDEX idx_suppliers_status (status)
) ENGINE=InnoDB;

CREATE TABLE supplier_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT UNSIGNED NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  extracted_json JSON NULL,
  status ENUM('uploaded','extracted','verified','rejected') NOT NULL DEFAULT 'uploaded',
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE budgets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id INT UNSIGNED NOT NULL,
  financial_year VARCHAR(20) NOT NULL,
  total_amount DECIMAL(14,2) NOT NULL,
  committed_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  FOREIGN KEY (department_id) REFERENCES departments(id),
  UNIQUE KEY uq_budget (department_id, financial_year)
) ENGINE=InnoDB;

CREATE TABLE budget_commitments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  budget_id INT UNSIGNED NOT NULL,
  request_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (budget_id) REFERENCES budgets(id),
  INDEX idx_commit_request (request_id)
) ENGINE=InnoDB;

CREATE TABLE procurement_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(40) NOT NULL UNIQUE,
  requester_id INT UNSIGNED NOT NULL,
  department_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  status ENUM('draft','submitted','pending_approval','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'draft',
  budget_id INT UNSIGNED NULL,
  project_id INT UNSIGNED NULL,
  category_id INT UNSIGNED NULL,
  contract_related TINYINT(1) NOT NULL DEFAULT 0,
  budget_verified_by INT UNSIGNED NULL,
  budget_verified_at DATETIME NULL,
  materials_verified_by INT UNSIGNED NULL,
  materials_verified_at DATETIME NULL,
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (requester_id) REFERENCES users(id),
  FOREIGN KEY (department_id) REFERENCES departments(id),
  FOREIGN KEY (budget_id) REFERENCES budgets(id),
  INDEX idx_req_status (status), INDEX idx_req_requester (requester_id)
) ENGINE=InnoDB;

CREATE TABLE request_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  quantity DECIMAL(12,2) NOT NULL DEFAULT 1,
  uom VARCHAR(30) NULL,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (request_id) REFERENCES procurement_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE request_attachments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES procurement_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE approvals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rule_id INT UNSIGNED NULL,
  is_advisory TINYINT(1) NOT NULL DEFAULT 0,
  waived_by INT UNSIGNED NULL,
  waived_reason TEXT NULL,
  request_id INT UNSIGNED NOT NULL,
  approver_id INT UNSIGNED NOT NULL,
  step INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('pending','approved','rejected','escalated','noted') NOT NULL DEFAULT 'pending',
  comment TEXT NULL,
  due_at DATETIME NULL,
  acted_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES procurement_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (approver_id) REFERENCES users(id),
  INDEX idx_approval_status (status), INDEX idx_approval_approver (approver_id)
) ENGINE=InnoDB;

CREATE TABLE escalations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  approval_id INT UNSIGNED NOT NULL,
  from_user_id INT UNSIGNED NOT NULL,
  to_user_id INT UNSIGNED NOT NULL,
  reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (approval_id) REFERENCES approvals(id) ON DELETE CASCADE,
  FOREIGN KEY (from_user_id) REFERENCES users(id),
  FOREIGN KEY (to_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE tenders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(40) NOT NULL UNIQUE,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  department_id INT UNSIGNED NOT NULL,
  budget_id INT UNSIGNED NULL,
  opening_at DATETIME NOT NULL,
  closing_at DATETIME NOT NULL,
  status ENUM('draft','published','closed','awarded','cancelled') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id),
  FOREIGN KEY (budget_id) REFERENCES budgets(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX idx_tender_status (status)
) ENGINE=InnoDB;

CREATE TABLE tender_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tender_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  FOREIGN KEY (tender_id) REFERENCES tenders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tender_invitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tender_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  invited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('invited','viewed','bid_submitted') NOT NULL DEFAULT 'invited',
  UNIQUE KEY uq_invitation (tender_id, supplier_id),
  FOREIGN KEY (tender_id) REFERENCES tenders(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB;

CREATE TABLE bids (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tender_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  total_price DECIMAL(14,2) NOT NULL,
  lead_time_days INT UNSIGNED NULL,
  notes TEXT NULL,
  status ENUM('submitted','opened','evaluated','accepted','rejected') NOT NULL DEFAULT 'submitted',
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sealed_hash VARCHAR(128) NULL,
  UNIQUE KEY uq_bid (tender_id, supplier_id),
  FOREIGN KEY (tender_id) REFERENCES tenders(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB;

CREATE TABLE bid_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bid_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  quantity DECIMAL(12,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (bid_id) REFERENCES bids(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE evaluation_criteria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  weight DECIMAL(5,2) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE evaluations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tender_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  bid_id INT UNSIGNED NULL,
  total_score DECIMAL(6,2) NOT NULL,
  rationale TEXT NULL,
  model VARCHAR(80) NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tender_id) REFERENCES tenders(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  FOREIGN KEY (bid_id) REFERENCES bids(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE evaluation_scores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  evaluation_id INT UNSIGNED NOT NULL,
  criterion_id INT UNSIGNED NOT NULL,
  raw_value DECIMAL(14,2) NULL,
  normalised_score DECIMAL(6,2) NOT NULL,
  weighted_score DECIMAL(6,2) NOT NULL,
  FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
  FOREIGN KEY (criterion_id) REFERENCES evaluation_criteria(id)
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(40) NOT NULL UNIQUE,
  request_id INT UNSIGNED NULL,
  tender_id INT UNSIGNED NULL,
  supplier_id INT UNSIGNED NOT NULL,
  total_amount DECIMAL(14,2) NOT NULL,
  status ENUM('issued','acknowledged','completed','cancelled') NOT NULL DEFAULT 'issued',
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by INT UNSIGNED NOT NULL,
  FOREIGN KEY (request_id) REFERENCES procurement_requests(id),
  FOREIGN KEY (tender_id) REFERENCES tenders(id),
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE po_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  quantity DECIMAL(12,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE deliveries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_id INT UNSIGNED NOT NULL,
  received_at DATETIME NULL,
  received_by INT UNSIGNED NULL,
  status ENUM('pending','partial','complete') NOT NULL DEFAULT 'pending',
  note TEXT NULL,
  FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  FOREIGN KEY (received_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(60) NOT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  link VARCHAR(255) NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, read_at)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity VARCHAR(80) NOT NULL,
  entity_id INT UNSIGNED NULL,
  details JSON NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_audit_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE ai_outputs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  type VARCHAR(80) NOT NULL,
  record_type VARCHAR(80) NOT NULL,
  record_id INT UNSIGNED NULL,
  prompt_hash VARCHAR(64) NOT NULL,
  response TEXT NOT NULL,
  model VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_ai_output_lookup (type, record_type, record_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE product_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  description TEXT NULL,
  manager_user_id INT UNSIGNED NULL,
  status ENUM('active','closed') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (manager_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(40) NOT NULL UNIQUE,
  po_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  invoice_no VARCHAR(80) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  file_path VARCHAR(500) NULL,
  original_name VARCHAR(255) NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  verified_by INT UNSIGNED NULL,
  verified_at DATETIME NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE designations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE approval_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  role_id INT UNSIGNED NOT NULL,
  min_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  max_amount DECIMAL(14,2) NULL,
  rule_condition ENUM('all','quantity','project','contract','safety') NOT NULL DEFAULT 'all',
  blocking TINYINT(1) NOT NULL DEFAULT 1,
  override_role_id INT UNSIGNED NULL,
  step_order INT UNSIGNED NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;
