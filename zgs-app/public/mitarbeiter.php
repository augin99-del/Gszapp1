<?php
declare(strict_types=1);
// Mitarbeiter-Akte: Einarbeitung, Objekt-Einweisungen, Unterweisungen, Abwesenheiten, Stundenzettel.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/team.php';require_once dirname(__DIR__).'/private/reports.php';$admin=(int)$_SESSION['admin_id'];
if(!gszTeamReady($pdo))redirect('team.php');
$id=(int)($_GET['id']??0);try{$w=gszTeamWorker($pdo,$id);}catch(Throwable $e){$_SESSION['app_error']='Mitarbeiter nicht gefunden.';redirect('team.php');}
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();$act=(string)($_POST['action']??'');$anchor='';
 try{switch($act){
  case 'onboarding':gszOnboardingSet($pdo,$admin,$id,(string)($_POST['key']??''),($_POST['done']??'')==='1');$anchor='einarbeitung';break;
  case 'intro':gszIntroSet($pdo,$admin,$id,(int)($_POST['property']??0),($_POST['done']??'')==='1');$anchor='objekte';break;
  case 'training':gszTrainingAdd($pdo,$admin,[$id],(string)($_POST['topic']??''),(string)($_POST['day']??''),(string)($_POST['trainer']??''),(string)($_POST['note']??''));$_SESSION['app_notice']='Unterweisung eingetragen.';$anchor='unterweisungen';break;
  case 'training_delete':gszTrainingDelete($pdo,$admin,(int)($_POST['tid']??0));$anchor='unterweisungen';break;
  default:throw new InvalidArgumentException('Unbekannte Aktion.');}
 }catch(Throwable $e){$_SESSION['app_error']=$e instanceof RuntimeException||$e instanceof InvalidArgumentException?$e->getMessage():'Speichern fehlgeschlagen.';}
 redirect('mitarbeiter.php?id='.$id.($anchor?'#'.$anchor:''));}
$csrf=csrf();$today=gszTeamToday();$d=fn(?string $x)=>$x?(new DateTimeImmutable($x))->format('d.m.Y'):'';
$ob=gszOnboarding($pdo,$id);$objs=gszWorkerObjects($pdo,$id);$st=gszTrainingState($pdo,$w);$hist=gszTrainingHistory($pdo,$id);
$abs=$pdo->prepare('SELECT * FROM worker_absences WHERE worker_id=? ORDER BY from_date DESC LIMIT 20');$abs->execute([$id]);$abs=$abs->fetchAll(PDO::FETCH_ASSOC);
$stateLbl=['ok'=>['ok','aktuell'],'bald'=>['part','bald fällig'],'faellig'=>['bad','fällig'],'fehlt'=>['bad','fehlt'],'none'=>['wait','–']];
$hidden=fn(string $a)=>'<input type="hidden" name="csrf" value="'.e($csrf).'"><input type="hidden" name="action" value="'.$a.'">';
gszPageStart($w['name'],($w['kind']==='employee'?'Mitarbeiter':'Subunternehmer').($w['phone']!==''?' · '.$w['phone']:'').(!(int)$w['active']?' · inaktiv':''));
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}?>
<p><a class="back-link" href="team.php">‹ Team</a> · <a href="workers.php?id=<?=$id?>">Stammdaten &amp; Helfer-Zugang</a></p>
<section class="card" id="stundenzettel"><h2>Stundenzettel</h2><p class="lead-actions"><?php for($i=0;$i<3;$i++):$m=$today->modify('first day of this month')->modify("-$i months")->format('Y-m');?><a class="btn small" href="stundenzettel.php?id=<?=$id?>&amp;monat=<?=$m?>" target="_blank" rel="noopener"><?=e(gszMonthName($m))?></a><?php endfor?></p><p class="hint">Zeiten aus der Helfer-App (Start/Fertig), mit Abwesenheiten – als PDF zum Unterschreiben und für das Lohnbüro.</p></section>
<section class="card" id="einarbeitung"><div class="section-head"><h2>Einarbeitung</h2><span><?=count($ob)?>/<?=count(GSZ_ONBOARDING)?></span></div><small class="meter" style="--p:<?=(int)round(100*count($ob)/count(GSZ_ONBOARDING))?>%"><i></i></small>
<ul class="ob-list"><?php foreach(GSZ_ONBOARDING as $k=>$l):$done=isset($ob[$k]);?><li class="<?=$done?'done':''?>"><form method="post"><?=$hidden('onboarding')?><input type="hidden" name="key" value="<?=$k?>"><input type="hidden" name="done" value="<?=$done?'0':'1'?>"><button class="ob-toggle" aria-pressed="<?=$done?'true':'false'?>" aria-label="<?=e($l)?>"><?=$done?'✓':''?></button></form><span><?=e($l)?><?php if($done):?> <small class="muted"><?=e($d($ob[$k]))?></small><?php endif?></span></li><?php endforeach?></ul></section>
<section class="card" id="objekte"><h2>Objekte: eingewiesen?</h2><?php if(!$objs):?><p class="muted">Noch keine Objekte – sobald Aufgaben zugeteilt sind, erscheinen sie hier.</p><?php else:?>
<div class="list"><?php foreach($objs as $o):?><div class="li"><span><span class="name"><?=e($o['name'])?></span><span class="sub"><?=e($o['address'])?><?=(int)$o['upcoming']?' · '.(int)$o['upcoming'].' Termin(e) geplant':''?><?=trim((string)$o['worker_info'])===''?' · <a href="property.php?id='.(int)$o['id'].'#helfer">Objektinfo für Helfer fehlt</a>':''?></span></span>
 <form method="post"><?=$hidden('intro')?><input type="hidden" name="property" value="<?=(int)$o['id']?>"><input type="hidden" name="done" value="<?=$o['intro_on']?'0':'1'?>"><?php if($o['intro_on']):?><button class="small ghost" title="zurücknehmen">✓ <?=e($d($o['intro_on']))?></button><?php else:?><button class="small primary">Eingewiesen</button><?php endif?></form></div><?php endforeach?></div><?php endif?></section>
<section class="card" id="unterweisungen"><h2>Unterweisungen</h2><table class="mini"><?php foreach($st as $k=>$s):[$cls,$lbl]=$stateLbl[$s['state']];?><tr><td><?=e($s['label'])?></td><td class="num"><?=$s['last']?'zuletzt '.e($d($s['last']['done_on'])).' · nächste bis '.e($d($s['last']['next_on'])):''?> <span class="pill <?=$cls?>"><?=e($lbl)?></span></td></tr><?php endforeach?></table>
<details><summary>Unterweisung eintragen</summary><form method="post" class="form-grid"><?=$hidden('training')?>
 <label>Thema<select name="topic"><?php foreach(GSZ_TRAININGS as $k=>[$l]):?><option value="<?=$k?>"><?=e($l)?></option><?php endforeach?></select></label><label>Datum<input type="date" name="day" value="<?=$today->format('Y-m-d')?>" max="<?=$today->format('Y-m-d')?>" required></label>
 <label>Unterwiesen durch<input name="trainer" maxlength="120"></label><label>Notiz<input name="note" maxlength="500"></label><div class="wide"><button class="primary">Eintragen</button></div></form></details>
<?php if($hist):?><details><summary>Verlauf (<?=count($hist)?>)</summary><table class="mini"><?php foreach($hist as $h):?><tr><td><?=e($d($h['done_on']))?> · <?=e(GSZ_TRAININGS[$h['topic']][0]??$h['topic'])?><?=$h['trainer']!==''?' · '.e($h['trainer']):''?></td><td class="num"><form method="post"><?=$hidden('training_delete')?><input type="hidden" name="tid" value="<?=(int)$h['id']?>"><button class="small ghost">Löschen</button></form></td></tr><?php endforeach?></table></details><?php endif?></section>
<section class="card"><div class="section-head"><h2>Abwesenheiten</h2><span><a href="team.php?tab=abwesenheit">eintragen</a></span></div><?php if(!$abs):?><p class="muted">Keine.</p><?php else:?><table class="mini"><?php foreach($abs as $a):?><tr><td><?=e(GSZ_ABSENCE_KIND[$a['kind']])?></td><td class="num"><?=e($d($a['from_date']))?> – <?=e($d($a['to_date']))?></td></tr><?php endforeach?></table><?php endif?></section>
<?php gszPageEnd();
