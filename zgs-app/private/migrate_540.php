<?php
declare(strict_types=1);
/** Schritt 530 → 540: Geo-Grid mit automatischer Messung (DataForSEO). Rein additiv und wiederholbar. */
function gszMigrate540(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='530_firma'")->fetchColumn())throw new RuntimeException('Stand 530 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='540_geogrid'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v540.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 540 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='540_geogrid'")->fetchColumn())throw new RuntimeException('Migration 540 unvollständig.');
 return ['already_applied'=>$done];
}
