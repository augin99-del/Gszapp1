<?php
declare(strict_types=1);
/** Schritt 500 → 510: Team (Bewerbungen, Einarbeitung, Unterweisungen, Abwesenheit, Bereitschaft). Rein additiv und wiederholbar.
 * Bereits als Anfrage eingegangene Website-Bewerbungen („Anfrageart: Karriere“) werden einmalig als Bewerbung übernommen und aus den Anfragen ausgeblendet. */
function gszMigrate510(PDO $pdo):array {
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='500_schliessanlagen'")->fetchColumn())throw new RuntimeException('Stand 500 erforderlich.');
 $done=(bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='510_team'")->fetchColumn();
 $sql=file_get_contents(__DIR__.'/migration_v510.sql');if($sql===false)throw new RuntimeException('Migrationsdatei 510 fehlt.');$pdo->exec($sql);
 if(!(int)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='510_team'")->fetchColumn())throw new RuntimeException('Migration 510 unvollständig.');
 $moved=0;if(!$done){require_once __DIR__.'/team.php';$moved=gszTeamMoveCareerLeads($pdo);}
 return ['already_applied'=>$done,'applicants_moved'=>$moved];
}
