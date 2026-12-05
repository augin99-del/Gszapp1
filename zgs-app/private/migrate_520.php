<?php
declare(strict_types=1);
/** Schritt 510 → 520: Vertrieb (Hausverwaltungs-Liste, Bewertungsbitte je Vertrag, Preisanpassung, Empfehlungen). Rein additiv und wiederholbar.
 * Bestehende Verträge, die schon länger als 8 Wochen laufen, bekommen keine nachträgliche Bewertungs-Erinnerung (review_skipped). */
function gszMigrate520(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='510_team'")->fetchColumn())throw new RuntimeException('Stand 510 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='520_vertrieb'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v520.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 520 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='520_vertrieb'")->fetchColumn())throw new RuntimeException('Migration 520 unvollständig.');
 if(!$done)$pdo->exec("UPDATE property_contracts SET review_skipped=1 WHERE review_requested_at IS NULL AND starts_on IS NOT NULL AND starts_on<CURDATE()-INTERVAL 8 WEEK");
 return ['already_applied'=>$done];
}
