<?php
declare(strict_types=1);require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/widget_api.php';
$admin=(int)$_SESSION['admin_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();try{$action=(string)($_POST['action']??'');
 if($action==='widget_open'){$q=$pdo->prepare('SELECT email,password_hash FROM admins WHERE id=?');$q->execute([$admin]);$owner=$q->fetch();$ip=(string)($_SERVER['REMOTE_ADDR']??'');
  if(!$owner||!gszLoginAttempt('widget-open:'.$owner['email'],$ip)||!password_verify((string)($_POST['owner_password']??''),$owner['password_hash']))throw new RuntimeException('Dein Zentrale-Passwort stimmt nicht (oder zu viele Versuche – dann 15 Minuten warten).');
  gszLoginAttempt('widget-open:'.$owner['email'],$ip,true);gszApiOpenWindow();gszAudit($pdo,$admin,'widget_window_opened');$_SESSION['app_notice']='Freigegeben für 15 Minuten. Jetzt in Claude verbinden.';}
 elseif($action==='widget_close'){gszApiCloseWindow();$_SESSION['app_notice']='Freigabe beendet.';}
 elseif($action==='widget_revoke'){if(gszApiRevoke((string)($_POST['grant']??'')))gszAudit($pdo,$admin,'widget_revoked');$_SESSION['app_notice']='Verbindung getrennt. Claude kann nichts mehr lesen.';}
 else throw new RuntimeException('Aktion unbekannt.');
 }catch(Throwable $e){$_SESSION['app_error']=$e instanceof PDOException?'Speichern nicht möglich.':(str_starts_with($e->getMessage(),'GSZ_')?'Die geschützte Ablage auf dem Server ist nicht beschreibbar. Bitte Systemstatus öffnen.':$e->getMessage());}redirect('widget.php');}
$now=time();$base=gszApiBase();$state=gszApiEmpty();$broken=false;try{$state=gszApiRead();}catch(Throwable $e){$broken=true;}
$grants=array_filter($state['grants'],fn($g)=>$g['refresh_exp']>$now);$open=$state['pairing_until']>$now;$when=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone(new DateTimeZone('Europe/Berlin'))->format('d.m.Y, H:i').' Uhr';
gszPageStart('iPhone-Widget','Tagesplan und neue Mails auf dem Home-Bildschirm');
if($broken):?><p class="error" role="alert">Die gespeicherten Verbindungen sind nicht lesbar. Claude hat dadurch keinen Zugriff. Bitte Systemstatus öffnen.</p><?php endif?>
<section class="card"><h2><?=$grants?'Mit Claude verbunden':($open?'Bereit zum Verbinden':'Noch nicht verbunden')?></h2>
<p>Claude darf nur lesen: Tagesplan für heute und morgen, dazu Absender, Betreff und Uhrzeit ungelesener Mails. Mailtexte, Anhänge, Adressen und Finanzen werden nicht übertragen.</p>
<?php foreach($grants as $id=>$g):?><form method="post"><?php gszFields('widget_revoke');?><input type="hidden" name="grant" value="<?=e((string)$id)?>"><p>Verbunden seit <?=e($when((int)$g['created']))?><br><span class="muted"><?=$g['last_used']?'Zuletzt gelesen: '.e($when((int)$g['last_used'])):'Noch nicht gelesen'?></span></p><button class="danger">Verbindung trennen</button></form><?php endforeach?></section>
<?php if(parse_url($base,PHP_URL_PATH)):?><p class="error" role="alert">Die Zentrale liegt in einem Unterordner der Domain. Claude findet die Anmeldung nur, wenn sie direkt unter der Domain läuft.</p><?php endif?>
<?php if($open):?><section class="card"><h2>Jetzt in Claude verbinden</h2><p>Freigegeben bis <?=e((new DateTimeImmutable('@'.$state['pairing_until']))->setTimezone(new DateTimeZone('Europe/Berlin'))->format('H:i'))?> Uhr.</p>
<ol><li>In Claude die Einstellungen öffnen und unter „Connectors“ einen eigenen Connector hinzufügen.</li><li>Name: <strong>GSZ-Zentrale</strong></li><li>Diese Adresse eintragen:</li></ol>
<label>Adresse<input type="text" readonly value="<?=e(gszApiResource($base))?>"></label><p class="hint">Danach öffnet sich eine Seite der Zentrale. Dort einmal anmelden und „Verbinden“ tippen.</p>
<form method="post"><?php gszFields('widget_close');?><button>Freigabe beenden</button></form></section>
<?php else:?><details class="card"<?=$grants?'':' open'?>><summary><?=$grants?'Neu verbinden':'Verbinden freigeben'?></summary><p class="hint">Öffnet die Anmeldung für 15 Minuten. Ohne Freigabe kann sich niemand verbinden.</p><form method="post"><?php gszFields('widget_open');?><label>Dein Zentrale-Passwort (Bestätigung)<input type="password" name="owner_password" autocomplete="current-password" required></label><button class="primary">Verbinden freigeben</button></form></details><?php endif?>
<?php gszPageEnd();
