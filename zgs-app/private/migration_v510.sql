-- GSZ 510: Team – Bewerbungen, Einarbeitung (Liste + Objekt-Einweisungen), Unterweisungen mit Wiederholung, Abwesenheiten,
-- Bereitschaftsplan, Objektinfos für Helfer. Rein additiv, wiederholbar. Nur über gszMigrate510() ausführen.
CREATE TABLE IF NOT EXISTS applicants (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 status ENUM('neu','kontaktiert','probetag','eingestellt','abgesagt') NOT NULL DEFAULT 'neu',
 source ENUM('website','telefon','empfehlung','sonstiges') NOT NULL DEFAULT 'website',
 role VARCHAR(120) NOT NULL DEFAULT '',
 name VARCHAR(190) NOT NULL,
 phone VARCHAR(80) NOT NULL DEFAULT '',
 email VARCHAR(190) NOT NULL DEFAULT '',
 place VARCHAR(190) NOT NULL DEFAULT '',
 message TEXT NULL,
 callback_on DATE NULL,
 trial_at DATETIME NULL,
 trial_appointment_id INT UNSIGNED NULL,
 note TEXT NULL,
 worker_id INT UNSIGNED NULL,
 lead_id INT UNSIGNED NULL,
 mail_message_id BIGINT UNSIGNED NULL,
 decided_at DATETIME NULL,
 row_version INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_applicants_mail(mail_message_id),
 UNIQUE KEY uq_applicants_lead(lead_id),
 KEY idx_applicants_status(status,callback_on),
 CONSTRAINT fk_applicants_worker FOREIGN KEY(worker_id) REFERENCES operations_workers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS worker_onboarding (
 worker_id INT UNSIGNED NOT NULL,
 item_key VARCHAR(40) NOT NULL,
 done_on DATE NOT NULL,
 PRIMARY KEY(worker_id,item_key),
 CONSTRAINT fk_worker_onboarding_worker FOREIGN KEY(worker_id) REFERENCES operations_workers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS worker_property_intro (
 worker_id INT UNSIGNED NOT NULL,
 property_id INT UNSIGNED NOT NULL,
 done_on DATE NOT NULL,
 PRIMARY KEY(worker_id,property_id),
 CONSTRAINT fk_wpi_worker FOREIGN KEY(worker_id) REFERENCES operations_workers(id) ON DELETE CASCADE,
 CONSTRAINT fk_wpi_property FOREIGN KEY(property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS worker_trainings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 worker_id INT UNSIGNED NOT NULL,
 topic VARCHAR(40) NOT NULL,
 done_on DATE NOT NULL,
 next_on DATE NULL,
 trainer VARCHAR(120) NOT NULL DEFAULT '',
 note VARCHAR(500) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_worker_trainings(worker_id,topic,done_on),
 CONSTRAINT fk_worker_trainings_worker FOREIGN KEY(worker_id) REFERENCES operations_workers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS worker_absences (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 worker_id INT UNSIGNED NOT NULL,
 kind ENUM('urlaub','krank','sonstiges') NOT NULL DEFAULT 'urlaub',
 from_date DATE NOT NULL,
 to_date DATE NOT NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_worker_absences(worker_id,from_date,to_date),
 CONSTRAINT fk_worker_absences_worker FOREIGN KEY(worker_id) REFERENCES operations_workers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS oncall_shifts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 worker_id INT UNSIGNED NULL,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_oncall(starts_at,ends_at),
 CONSTRAINT fk_oncall_worker FOREIGN KEY(worker_id) REFERENCES operations_workers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE properties ADD COLUMN IF NOT EXISTS worker_info TEXT NULL;
INSERT IGNORE INTO app_migrations(version) VALUES('510_team');
