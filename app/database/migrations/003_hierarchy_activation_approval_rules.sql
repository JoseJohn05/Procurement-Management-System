-- Company hierarchy, authentic account activation and rule-based approvals.
-- Safe to re-run on MariaDB 10.x.

ALTER TABLE users ADD COLUMN IF NOT EXISTS designation_id INT UNSIGNED NULL AFTER role_id;
ALTER TABLE users ADD COLUMN IF NOT EXISTS supervisor_id INT UNSIGNED NULL AFTER designation_id;
ALTER TABLE users ADD COLUMN IF NOT EXISTS project_id INT UNSIGNED NULL AFTER supervisor_id;
ALTER TABLE users ADD COLUMN IF NOT EXISTS password_setup_token_hash VARCHAR(255) NULL AFTER password_hash;
ALTER TABLE users ADD COLUMN IF NOT EXISTS token_expires_at DATETIME NULL AFTER password_setup_token_hash;
ALTER TABLE users ADD COLUMN IF NOT EXISTS activated_at DATETIME NULL AFTER token_expires_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER activated_at;

ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS category_id INT UNSIGNED NULL AFTER project_id;
ALTER TABLE procurement_requests ADD COLUMN IF NOT EXISTS contract_related TINYINT(1) NOT NULL DEFAULT 0 AFTER category_id;

ALTER TABLE approvals ADD COLUMN IF NOT EXISTS rule_id INT UNSIGNED NULL AFTER id;
ALTER TABLE approvals ADD COLUMN IF NOT EXISTS is_advisory TINYINT(1) NOT NULL DEFAULT 0 AFTER rule_id;
ALTER TABLE approvals ADD COLUMN IF NOT EXISTS waived_by INT UNSIGNED NULL AFTER is_advisory;
ALTER TABLE approvals ADD COLUMN IF NOT EXISTS waived_reason TEXT NULL AFTER waived_by;
ALTER TABLE approvals MODIFY COLUMN status ENUM('pending','approved','rejected','escalated','noted') NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS designations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS approval_rules (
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

INSERT IGNORE INTO permissions (id, slug, description) VALUES
 (16,'requests.waive','Waive a blocking approval with a reason');

INSERT IGNORE INTO roles (id, slug, name) VALUES
 (8,'director','Managing Director'),
 (9,'finance_director','Finance Director'),
 (10,'contracts_manager','Contracts Manager'),
 (11,'quantity_surveyor','Quantity Surveyor'),
 (12,'stores_logistics','Stores & Logistics'),
 (13,'safety_officer','Health & Safety Officer');

INSERT IGNORE INTO role_permission (role_id, permission_id) VALUES
 (1,16),
 (8,6),(8,7),(8,13),(8,14),(8,16),
 (9,6),(9,7),(9,8),(9,13),(9,14),(9,15),(9,16),
 (10,6),(10,7),(10,9),(10,11),(10,13),(10,14),
 (11,6),(11,7),(11,13),(11,14),
 (12,12),(12,14),
 (13,6),(13,7),(13,13),(13,14);

INSERT IGNORE INTO designations (id, slug, name) VALUES
 (1,'managing_director','Managing Director'),
 (2,'finance_director','Finance Director'),
 (3,'contracts_manager','Contracts Manager'),
 (4,'projects_manager','Projects Manager'),
 (5,'quantity_surveyor','Quantity Surveyor'),
 (6,'procurement','Procurement'),
 (7,'site_engineer','Site Engineer'),
 (8,'site_manager','Site Manager'),
 (9,'site_quantity_surveyor','Site Quantity Surveyor'),
 (10,'stores_clerk','Stores Clerk'),
 (11,'safety_officer','Health & Safety Officer'),
 (12,'head_foreman','Head Foreman'),
 (13,'foreman','Foreman'),
 (14,'accountant','Accountant'),
 (15,'assistant_accountant','Assistant Accountant');

UPDATE users SET designation_id = 14, supervisor_id = 21 WHERE id = 4;
UPDATE users SET designation_id = 4, supervisor_id = 20 WHERE id = 12;

-- Real staff accounts. password_hash is empty until each person activates their account.
INSERT IGNORE INTO users (id, name, email, password_hash, role_id, designation_id, supervisor_id, active) VALUES
 (20,'Benjamin Katola','benjamin.katola@built-environs.mw','',8,1,NULL,1),
 (21,'Angela Katola','angela.katola@built-environs.mw','',9,2,20,1),
 (22,'Robert Mtambo','robert.mtambo@built-environs.mw','',10,3,20,1),
 (23,'Christian Mandalasi','christian.mandalasi@built-environs.mw','',7,4,20,1),
 (24,'Franco Kharjwa','franco.kharjwa@built-environs.mw','',11,5,22,1),
 (25,'Madalitso Kalumo','madalitso.kalumo@built-environs.mw','',11,5,22,1),
 (26,'Crispin Changwera','crispin.changwera@built-environs.mw','',3,6,22,1),
 (27,'Blessing Huwa','blessing.huwa@built-environs.mw','',2,7,23,1),
 (28,'Golden Ashani','golden.ashani@built-environs.mw','',2,8,23,1),
 (29,'Felix Msija','felix.msija@built-environs.mw','',2,8,23,1),
 (30,'Francis Saena','francis.saena@built-environs.mw','',11,9,23,1),
 (31,'Isaac Chayaluka','isaac.chayaluka@built-environs.mw','',12,10,26,1),
 (32,'Leah Govati','leah.govati@built-environs.mw','',2,7,23,1),
 (33,'Tapwa Ndeule','tapwa.ndeule@built-environs.mw','',2,7,23,1),
 (34,'Thokozani Kamuphamwi','thokozani.kamuphamwi@built-environs.mw','',13,11,23,1),
 (35,'John Mwethwa','john.mwethwa@built-environs.mw','',2,12,28,1),
 (36,'Isaac Kadzanja','isaac.kadzanja@built-environs.mw','',2,12,32,1),
 (37,'Dominic Kampira','dominic.kampira@built-environs.mw','',2,12,33,1),
 (38,'Madalitso Bikmu','madalitso.bikmu@built-environs.mw','',2,13,35,1),
 (39,'Alexander Saiti','alexander.saiti@built-environs.mw','',2,13,35,1),
 (40,'Geoffrey Idussu','geoffrey.idussu@built-environs.mw','',2,13,35,1),
 (41,'Isaac Amos','isaac.amos@built-environs.mw','',2,13,36,1),
 (42,'William Mphamba','william.mphamba@built-environs.mw','',2,13,36,1),
 (43,'Noah Makina','noah.makina@built-environs.mw','',2,13,37,1),
 (44,'Douglos White','douglos.white@built-environs.mw','',2,13,37,1),
 (45,'Elsa Muthalunu','elsa.muthalunu@built-environs.mw','',5,15,4,1),
 (46,'Limas Kimanga','limas.kimanga@built-environs.mw','',5,15,4,1);

UPDATE projects SET manager_user_id = 12 WHERE id = 1;

INSERT IGNORE INTO approval_rules (id, slug, role_id, min_amount, max_amount, rule_condition, blocking, override_role_id, step_order) VALUES
 (1,'quantity_verification',11,0,NULL,'quantity',1,8,1),
 (2,'project_manager',7,0,NULL,'project',1,8,2),
 (3,'procurement_officer',3,250000,NULL,'all',1,8,3),
 (4,'accountant_budget',5,1000000,NULL,'all',1,9,4),
 (5,'contracts_manager_major',10,1000000,NULL,'contract',1,8,5),
 (6,'finance_director',9,5000000,NULL,'all',1,8,6),
 (7,'safety_review',13,0,NULL,'safety',1,8,7),
 (8,'managing_director',8,10000000,NULL,'all',1,8,8),
 (9,'contracts_manager_minor',10,0,999999,'contract',0,NULL,5);
