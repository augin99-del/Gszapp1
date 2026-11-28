-- GSZ 470: Abrechnungsliste – Haken „in Lexware erstellt“ je Monat und Posten. Rechnungen selbst entstehen in Lexware.
-- Rein additiv, wiederholbar. Nur über gszMigrate470() ausführen.
CREATE TABLE IF NOT EXISTS billing_marks (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 period CHAR(7) NOT NULL,
 item_key VARCHAR(60) NOT NULL,
 amount_cents BIGINT NULL,
 label VARCHAR(255) NOT NULL DEFAULT '',
 admin_id INT UNSIGNED NULL,
 done_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_billing_marks(period,item_key),
 KEY idx_billing_marks_key(item_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO app_migrations(version) VALUES('470_abrechnung');
