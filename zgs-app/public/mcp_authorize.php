<?php
declare(strict_types=1);
// Zustimmung des Inhabers: Claude darf Tagesplan und Mail-Betreffs lesen und – abwählbar – Aufgaben/Notizen neu eintragen. Eigene Anmeldung, ohne die laufende Sitzung zu berühren.
require dirname(__DIR__).'/private/web_public.php';require_once dirname(__DIR__).'/private/widget_api.php';date_default_timezone_set('Europe/Berlin');
header('X-Frame-Options: DENY');header('Cache-Control: no-store');header('Content-Type: text/html; charset=utf-8');header('X-Robots-Tag: noindex');header('Strict-Transport-Security: max-age=31536000');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; form-action 'self' https://claude.ai https://claude.com; base-uri 'none'; frame-ancestors 'none'");
$h=static fn(?string $s):string=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$page=static function(string $title,string $body,int $status=200)use($h):never{http_response_code($status);echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><title>'.$h($title).' · GSZ-Zentrale</title><link rel="icon" href="assets/favicon-32.png"><link rel="stylesheet" href="zentrale.css?v=601"></head><body><div class="login"><main class="login-card"><img src="assets/gsz-logo-horizontal.webp" alt="Gebäudeservice Zentrum" width="300" height="88"><h1>'.$h($title).'</h1>'.$body.'</main></div></body></html>';exit;};
$q=$_GET;$error='';
try{$base=gszApiBase();$redirect=gszApiClientCheck($q);}
catch(GszApiError $e){$page('Verbindung nicht möglich','<p>'.$h($e->getMessage()).'</p>',400);}
catch(Throwable $e){$page('Verbindung nicht möglich','<p>Die Adresse der Zentrale ist unklar.</p>',400);}
try{gszApiRequestCheck($q,$base);}catch(GszApiError $e){header('Location: '.gszApiRedirect($redirect,['error'=>$e->oauth],$q,$base),true,303);exit;}
$pdo=gszWebPdo();if(!$pdo)$page('Gerade nicht erreichbar','<p>Bitte später erneut versuchen.</p>',503);
try{$open=gszApiWindowOpen();}catch(Throwable $e){error_log('GSZ widget authorize: '.get_class($e));$page('Gerade nicht erreichbar','<p>Die geschützte Ablage ist nicht lesbar. Bitte Systemstatus prüfen.</p>',503);}
if($open&&($_SERVER['REQUEST_METHOD']??'')==='POST'){
 try{
  $write=($_POST['eintragen']??'')==='1';$bank=($_POST['konto']??'')==='1';$code=gszApiApprove($pdo,$q,$base,is_string($_POST['email']??null)?$_POST['email']:'',is_string($_POST['password']??null)?$_POST['password']:'',(string)($_SERVER['REMOTE_ADDR']??''),null,$write,$bank);
  try{gszAudit($pdo,null,'widget_connected',['client'=>'claude','eintragen'=>$write,'konto'=>$bank]);}catch(Throwable $e){error_log('GSZ_AUDIT_UNAVAILABLE');}
  header('Location: '.gszApiRedirect($redirect,['code'=>$code],$q,$base),true,303);exit;
 }catch(PDOException $e){$error='Datenbank nicht bereit.';}
 catch(RuntimeException $e){$error=str_starts_with($e->getMessage(),'GSZ_')?'Die geschützte Ablage ist nicht beschreibbar.':$e->getMessage();}
 $open=gszApiWindowOpen();
}
if(!$open)$page('Erst freigeben',($error!==''?'<p class="error" role="alert">'.$h($error).'</p>':'').'<p>Öffne in der Zentrale <strong>Einstellungen → Claude-Verbindung</strong> und tippe auf „Verbinden freigeben“. Starte die Verbindung danach in Claude noch einmal.</p>',403);
$askBank=in_array(GSZ_API_SCOPE_BANK,gszApiRequestedScopes($q),true);
$askWrite=in_array(GSZ_API_SCOPE_WRITE,gszApiRequestedScopes($q),true);
$page('Claude verbinden',($error!==''?'<p class="error" role="alert">'.$h($error).'</p>':'')
 .'<p>Claude darf dann <strong>lesen</strong>: den Tagesplan und von ungelesenen Mails Absender, Betreff und Uhrzeit. Mailtexte, Anhänge, Adressen und Finanzen bleiben in der Zentrale.</p>'
 .'<p class="hint">Rückgabe an: <strong>'.$h((string)parse_url($redirect,PHP_URL_HOST)).'</strong>. Nur fortfahren, wenn du die Verbindung gerade selbst in Claude gestartet hast.</p>'
 .'<form method="post"><label>E-Mail-Adresse<input type="email" name="email" autocomplete="username" required></label><label>Zentrale-Passwort<input type="password" name="password" autocomplete="current-password" required></label>'
 .($askWrite?'<label><input type="checkbox" name="eintragen" value="1" checked> <span><strong>Aufgaben und Notizen eintragen</strong><br><span class="hint">Claude darf auf deinen Wunsch neue Aufgaben an einem Tag und Punkte auf der Merkliste anlegen. Claude kann nichts ändern, verschieben, abhaken oder löschen und keine Mails senden. Höchstens 50 am Tag. Ohne Haken darf Claude nur lesen.</span></span></label>':'')
 .($askBank?'<label><input type="checkbox" name="konto" value="1"> <span><strong>Kontoauszüge einreichen</strong><br><span class="hint">Claude darf auf deinen Wunsch den CSV-Export deiner Vermieterkonten hochladen, den du im Chat schickst. Claude sieht dabei keine gespeicherten Umsätze und kann nichts zuordnen, ändern oder löschen.</span></span></label>':'')
 .'<button class="primary">Verbinden</button></form>'
 .'<p class="login-cancel"><a href="'.$h(gszApiRedirect($redirect,['error'=>'access_denied'],$q,$base)).'">Abbrechen</a></p>');
