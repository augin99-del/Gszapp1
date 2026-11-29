<?php
declare(strict_types=1);
/** Schritt 470 → 480: Einsatz-Nachweis (Checklisten, Streuprotokoll, Helfer-Meldungen, Leistungsnachweise). Rein additiv und wiederholbar. */
function gszMigrate480(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='470_abrechnung'")->fetchColumn())throw new RuntimeException('Stand 470 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='480_nachweis'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v480.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 480 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='480_nachweis'")->fetchColumn())throw new RuntimeException('Migration 480 unvollständig.');
 return ['already_applied'=>$done];
}
