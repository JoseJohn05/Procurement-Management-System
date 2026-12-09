-- Role responsibility updates: project managers, supplier details, budgets and invoices.
-- Safe to run on an existing installation (MariaDB 10.x).

ALTER TABLE suppliers ADD COLUMN IF NOT EXISTS tax_id VARCHAR(80) NULL AFTER registration_no;
ALTER TABLE suppliers ADD COLUMN IF NOT EXISTS product_categories TEXT NULL AFTER tax_id;

ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS project_id INT UNSIGNED NULL AFTER budget_id;
ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS budget_verified_by INT UNSIGNED NULL AFTER project_id;
ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS budget_verified_at DATETIME NULL AFTER budget_verified_by;
ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS materials_verified_by INT UNSIGNED NULL AFTER budget_verified_at;
ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS materials_verified_at DATETIME NULL AFTER materials_verified_by;

CREATE TABLE IF NOT EXISTS product_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  description TEXT NULL,
  manager_user_id INT UNSIGNED NULL,
  status ENUM('active','closed') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (manager_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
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

INSERT IGNORE INTO permissions (id, slug, description) VALUES
 (15,'invoices.verify','Verify supplier invoices');

INSERT IGNORE INTO roles (id, slug, name) VALUES
 (7,'project_manager','Project Manager');
UPDATE roles SET name = 'Budget Officer / Finance' WHERE id = 5;

INSERT IGNORE INTO role_permission (role_id, permission_id) VALUES
 (7,4),(7,6),(7,7),(7,13),(7,14),
 (1,15),(5,15);

INSERT IGNORE INTO product_categories (id, name) VALUES
 (1,'Building materials'),
 (2,'Electrical supplies'),
 (3,'Plumbing and sanitation'),
 (4,'Hardware and tools'),
 (5,'Machinery and equipment'),
 (6,'Furniture and fittings'),
 (7,'IT equipment'),
 (8,'Safety equipment'),
 (9,'Paints and finishes'),
 (10,'Glass and ceramics');

INSERT IGNORE INTO users (id, name, email, password_hash, role_id, department_id, active) VALUES
 (12,'Demo Project Manager','pm@built-environs.mw','$2y$10$dvoN8fU4NPGWcYSxlWlKNOkzCo.oWj/0Ew6R3Mh7DyrVPMFMQcjN.',7,2,1);

INSERT IGNORE INTO projects (id, code, name, description, manager_user_id, status) VALUES
 (1,'BLDY-01','Blantyre Office Extension','Construction project - procurement requirements',12,'active');
