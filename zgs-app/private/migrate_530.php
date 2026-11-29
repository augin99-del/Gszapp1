<?php
declare(strict_types=1);
/** Schritt 520 → 530: Firma & Risiko (Fristen-Center, AV-Verträge). Rein additiv und wiederholbar. */
function gszMigrate530(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='520_vertrieb'")->fetchColumn())throw new RuntimeException('Stand 520 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='530_firma'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v530.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 530 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='530_firma'")->fetchColumn())throw new RuntimeException('Migration 530 unvollständig.');
 return ['already_applied'=>$done];
}
