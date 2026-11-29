-- GSZ 520: Vertrieb – Hausverwaltungs-Liste mit Wiedervorlage und Verlauf, Bewertungsbitte je Vertrag, Preisanpassungs-Läufe,
-- Empfehlungen. Rein additiv, wiederholbar. Nur über gszMigrate520() ausführen.
CREATE TABLE IF NOT EXISTS prospects (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 kind ENUM('hv','eigentuemer','gewerbe','sonstiges') NOT NULL DEFAULT 'hv',
 name VARCHAR(190) NOT NULL,
 contact_name VARCHAR(190) NOT NULL DEFAULT '',
 phone VARCHAR(80) NOT NULL DEFAULT '',
 email VARCHAR(190) NOT NULL DEFAULT '',
 address VARCHAR(255) NOT NULL DEFAULT '',
 place VARCHAR(120) NOT NULL DEFAULT '',
 units INT UNSIGNED NULL,
 status ENUM('neu','kontaktiert','gespraech','angebot','kunde','kein_interesse') NOT NULL DEFAULT 'neu',
 next_on DATE NULL,
 last_contact_on DATE NULL,
 customer_id INT UNSIGNED NULL,
 offer_id INT UNSIGNED NULL,
 source VARCHAR(120) NOT NULL DEFAULT '',
 note TEXT NULL,
 row_version INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_prospects_due(status,next_on),
 CONSTRAINT fk_prospects_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
 CONSTRAINT fk_prospects_offer FOREIGN KEY(offer_id) REFERENCES offers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS prospect_events (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 prospect_id INT UNSIGNED NOT NULL,
 kind ENUM('anruf','mail','besuch','notiz','status') NOT NULL DEFAULT 'notiz',
 text VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_prospect_events(prospect_id,created_at),
 CONSTRAINT fk_prospect_events FOREIGN KEY(prospect_id) REFERENCES prospects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS referrals (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 referrer_name VARCHAR(190) NOT NULL,
 referrer_phone VARCHAR(80) NOT NULL DEFAULT '',
 referrer_customer_id INT UNSIGNED NULL,
 referred_name VARCHAR(190) NOT NULL DEFAULT '',
 lead_id INT UNSIGNED NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 thanked_on DATE NULL,
 thanks_kind VARCHAR(60) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_referrals_lead(lead_id),
 KEY idx_referrals_thanked(thanked_on),
 CONSTRAINT fk_referrals_customer FOREIGN KEY(referrer_customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS price_runs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 effective_on DATE NOT NULL,
 percent_bp INT NOT NULL,
 reason TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 applied_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS price_changes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 run_id INT UNSIGNED NOT NULL,
 contract_id INT UNSIGNED NOT NULL,
 old_cents INT NOT NULL,
 new_cents INT NOT NULL,
 draft_id BIGINT UNSIGNED NULL,
 sent_on DATE NULL,
 skipped TINYINT(1) NOT NULL DEFAULT 0,
 applied_at DATETIME NULL,
 UNIQUE KEY uq_price_changes(run_id,contract_id),
 CONSTRAINT fk_price_changes_run FOREIGN KEY(run_id) REFERENCES price_runs(id) ON DELETE CASCADE,
 CONSTRAINT fk_price_changes_contract FOREIGN KEY(contract_id) REFERENCES property_contracts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE property_contracts ADD COLUMN IF NOT EXISTS review_requested_at DATETIME NULL, ADD COLUMN IF NOT EXISTS review_skipped TINYINT(1) NOT NULL DEFAULT 0;
INSERT IGNORE INTO app_migrations(version) VALUES('520_vertrieb');
