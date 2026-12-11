-- Seed data for development/demo. Do not use these passwords in production.
SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM audit_logs; DELETE FROM notifications; DELETE FROM invoices; DELETE FROM deliveries; DELETE FROM po_items;
DELETE FROM purchase_orders; DELETE FROM evaluation_scores; DELETE FROM evaluations;
DELETE FROM bid_items; DELETE FROM bids; DELETE FROM tender_invitations; DELETE FROM tender_documents;
DELETE FROM tenders; DELETE FROM budget_commitments; DELETE FROM approvals; DELETE FROM request_attachments;
DELETE FROM request_items; DELETE FROM procurement_requests; DELETE FROM budgets; DELETE FROM supplier_documents;
DELETE FROM users; DELETE FROM projects; DELETE FROM suppliers; DELETE FROM departments; DELETE FROM product_categories; DELETE FROM approval_rules; DELETE FROM designations; DELETE FROM role_permission;
DELETE FROM permissions; DELETE FROM roles; DELETE FROM evaluation_criteria;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO roles (id, slug, name) VALUES
 (1,'admin','System Administrator'),
 (2,'requester','Department Requester'),
 (3,'procurement_officer','Procurement Officer'),
 (4,'procurement_manager','Procurement Manager'),
 (5,'finance_officer','Budget Officer / Finance'),
 (6,'supplier','Supplier'),
 (7,'project_manager','Project Manager'),
 (8,'director','Managing Director'),
 (9,'finance_director','Finance Director'),
 (10,'contracts_manager','Contracts Manager'),
 (11,'quantity_surveyor','Quantity Surveyor'),
 (12,'stores_logistics','Stores & Logistics'),
 (13,'safety_officer','Health & Safety Officer');

INSERT INTO permissions (id, slug, description) VALUES
 (1,'users.manage','Manage users and roles'),
 (2,'suppliers.manage','Manage supplier records'),
 (3,'suppliers.verify','Verify supplier documents'),
 (4,'requests.create','Create procurement requests'),
 (5,'requests.view_own','View own requests'),
 (6,'requests.view_all','View all requests'),
 (7,'requests.approve','Approve or reject requests'),
 (8,'budgets.manage','Manage budgets'),
 (9,'tenders.manage','Manage tenders'),
 (10,'bids.submit','Submit bids'),
 (11,'bids.evaluate','Evaluate bids and suppliers'),
 (12,'po.manage','Issue and track purchase orders'),
 (13,'reports.view','View reports and analytics'),
 (14,'notifications.view','View notifications'),
 (15,'invoices.verify','Verify supplier invoices'),
 (16,'requests.waive','Waive a blocking approval with a reason');

INSERT INTO role_permission (role_id, permission_id) VALUES
 (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),
 (2,4),(2,5),(2,14),
 (3,2),(3,3),(3,6),(3,7),(3,9),(3,11),(3,12),(3,13),(3,14),
 (4,6),(4,7),(4,9),(4,11),(4,13),(4,14),
 (5,6),(5,7),(5,8),(5,13),(5,14),(5,15),
 (6,10),(6,14),
 (7,4),(7,6),(7,7),(7,13),(7,14),
 (8,6),(8,7),(8,13),(8,14),(8,16),
 (9,6),(9,7),(9,8),(9,13),(9,14),(9,15),(9,16),
 (10,6),(10,7),(10,9),(10,11),(10,13),(10,14),
 (11,6),(11,7),(11,13),(11,14),
 (12,12),(12,14),
 (13,6),(13,7),(13,13),(13,14);

INSERT INTO departments (id, code, name) VALUES
 (1,'PROC','Procurement'),
 (2,'BUILD','Building Works'),
 (3,'CIVIL','Civil Works'),
 (4,'ELEC','Electrical'),
 (5,'MECH','Mechanical'),
 (6,'FIN','Finance');

INSERT INTO evaluation_criteria (id, slug, name, description, weight, sort_order) VALUES
 (1,'right_quality','Right Quality','Conformance to required specifications and past quality record',25.00,1),
 (2,'right_price','Right Price','Competitiveness of the bid price against budget and market rates',25.00,2),
 (3,'right_place','Right Place','Delivery location capability and proximity',10.00,3),
 (4,'right_time','Right Time','Lead time and on-time delivery record',20.00,4),
 (5,'right_product','Right Product','Correct product fit for the requisition',10.00,5),
 (6,'compliance','Compliance','Valid registration, documents and tender requirements',10.00,6);

INSERT INTO product_categories (id, name) VALUES
 (1,'Building materials'),(2,'Electrical supplies'),(3,'Plumbing and sanitation'),
 (4,'Hardware and tools'),(5,'Machinery and equipment'),(6,'Furniture and fittings'),
 (7,'IT equipment'),(8,'Safety equipment'),(9,'Paints and finishes'),(10,'Glass and ceramics');

INSERT INTO designations (id, slug, name) VALUES
 (1,'managing_director','Managing Director'),(2,'finance_director','Finance Director'),
 (3,'contracts_manager','Contracts Manager'),(4,'projects_manager','Projects Manager'),
 (5,'quantity_surveyor','Quantity Surveyor'),(6,'procurement','Procurement'),
 (7,'site_engineer','Site Engineer'),(8,'site_manager','Site Manager'),
 (9,'site_quantity_surveyor','Site Quantity Surveyor'),(10,'stores_clerk','Stores Clerk'),
 (11,'safety_officer','Health & Safety Officer'),(12,'head_foreman','Head Foreman'),
 (13,'foreman','Foreman'),(14,'accountant','Accountant'),(15,'assistant_accountant','Assistant Accountant');


INSERT INTO users (id, name, email, password_hash, role_id, designation_id, supervisor_id, active) VALUES
 (20,'Benjamin Katola','benjamin.katola@built-environs.mw','',1,1,NULL,1),
 (21,'Angela Katola','angela.katola@built-environs.mw','',9,2,20,0),
 (22,'Robert Mtambo','robert.mtambo@built-environs.mw','',10,3,20,0),
 (23,'Christian Mandalasi','christian.mandalasi@built-environs.mw','',7,4,20,0),
 (24,'Franco Kharjwa','franco.kharjwa@built-environs.mw','',11,5,22,0),
 (25,'Madalitso Kalumo','madalitso.kalumo@built-environs.mw','',11,5,22,0),
 (26,'Crispin Changwera','crispin.changwera@built-environs.mw','',3,6,22,0),
 (27,'Blessing Huwa','blessing.huwa@built-environs.mw','',2,7,23,0),
 (28,'Golden Ashani','golden.ashani@built-environs.mw','',2,8,23,0),
 (29,'Felix Msija','felix.msija@built-environs.mw','',2,8,23,0),
 (30,'Francis Saena','francis.saena@built-environs.mw','',11,9,23,0),
 (31,'Isaac Chayaluka','isaac.chayaluka@built-environs.mw','',12,10,26,0),
 (32,'Leah Govati','leah.govati@built-environs.mw','',2,7,23,0),
 (33,'Tapwa Ndeule','tapwa.ndeule@built-environs.mw','',2,7,23,0),
 (34,'Thokozani Kamuphamwi','thokozani.kamuphamwi@built-environs.mw','',13,11,23,0),
 (35,'John Mwethwa','john.mwethwa@built-environs.mw','',2,12,28,0),
 (36,'Isaac Kadzanja','isaac.kadzanja@built-environs.mw','',2,12,32,0),
 (37,'Dominic Kampira','dominic.kampira@built-environs.mw','',2,12,33,0),
 (38,'Madalitso Bikmu','madalitso.bikmu@built-environs.mw','',2,13,35,0),
 (39,'Alexander Saiti','alexander.saiti@built-environs.mw','',2,13,35,0),
 (40,'Geoffrey Idussu','geoffrey.idussu@built-environs.mw','',2,13,35,0),
 (41,'Isaac Amos','isaac.amos@built-environs.mw','',2,13,36,0),
 (42,'William Mphamba','william.mphamba@built-environs.mw','',2,13,36,0),
 (43,'Noah Makina','noah.makina@built-environs.mw','',2,13,37,0),
 (44,'Douglos White','douglos.white@built-environs.mw','',2,13,37,0),
 (45,'Elsa Muthalunu','elsa.muthalunu@built-environs.mw','',5,15,4,0),
 (46,'Limas Kimanga','limas.kimanga@built-environs.mw','',5,15,4,0);

INSERT INTO approval_rules (id, slug, role_id, min_amount, max_amount, rule_condition, blocking, override_role_id, step_order) VALUES
 (1,'quantity_verification',11,0,NULL,'quantity',1,8,1),
 (2,'project_manager',7,0,NULL,'project',1,8,2),
 (3,'procurement_officer',3,250000,NULL,'all',1,8,3),
 (4,'accountant_budget',5,1000000,NULL,'all',1,9,4),
 (5,'contracts_manager_major',10,1000000,NULL,'contract',1,8,5),
 (6,'finance_director',9,5000000,NULL,'all',1,8,6),
 (7,'safety_review',13,0,NULL,'safety',1,8,7),
 (8,'managing_director',8,10000000,NULL,'all',1,8,8),
 (9,'contracts_manager_minor',10,0,999999,'contract',0,NULL,5);
