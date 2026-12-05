<?php
declare(strict_types=1);
// Helfer-App: eigener Zugang je Mitarbeiter. Nur eigene, zugeteilte Aufgaben; Start/Fertig und Vorher-/Nachher-Fotos. Kein GPS.
require __DIR__.'/bootstrap.php';
require_once dirname(__DIR__).'/private/worker_app.php';require_once dirname(__DIR__).'/private/proof.php';
if(!gszServiceReady($pdo)){http_response_code(503);exit('Die Helfer-App ist nach dem nächsten Update verfügbar.');}
$now=time();$wid=(int)($_SESSION['worker_id']??0);
if($wid&&(($now-(int)($_SESSION['worker_seen']??0))>12*3600||!gszWorkerActive($pdo,$wid))){unset($_SESSION['worker_id'],$_SESSION['worker_seen']);$wid=0;}
if($wid)$_SESSION['worker_seen']=$now;
$flash=fn(string $m,bool $err=false)=>$_SESSION[$err?'worker_error':'worker_notice']=$m;$proof=gszProofReady($pdo);
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();$a=(string)($_POST['action']??'');
 try{
  if($a==='login'){$id=gszWorkerLogin($pdo,(string)($_POST['login']??''),(string)($_POST['password']??''));if(!$id){usleep(400000);throw new RuntimeException('Benutzername oder Passwort stimmt nicht.');}session_regenerate_id(true);$_SESSION['worker_id']=$id;$_SESSION['worker_seen']=$now;}
  elseif($a==='logout'){unset($_SESSION['worker_id'],$_SESSION['worker_seen']);session_regenerate_id(true);}
  elseif(!$wid)throw new RuntimeException('Bitte zuerst anmelden.');
  elseif($a==='start'){gszWorkerStart($pdo,$wid,(int)($_POST['task']??0));$flash('Gestartet. Denk an das Vorher-Foto.');}
  elseif($a==='photo'){if(!isset($_FILES['photo'])||($_FILES['photo']['error']??4)===UPLOAD_ERR_NO_FILE)throw new RuntimeException('Bitte ein Foto auswählen.');gszWorkerPhoto($pdo,$wid,(int)($_POST['log']??0),(string)($_POST['label']??''),$_FILES['photo']);$flash('Foto gespeichert.');}
  elseif($a==='check'&&$proof){gszWorkerCheck($pdo,$wid,(int)($_POST['log']??0),(int)($_POST['item']??0),($_POST['done']??'')==='1');}
  elseif($a==='defect'&&$proof){gszWorkerDefect($pdo,$wid,(int)($_POST['task']??0),$_POST,$_FILES['photo']??null);$flash('Mangel gemeldet – danke! Das Büro kümmert sich.');}
  elseif($a==='finish'){$log=(int)($_POST['log']??0);$winter=$proof&&!empty($_POST['winter']);$res=null;if($winter)gszWinterInput($_POST);
   if($proof)$res=gszChecklistSeal($pdo,$wid,$log);gszWorkerFinish($pdo,$wid,$log,(string)($_POST['note']??''));
   if($winter){gszWinterFromWorker($pdo,$wid,$log,$_POST);}
   $flash('Erledigt – danke!'.($res&&$res['total']&&$res['done']<$res['total']?' '.($res['total']-$res['done']===1?'1 Punkt der Checkliste ist':($res['total']-$res['done']).' Punkte der Checkliste sind').' nicht abgehakt – das steht so im Nachweis.':'').($winter?' Streuprotokoll gespeichert.':''));}
  else throw new RuntimeException('Aktion unbekannt.');
 }catch(Throwable $e){$flash($e instanceof PDOException?'Speichern nicht möglich.':$e->getMessage(),true);}
 header('Location: helfer.php'.(isset($_POST['task'])?'#a'.(int)$_POST['task']:''),true,303);exit;}
$tz=new DateTimeZone('Europe/Berlin');$today=(new DateTimeImmutable('today',$tz))->format('Y-m-d');$csrf=csrf();
$hm=fn(?string $ts)=>$ts?(new DateTimeImmutable($ts.' UTC'))->setTimezone($tz)->format('H:i'):'';
$hidden=fn(string $a)=>'<input type="hidden" name="csrf" value="'.e($csrf).'"><input type="hidden" name="action" value="'.e($a).'">';
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$days=['','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag','Sonntag'];$months=['','Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'];
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="GSZ Helfer"><title>Helfer · GSZ</title><link rel="stylesheet" href="aussen.css?v=10"><script src="helfer.js?v=1" defer></script><link rel="apple-touch-icon" href="assets/apple-touch-icon.png"></head><body class="p-helfer">
<header class="hf-head"><div class="hf-brand"><small>Gebäudeservice &amp; Schlüsseldienst Zentrum</small><strong>Helfer</strong></div><?php if($wid):?><form method="post"><?=$hidden('logout')?><button class="hf-link">Abmelden</button></form><?php endif?></header>
<p class="hf-offline" role="alert" hidden data-offline>Kein Netz. Warte kurz und tippe dann noch einmal.</p>
<main class="pub hf">
<?php foreach(['worker_error'=>'pub-err','worker_notice'=>'pub-ok'] as $k=>$cls)if(!empty($_SESSION[$k])){echo '<p class="pub-card '.$cls.'" role="'.($cls==='pub-err'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}
if(!$wid):?>
<section class="pub-card hf-login"><h1>Anmelden</h1><p class="pub-sub">Hier siehst du deine Aufgaben für heute.</p>
<form method="post"><?=$hidden('login')?><label>Benutzername<input name="login" autocomplete="username" autocapitalize="none" required></label><label>Passwort<input name="password" type="password" autocomplete="current-password" required></label><button>Anmelden</button></form>
<p class="pub-note">Den Zugang bekommst du vom Büro. Die App merkt sich nur, wann du „Start“ und „Fertig“ tippst. Deinen Standort speichert sie nicht.</p></section>
<?php else:$acc=gszWorkerAccount($pdo,$wid);$tasks=gszWorkerTasks($pdo,$wid,$today);$winfo=[];try{require_once dirname(__DIR__).'/private/team.php';if($tasks&&gszTeamReady($pdo))$winfo=array_column($pdo->query('SELECT id,worker_info FROM properties WHERE id IN('.implode(',',array_map(fn($t)=>(int)$t['property_id'],$tasks)).')')->fetchAll(PDO::FETCH_ASSOC),'worker_info','id');}catch(Throwable $e){}
$open=count(array_filter($tasks,fn($t)=>!(int)$t['done']));$doneTasks=array_values(array_filter($tasks,fn($t)=>(int)$t['done']));$d0=new DateTimeImmutable($today);?>
<section class="hf-hello"><h1>Hallo <?=e(explode(' ',(string)$acc['name'])[0])?></h1><p><?=e($days[(int)$d0->format('N')].', '.(int)$d0->format('j').'. '.$months[(int)$d0->format('n')])?>. <?=!$tasks?'':($open===0?'Alles erledigt – danke!':($open===1?'Noch 1 Aufgabe offen.':'Noch '.$open.' Aufgaben offen.'))?></p></section>
<?php if(!$tasks):?><section class="pub-card hf-empty"><p><strong>Heute ist dir nichts zugeteilt.</strong></p><p class="pub-note">Schau später noch mal rein oder frag im Büro nach.</p></section><?php endif;
$card=function(array $t)use($pdo,$wid,$today,$hm,$hidden,$winfo,$proof):void{$l=$t['log'];$running=$l&&!$l['ended_at'];$done=(int)$t['done'];$cnt=['before'=>0,'after'=>0];foreach($l['photos']??[] as $ph)$cnt[$ph['label']]=($cnt[$ph['label']]??0)+1;
 $state=$done?'Erledigt'.($l&&$l['ended_at']?' um '.$hm($l['ended_at']).' Uhr':''):($running?'Läuft seit '.$hm($l['started_at']).' Uhr':'Offen');?>
<article class="hf-task <?=$done?'is-done':($running?'is-running':'is-open')?>" id="a<?=(int)$t['id']?>" aria-labelledby="t<?=(int)$t['id']?>">
<div class="hf-top"><span class="hf-state"><?=e($state)?></span><?php if($t['start_time']):?><span class="hf-time"><?=e(substr((string)$t['start_time'],0,5))?> Uhr</span><?php endif?></div>
<h2 id="t<?=(int)$t['id']?>"><?=e($t['title'])?></h2>
<p class="hf-obj"><?=e($t['property_name'])?><?=$t['due_date']<$today?' <span class="hf-late">seit '.e((new DateTimeImmutable($t['due_date']))->format('d.m.')).' offen</span>':''?></p>
<?php if($done):$n=$cnt['before']+$cnt['after'];if($n):?><p class="pub-note"><?=$n===1?'1 Foto':$n.' Fotos'?> gespeichert.</p><?php endif;?></article><?php return;endif?>
<?php if($t['address']):?><a class="hf-route" href="https://maps.apple.com/?q=<?=e(rawurlencode((string)$t['address']))?>" rel="noopener">Route</a><?php endif?>
<?php if(trim((string)$t['notes'])!==''):?><p class="hf-note"><?=nl2br(e($t['notes']))?></p><?php endif?>
<?php if(trim((string)($winfo[$t['property_id']]??''))!==''):?><details class="hf-more" open><summary>Für dich: Zugang und Besonderheiten</summary><p><?=nl2br(e($winfo[$t['property_id']]))?></p></details><?php endif?>
<?php if(trim((string)$t['property_notes'])!==''):?><details class="hf-more"><summary>Hinweise zum Objekt</summary><p><?=nl2br(e($t['property_notes']))?></p></details><?php endif?>
<?php if(!$running):?><form method="post"><?=$hidden('start')?><input type="hidden" name="task" value="<?=(int)$t['id']?>"><button class="hf-main">Start</button></form></article><?php return;endif?>
<div class="hf-photos"><?php foreach(['before'=>'Foto vorher','after'=>'Foto nachher'] as $lab=>$txt):$c=$cnt[$lab];?><form method="post" enctype="multipart/form-data" data-autosubmit><?=$hidden('photo')?><input type="hidden" name="task" value="<?=(int)$t['id']?>"><input type="hidden" name="log" value="<?=(int)$l['id']?>"><input type="hidden" name="label" value="<?=$lab?>"><label class="hf-shot<?=$c?' has':''?>"><input type="file" name="photo" accept="image/*" capture="environment" required><span><?=$txt?></span><small data-shot-state><?=$c?'✓ '.($c===1?'1 Foto':$c.' Fotos'):'Kamera öffnen'?></small></label><button class="hf-upload">Hochladen</button></form><?php endforeach?></div>
<?php $cl=[];$isWinter=false;if($proof){$cl=gszWorkerChecklist($pdo,$wid,(int)$l['id']);$isWinter=gszIsWinterTitle((string)$t['title']);}$cd=count(array_filter($cl,fn($i)=>$i['done']));
if($cl):?><section class="hf-check" aria-label="Checkliste"><h3>Checkliste <span><?=$cd?> von <?=count($cl)?></span></h3><?php foreach($cl as $it):?><form method="post"><?=$hidden('check')?><input type="hidden" name="task" value="<?=(int)$t['id']?>"><input type="hidden" name="log" value="<?=(int)$l['id']?>"><input type="hidden" name="item" value="<?=(int)$it['id']?>"><input type="hidden" name="done" value="<?=$it['done']?'0':'1'?>"><button class="wk-ck<?=$it['done']?' on':''?>" aria-pressed="<?=$it['done']?'true':'false'?>"><span aria-hidden="true"><?=$it['done']?'✓':''?></span><?=e($it['label'])?></button></form><?php endforeach?></section><?php endif?>
<?php if($proof):?><details class="hf-more hf-defect"><summary>Mangel melden</summary><form method="post" enctype="multipart/form-data"><?=$hidden('defect')?><input type="hidden" name="task" value="<?=(int)$t['id']?>"><label>Wo? <small>(optional)</small><input name="location" maxlength="120" placeholder="z. B. 2. OG, Keller"></label><label>Was ist los?<textarea name="message" maxlength="1900" rows="2" required placeholder="z. B. Licht im Treppenhaus defekt"></textarea></label><label>Foto <small>(optional)</small><input type="file" name="photo" accept="image/*" capture="environment"></label><button class="ghost">Mangel senden</button></form></details><?php endif?>
<form method="post" class="hf-finish"><?=$hidden('finish')?><input type="hidden" name="task" value="<?=(int)$t['id']?>"><input type="hidden" name="log" value="<?=(int)$l['id']?>">
<?php if($proof&&$isWinter):?><fieldset class="wk-winter"><legend>Streuprotokoll</legend><input type="hidden" name="winter" value="1"><label class="wk-inline"><input type="checkbox" name="cleared" value="1"> geräumt</label><label class="wk-inline"><input type="checkbox" name="gritted" value="1" checked> gestreut</label><label>Streumittel<select name="material"><?php foreach(GSZ_WINTER_MATERIAL as $k=>$v):?><option value="<?=$k?>"<?=$k==='salz'?' selected':''?>><?=e($v)?></option><?php endforeach?></select></label><label>Flächen <small>(optional)</small><input name="areas" maxlength="300" placeholder="z. B. Gehweg vorne, Eingang"></label><p class="pub-note">Muss bis <?=e(gszWinterDeadline($pdo))?> Uhr erledigt sein.</p></fieldset><?php endif?>
<label>Notiz <small>(optional)</small><textarea name="note" maxlength="2000" rows="2" placeholder="z. B. Licht im 2. OG defekt"></textarea></label>
<?php $warn=[];if($cl&&$cd<count($cl))$warn[]=(count($cl)-$cd===1?'1 Punkt':(count($cl)-$cd).' Punkte').' der Checkliste noch offen';if(!$cnt['after'])$warn[]='noch kein Foto nachher';if($warn):?><p class="hf-warn" role="status">Vor dem Abschluss: <?=e(implode(', ',$warn))?>.</p><?php endif?>
<button class="hf-main">Fertig</button></form>
</article>
<?php };
foreach($tasks as $t)if(!(int)$t['done'])$card($t);
if($doneTasks):?><details class="hf-done"<?=$open===0?' open':''?>><summary>Erledigt (<?=count($doneTasks)?>)</summary><?php foreach($doneTasks as $t)$card($t);?></details><?php endif;
endif?>
</main></body></html>
