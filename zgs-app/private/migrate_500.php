<?php
declare(strict_types=1);
/** Schritt 490 → 500: Schließanlagen, Nachbestellungen, Mieterwechsel. Rein additiv und wiederholbar. */
function gszMigrate500(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='490_tueroeffnung'")->fetchColumn())throw new RuntimeException('Stand 490 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='500_schliessanlagen'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v500.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 500 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='500_schliessanlagen'")->fetchColumn())throw new RuntimeException('Migration 500 unvollständig.');
 return ['already_applied'=>$done];
}
