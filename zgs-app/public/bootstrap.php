<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/private/http_security.php';
// Statt weißer Seite: schwere PHP-Fehler (z. B. unvollständig hochgeladene Dateien) als kurze Meldung zeigen – nur Dateiname und Zeile, keine Inhalte.
register_shutdown_function(static function():void{$x=error_get_last();if(!$x||!($x['type']&(E_ERROR|E_PARSE|E_CORE_ERROR|E_COMPILE_ERROR)))return;if(!headers_sent())http_response_code(500);$w=basename((string)$x['file']).':'.(int)$x['line'];$k=str_contains((string)$x['message'],'undefined function')||str_contains((string)$x['message'],'Failed opening')||str_contains((string)$x['message'],'redeclare')||str_contains((string)$x['message'],'not found');echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GSZ-Zentrale: Fehler</title><div style="font:16px/1.5 system-ui,sans-serif;max-width:560px;margin:40px auto;padding:0 16px"><h1 style="font-size:22px">Die Seite konnte nicht geladen werden</h1><p>'.($k?'Wahrscheinlich sind die Programmdateien nicht vollständig hochgeladen. Bitte warten, bis Cyberduck fertig ist, und das komplette Paket (private und public) erneut hochladen.':'Ein interner Fehler ist aufgetreten.').'</p><p style="color:#666">Diagnose: GSZ_FATAL · '.htmlspecialchars($w,ENT_QUOTES,'UTF-8').'</p></div></html>';});
require_once dirname(__DIR__).'/private/config_loader.php';
try {
 $config=gszLoadConfig();
 if(filter_var($config['maintenance']??false,FILTER_VALIDATE_BOOLEAN)){http_response_code(503);exit('Wartungsmodus. Bitte später erneut versuchen.');}
 $pdo=gszConnectDatabase($config);
} catch (Throwable $e) { http_response_code(503);$problem=gszSafeError($e);echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GSZ Einrichtung erforderlich</title><link rel="stylesheet" href="zentrale.css"><main class="content"><section class="card"><h1>GSZ-Zentrale starten</h1><p>'.htmlspecialchars($problem['message'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</p><p>Diagnose: '.htmlspecialchars($problem['code'],ENT_QUOTES,'UTF-8').'</p><p><a href="setup.php">Geschützte Einrichtung / Verbindung prüfen</a></p><p>Keine Zugangsdaten im Chat oder in öffentlichen Diagnose-Dateien eingeben. Anleitung: START-HIER.md aus dem Installationspaket.</p></section></main></html>';exit; }
require_once dirname(__DIR__).'/private/platform.php';
if(!empty($_SESSION['admin_id'])){
 $now=time();$idle=max(300,min(28800,(int)($config['session_idle_seconds']??1800)));
 if(gszSessionExpired($_SESSION,$now,$idle)){$_SESSION=[];session_regenerate_id(true);}
 else {$_SESSION['last_activity']=$now;$_SESSION['login_at']??=$now;}
}
require_once dirname(__DIR__).'/private/platform.php';
if(filter_var($config['audit_enabled']??true,FILTER_VALIDATE_BOOLEAN))gszRegisterRequestAudit($pdo);
function e(?string $s): string {return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
function csrf(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function checkCsrf(): void { if(!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) {http_response_code(403);exit('Ungueltige Anfrage.');} }
function redirect(string $url='index.php'): never {header('Location: '.$url, true, 303);exit;}

// After uploading a new package over an older database: owner pages lead to the guided update first.
if(!empty($_SESSION['admin_id'])&&!in_array(basename($_SERVER['SCRIPT_NAME']??''),['update.php','backup_download.php','index.php','setup.php'],true)){require_once dirname(__DIR__).'/private/web_update.php';if(!gszSchemaCurrent($pdo))redirect('update.php');}
// Shared frame for authenticated HTML pages only; exports keep their exact bytes.
if(!empty($_SESSION['admin_id'])){
 require_once dirname(__DIR__).'/private/layout.php';$page=basename($_SERVER['SCRIPT_NAME']??'');
 $htmlPages=['index.php','einrichtung.php','hilfe.php','firma.php','vertrieb.php','interessent.php','steuerung.php','team.php','mitarbeiter.php','bewerbung.php','objects.php','more.php','planner.php','recurring.php','customers.php','property.php','appointments.php','task.php','object_import.php','workers.php','worklogs.php','worklog_photos.php','mail.php','compose.php','documents.php','estate.php','estate_bank.php','estate_settlements.php','route.php','waste.php','waste_setup.php','settings.php','widget.php','connections.php','system_check.php','seo.php','update.php','notes.php','projects.php','project.php','leads.php','website.php','meldungen.php','einsaetze.php','haeuser.php','benachrichtigungen.php','suche.php','immobilien.php','haus.php','jahresuebersicht.php','vertraege.php','vertrag.php','sicherung.php','angebote.php','angebot.php','schluessel.php','abrechnung.php','streuprotokoll.php','leistungsnachweis.php','tuer.php','schliessanlage.php'];
 if(in_array($page,$htmlPages,true)){$layoutCsrf=csrf();gszLayoutPdo($pdo);ob_start(static fn(string $html):string=>empty($_SESSION['admin_id'])?$html:gszLayoutDocument($html,$page,$layoutCsrf));}
}
