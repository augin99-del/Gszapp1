-- GSZ 480: Einsatz-Nachweis – Checklisten je Objekt, abgehakte Punkte je Einsatz, Streuprotokoll, Meldungen durch Helfer,
-- versendete Leistungsnachweise je Monat und Kunde. Rein additiv, wiederholbar. Nur über gszMigrate480() ausführen.
CREATE TABLE IF NOT EXISTS checklist_items (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NOT NULL,
 recurring_job_id INT UNSIGNED NULL,
 label VARCHAR(190) NOT NULL,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_checklist_items_property(property_id,active,sort_order),
 CONSTRAINT fk_checklist_items_property FOREIGN KEY(property_id) REFERENCES properties(id) ON DELETE CASCADE,
 CONSTRAINT fk_checklist_items_rule FOREIGN KEY(recurring_job_id) REFERENCES recurring_jobs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS work_log_checks (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 work_log_id BIGINT UNSIGNED NOT NULL,
 item_id INT UNSIGNED NULL,
 label VARCHAR(190) NOT NULL,
 done TINYINT(1) NOT NULL DEFAULT 0,
 checked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_work_log_checks(work_log_id,item_id),
 CONSTRAINT fk_work_log_checks_log FOREIGN KEY(work_log_id) REFERENCES work_logs(id) ON DELETE CASCADE,
 CONSTRAINT fk_work_log_checks_item FOREIGN KEY(item_id) REFERENCES checklist_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS winter_logs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NULL,
 task_id INT UNSIGNED NULL,
 work_log_id BIGINT UNSIGNED NULL,
 worker_id INT UNSIGNED NULL,
 person VARCHAR(120) NOT NULL DEFAULT '',
 day DATE NOT NULL,
 started_at DATETIME NULL,
 finished_at DATETIME NOT NULL,
 cleared TINYINT(1) NOT NULL DEFAULT 0,
 gritted TINYINT(1) NOT NULL DEFAULT 0,
 material VARCHAR(40) NOT NULL DEFAULT '',
 areas VARCHAR(300) NOT NULL DEFAULT '',
 weather VARCHAR(190) NOT NULL DEFAULT '',
 deadline TIME NULL,
 late TINYINT(1) NOT NULL DEFAULT 0,
 note VARCHAR(1000) NOT NULL DEFAULT '',
 admin_id INT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_winter_logs_work_log(work_log_id),
 KEY idx_winter_logs_property(property_id,day),
 CONSTRAINT fk_winter_logs_property FOREIGN KEY(property_id) REFERENCES properties(id) ON DELETE SET NULL,
 CONSTRAINT fk_winter_logs_task FOREIGN KEY(task_id) REFERENCES tasks(id) ON DELETE SET NULL,
 CONSTRAINT fk_winter_logs_work_log FOREIGN KEY(work_log_id) REFERENCES work_logs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS proof_sends (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 period CHAR(7) NOT NULL,
 customer_id INT UNSIGNED NOT NULL,
 draft_ids VARCHAR(120) NOT NULL DEFAULT '',
 properties VARCHAR(500) NOT NULL DEFAULT '',
 auto TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_proof_sends(period,customer_id),
 CONSTRAINT fk_proof_sends_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE defect_reports ADD COLUMN IF NOT EXISTS source VARCHAR(20) NOT NULL DEFAULT 'mieter', ADD COLUMN IF NOT EXISTS worker_id INT UNSIGNED NULL, ADD COLUMN IF NOT EXISTS task_id INT UNSIGNED NULL;
INSERT IGNORE INTO app_migrations(version) VALUES('480_nachweis');
