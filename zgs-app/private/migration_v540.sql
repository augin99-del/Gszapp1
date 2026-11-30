-- GSZ 540: Geo-Grid mit automatischer Messung (DataForSEO Google Maps, Standard-Warteschlange).
-- Rein additiv und wiederholbar. Bestehende Tabellen seo_keywords/seo_runs/seo_points/seo_imports und importierte
-- Messungen bleiben unverändert lesbar (neue Spalten sind NULL-fähig bzw. haben Standardwerte). Nur über gszMigrate540().
CREATE TABLE IF NOT EXISTS seo_settings (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 display_name VARCHAR(190) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 place_id VARCHAR(190) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 cid VARCHAR(64) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 confirmed_at DATETIME NULL,
 monthly_cap INT UNSIGNED NOT NULL DEFAULT 2000,
 search_depth SMALLINT UNSIGNED NOT NULL DEFAULT 20,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO seo_settings(id) VALUES(1);
CREATE TABLE IF NOT EXISTS seo_grids (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) CHARACTER SET utf8mb4 NOT NULL,
 center_lat_e6 INT NOT NULL,
 center_lon_e6 INT NOT NULL,
 points_per_side TINYINT UNSIGNED NOT NULL DEFAULT 7,
 spacing_m SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
 zoom TINYINT UNSIGNED NOT NULL DEFAULT 14,
 rhythm ENUM('weekly','biweekly','monthly','off') NOT NULL DEFAULT 'weekly',
 active TINYINT(1) NOT NULL DEFAULT 1,
 last_scheduled_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE seo_runs
 ADD COLUMN IF NOT EXISTS grid_id INT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS run_status ENUM('angelegt','wartet','vollstaendig','teilweise','fehlgeschlagen') NULL,
 ADD COLUMN IF NOT EXISTS provider VARCHAR(40) CHARACTER SET utf8mb4 NOT NULL DEFAULT 'import',
 ADD COLUMN IF NOT EXISTS query_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS batch_key CHAR(32) CHARACTER SET utf8mb4 NULL,
 ADD COLUMN IF NOT EXISTS schedule_key VARCHAR(64) CHARACTER SET utf8mb4 NULL,
 ADD COLUMN IF NOT EXISTS finished_at DATETIME NULL;
CREATE INDEX IF NOT EXISTS idx_seo_runs_status ON seo_runs(run_status,created_at);
CREATE INDEX IF NOT EXISTS idx_seo_runs_batch ON seo_runs(batch_key);
CREATE UNIQUE INDEX IF NOT EXISTS uq_seo_runs_schedule ON seo_runs(schedule_key,keyword_id);
CREATE TABLE IF NOT EXISTS seo_tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 run_id BIGINT UNSIGNED NOT NULL,
 point_key VARCHAR(64) CHARACTER SET utf8mb4 NOT NULL,
 latitude_e6 INT NOT NULL,
 longitude_e6 INT NOT NULL,
 provider_task_id VARCHAR(64) CHARACTER SET utf8mb4 NULL,
 status ENUM('neu','gesendet','fertig','fehler') NOT NULL DEFAULT 'neu',
 error_text VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_seo_task_point(run_id,point_key),
 UNIQUE KEY uq_seo_task_provider(provider_task_id),
 KEY idx_seo_tasks_status(status,updated_at),
 CONSTRAINT fk_seo_task_run FOREIGN KEY(run_id) REFERENCES seo_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS seo_point_results (
 run_id BIGINT UNSIGNED NOT NULL,
 point_key VARCHAR(64) CHARACTER SET utf8mb4 NOT NULL,
 rank_position SMALLINT UNSIGNED NOT NULL,
 name VARCHAR(190) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 place_id VARCHAR(190) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 cid VARCHAR(64) CHARACTER SET utf8mb4 NOT NULL DEFAULT '',
 rating_value DECIMAL(2,1) NULL,
 rating_votes INT UNSIGNED NULL,
 PRIMARY KEY(run_id,point_key,rank_position),
 KEY idx_seo_results_place(place_id),
 CONSTRAINT fk_seo_results_run FOREIGN KEY(run_id) REFERENCES seo_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS seo_usage (
 month CHAR(7) CHARACTER SET utf8mb4 NOT NULL PRIMARY KEY,
 queries INT UNSIGNED NOT NULL DEFAULT 0,
 cost_micro_usd BIGINT UNSIGNED NOT NULL DEFAULT 0,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO app_migrations(version) VALUES('540_geogrid');
