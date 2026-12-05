-- GSZ 490: Schlüsseldienst-Ablauf – Preis am Telefon (Tarif, Anfahrt), Preisbestätigung mit Unterschrift vor Arbeitsbeginn,
-- Berechtigungsprüfung, Quittung per Link, Nachfass-Angebot nur mit Einwilligung. Rein additiv, wiederholbar.
ALTER TABLE lock_jobs
 ADD COLUMN IF NOT EXISTS status VARCHAR(12) NOT NULL DEFAULT 'erledigt',
 ADD COLUMN IF NOT EXISTS tier VARCHAR(12) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS quoted_cents INT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS travel_km SMALLINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS agreed_cents INT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS address VARCHAR(255) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS customer_email VARCHAR(190) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS authorized_by VARCHAR(60) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS auth_note VARCHAR(190) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS signature_name VARCHAR(64) NULL,
 ADD COLUMN IF NOT EXISTS signed_at DATETIME NULL,
 ADD COLUMN IF NOT EXISTS finished_at DATETIME NULL,
 ADD COLUMN IF NOT EXISTS receipt_token CHAR(32) NULL,
 ADD COLUMN IF NOT EXISTS followup_consent TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS followup_on DATE NULL,
 ADD COLUMN IF NOT EXISTS followup_done TINYINT(1) NOT NULL DEFAULT 0;
CREATE INDEX IF NOT EXISTS idx_lock_jobs_status ON lock_jobs(status,job_date);
CREATE UNIQUE INDEX IF NOT EXISTS uq_lock_jobs_receipt ON lock_jobs(receipt_token);
INSERT IGNORE INTO app_migrations(version) VALUES('490_tueroeffnung');
