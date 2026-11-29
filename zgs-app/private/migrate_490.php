<?php
declare(strict_types=1);
/** Schritt 480 → 490: Schlüsseldienst-Ablauf. Rein additiv und wiederholbar. */
function gszMigrate490(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='480_nachweis'")->fetchColumn())throw new RuntimeException('Stand 480 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='490_tueroeffnung'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v490.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 490 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='490_tueroeffnung'")->fetchColumn())throw new RuntimeException('Migration 490 unvollständig.');
 return ['already_applied'=>$done];
}
