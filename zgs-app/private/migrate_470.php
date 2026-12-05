<?php
declare(strict_types=1);
/** Schritt 460 → 470: Abrechnungsliste (Haken je Monat). Rein additiv und wiederholbar. */
function gszMigrate470(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='460_angebote'")->fetchColumn())throw new RuntimeException('Stand 460 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='470_abrechnung'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v470.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 470 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='470_abrechnung'")->fetchColumn())throw new RuntimeException('Migration 470 unvollständig.');
 return ['already_applied'=>$done];
}
