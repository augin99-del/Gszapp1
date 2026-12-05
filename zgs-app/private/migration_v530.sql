-- GSZ 530: Firma & Risiko – Fristen-Center (Versicherungen, Fahrzeuge, Leasing, Prüfungen, Gewerbe) mit Dokument,
-- AV-Verträge je Kunde (Versand/Unterschrift). Rein additiv, wiederholbar. Nur über gszMigrate530() ausführen.
CREATE TABLE IF NOT EXISTS company_deadlines (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category ENUM('versicherung','fahrzeug','leasing','pruefung','gewerbe','steuer','vertrag','sonstiges') NOT NULL DEFAULT 'sonstiges',
 title VARCHAR(190) NOT NULL,
 provider VARCHAR(190) NOT NULL DEFAULT '',
 ref_no VARCHAR(120) NOT NULL DEFAULT '',
 due_on DATE NOT NULL,
 repeat_months SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 remind_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,
 amount_cents INT NULL,
 note TEXT NULL,
 file_stored VARCHAR(80) NULL,
 file_name VARCHAR(190) NULL,
 file_mime VARCHAR(60) NULL,
 last_done_on DATE NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 row_version INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_company_deadlines_due(active,due_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS customer_dpa (
 customer_id INT UNSIGNED NOT NULL PRIMARY KEY,
 sent_on DATE NULL,
 signed_on DATE NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 CONSTRAINT fk_customer_dpa FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO app_migrations(version) VALUES('530_firma');
