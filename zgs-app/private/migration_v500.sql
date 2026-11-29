-- GSZ 500: Schließanlagen je Objekt (Hersteller, Anlagen-Nr., Sicherungskarte), Zylinder, Schlüsselgruppen, Schließplan (wer schließt was),
-- Nachbestellungen mit Berechtigung und Status. Rein additiv, wiederholbar. Nur über gszMigrate500() ausführen.
CREATE TABLE IF NOT EXISTS lock_systems (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NOT NULL,
 manufacturer VARCHAR(60) NOT NULL DEFAULT 'BKS',
 system_name VARCHAR(120) NOT NULL DEFAULT '',
 system_no VARCHAR(80) NOT NULL DEFAULT '',
 card_holder VARCHAR(20) NOT NULL DEFAULT 'hv',
 card_note VARCHAR(190) NOT NULL DEFAULT '',
 notes VARCHAR(2000) NOT NULL DEFAULT '',
 row_version INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_lock_systems_property(property_id),
 CONSTRAINT fk_lock_systems_property FOREIGN KEY(property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS lock_cylinders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 system_id INT UNSIGNED NOT NULL,
 pos_no VARCHAR(20) NOT NULL DEFAULT '',
 door VARCHAR(120) NOT NULL,
 unit_label VARCHAR(60) NOT NULL DEFAULT '',
 cyl_type VARCHAR(20) NOT NULL DEFAULT 'doppel',
 size_a SMALLINT UNSIGNED NULL,
 size_i SMALLINT UNSIGNED NULL,
 notes VARCHAR(500) NOT NULL DEFAULT '',
 active TINYINT(1) NOT NULL DEFAULT 1,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 KEY idx_lock_cylinders_system(system_id,active,sort_order),
 CONSTRAINT fk_lock_cylinders_system FOREIGN KEY(system_id) REFERENCES lock_systems(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS lock_keys (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 system_id INT UNSIGNED NOT NULL,
 key_no VARCHAR(30) NOT NULL,
 label VARCHAR(120) NOT NULL DEFAULT '',
 quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 notes VARCHAR(500) NOT NULL DEFAULT '',
 active TINYINT(1) NOT NULL DEFAULT 1,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 KEY idx_lock_keys_system(system_id,active,sort_order),
 CONSTRAINT fk_lock_keys_system FOREIGN KEY(system_id) REFERENCES lock_systems(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS lock_key_access (
 key_id INT UNSIGNED NOT NULL,
 cylinder_id INT UNSIGNED NOT NULL,
 PRIMARY KEY(key_id,cylinder_id),
 CONSTRAINT fk_lock_key_access_key FOREIGN KEY(key_id) REFERENCES lock_keys(id) ON DELETE CASCADE,
 CONSTRAINT fk_lock_key_access_cyl FOREIGN KEY(cylinder_id) REFERENCES lock_cylinders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS lock_orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 system_id INT UNSIGNED NOT NULL,
 reason VARCHAR(30) NOT NULL DEFAULT 'nachbestellung',
 items_json TEXT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'entwurf',
 ordered_by VARCHAR(190) NOT NULL DEFAULT '',
 order_ref VARCHAR(120) NOT NULL DEFAULT '',
 card_checked TINYINT(1) NOT NULL DEFAULT 0,
 dealer VARCHAR(190) NOT NULL DEFAULT '',
 ordered_on DATE NULL,
 delivered_on DATE NULL,
 handed_on DATE NULL,
 handed_to VARCHAR(190) NOT NULL DEFAULT '',
 offer_id INT UNSIGNED NULL,
 note VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_lock_orders_status(status),
 CONSTRAINT fk_lock_orders_system FOREIGN KEY(system_id) REFERENCES lock_systems(id) ON DELETE CASCADE,
 CONSTRAINT fk_lock_orders_offer FOREIGN KEY(offer_id) REFERENCES offers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO app_migrations(version) VALUES('500_schliessanlagen');
