<?php
declare(strict_types=1);
// Team: Übersicht (Einarbeitung, Unterweisungen, Abwesend), Bewerbungen, Abwesenheit mit Umverteilung, Bereitschaftsplan.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/team.php';$admin=(int)$_SESSION['admin_id'];
if(!gszTeamReady($pdo)){gszPageStart('Team');echo '<div class="empty"><strong>Update nötig.</strong>Das Team-Modul gibt es ab Stand 510 – bitte unter Einstellungen → Update aktualisieren.</div>';gszPageEnd();exit;}
$tabs=['uebersicht'=>'Übersicht','bewerbungen'=>'Bewerbungen','abwesenheit'=>'Abwesenheit','bereitschaft'=>'Bereitschaft'];$tab=isset($tabs[$_GET['tab']??''])?(string)$_GET['tab']:'uebersicht';
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();$act=(string)($_POST['action']??'');$back='team.php?tab='.rawurlencode((string)($_POST['tab']??$tab));
 try{switch($act){
  case 'applicant_new':$id=gszApplicantSave($pdo,$admin,$_POST);$_SESSION['app_notice']='Bewerbung angelegt.';redirect('bewerbung.php?id='.$id);
  case 'training':$n=gszTrainingAdd($pdo,$admin,(array)($_POST['workers']??[]),(string)($_POST['topic']??''),(string)($_POST['day']??''),(string)($_POST['trainer']??''),(string)($_POST['note']??''));$_SESSION['app_notice']='Unterweisung für '.$n.' eingetragen.';break;
  case 'absence':$id=gszAbsenceAdd($pdo,$admin,(int)($_POST['worker']??0),(string)($_POST['kind']??''),(string)($_POST['from']??''),(string)($_POST['to']??''),(string)($_POST['note']??''));$_SESSION['app_notice']='Abwesenheit eingetragen.';$back='team.php?tab=abwesenheit&a='.$id.'#a'.$id;break;
  case 'absence_delete':gszAbsenceDelete($pdo,$admin,(int)($_POST['id']??0));$_SESSION['app_notice']='Abwesenheit gelöscht.';break;
  case 'absence_apply':$id=(int)($_POST['id']??0);$n=gszAbsenceApply($pdo,$admin,$id,(array)($_POST['assign']??[]));$_SESSION['app_notice']=$n.' Termin'.($n===1?'':'e').' umverteilt.';$back='team.php?tab=abwesenheit&a='.$id.'#a'.$id;break;
  case 'oncall':$w=(int)($_POST['worker']??0);gszOncallAdd($pdo,$admin,$w?:null,gszOncallParse((string)($_POST['from_day']??''),(string)($_POST['from_time']??''),'Beginn'),gszOncallParse((string)($_POST['to_day']??''),(string)($_POST['to_time']??''),'Ende'),(string)($_POST['note']??''));$_SESSION['app_notice']='Dienst eingetragen.';break;
  case 'oncall_delete':gszOncallDelete($pdo,$admin,(int)($_POST['id']??0));$_SESSION['app_notice']='Dienst gelöscht.';break;
  case 'oncall_hours':foreach(['office_from','office_to','sat_from','sat_to'] as $k){$v=trim((string)($_POST[$k]??''));if(!($v===''&&str_starts_with($k,'sat'))&&!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$v))throw new InvalidArgumentException('Uhrzeit ungültig.');gszSettingSet($pdo,'oncall_'.$k,$v);}$_SESSION['app_notice']='Bürozeit gespeichert.';break;
  default:throw new InvalidArgumentException('Unbekannte Aktion.');}
 }catch(Throwable $e){$_SESSION['app_error']=$e instanceof RuntimeException||$e instanceof InvalidArgumentException?$e->getMessage():'Speichern fehlgeschlagen.';}
 redirect($back);}
$csrf=csrf();$today=gszTeamToday();$d=fn(?string $x)=>$x?(new DateTimeImmutable($x))->format('d.m.Y'):'';$workers=gszTeamWorkers($pdo);
$wd=fn(string $x)=>GSZ_TEAM_WD[(int)(new DateTimeImmutable($x))->format('N')].' '.(new DateTimeImmutable($x))->format('d.m.');
gszPageStart('Team','Bewerbungen, Einarbeitung, Unterweisungen, Abwesenheit und Bereitschaft – damit der Betrieb ohne dich läuft.');
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}
$cnt=gszApplicantCounts($pdo);?>
<nav class="seg-tabs" aria-label="Bereiche Team"><?php foreach($tabs as $k=>$l):?><a href="?tab=<?=$k?>"<?=$k===$tab?' aria-current="page"':''?>><?=e($l)?><?=$k==='bewerbungen'&&$cnt['neu']?' <span class="count-pill">'.$cnt['neu'].'</span>':''?></a><?php endforeach?></nav>
<?php if($tab==='uebersicht'):$now=gszOncallNow($pdo);?>
<p class="team-duty">Bereitschaft jetzt: <strong><?=$now?e($now['name']??'Inhaber'):'du (niemand eingetragen)'?></strong><?php if($now):?> bis <?=e($wd($now['ends_at']))?> <?=substr($now['ends_at'],11,5)?> Uhr<?php endif?> · <a href="?tab=bereitschaft">Plan</a></p>
<?php if(!$workers):?><div class="empty"><strong>Noch keine Mitarbeiter.</strong>Lege sie unter <a href="workers.php?new=1">Mitarbeiter und Subunternehmer</a> an – oder stelle jemanden aus „Bewerbungen“ ein.</div><?php else:?>
<div class="list"><?php foreach($workers as $w):$ob=gszOnboarding($pdo,(int)$w['id']);$st=gszTrainingState($pdo,$w);$due=array_filter($st,fn($s)=>in_array($s['state'],['faellig','fehlt'],true));$soon=array_filter($st,fn($s)=>$s['state']==='bald');$abs=gszWorkerAbsent($pdo,(int)$w['id'],$today->format('Y-m-d'));?>
 <a href="mitarbeiter.php?id=<?=(int)$w['id']?>"><span><span class="name"><?=e($w['name'])?></span><span class="sub"><?=$w['kind']==='employee'?'Mitarbeiter':'Subunternehmer'?> · Einarbeitung <?=count($ob)?>/<?=count(GSZ_ONBOARDING)?></span></span>
 <span class="team-pills"><?php if($abs):?><span class="pill wait"><?=e(GSZ_ABSENCE_KIND[$abs['kind']])?> bis <?=e((new DateTimeImmutable($abs['to_date']))->format('d.m.'))?></span><?php endif?><?php if($due):?><span class="pill bad"><?=count($due)?> Unterweisung<?=count($due)===1?'':'en'?> fällig</span><?php elseif($soon):?><span class="pill part">Unterweisung bald</span><?php elseif($w['kind']==='employee'):?><span class="pill ok">Unterweisungen ok</span><?php endif?></span></a>
<?php endforeach?></div><?php endif?>
<details class="card" id="unterweisung"><summary>Unterweisung für mehrere eintragen</summary>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="training"><input type="hidden" name="tab" value="uebersicht">
 <label>Thema<select name="topic"><?php foreach(GSZ_TRAININGS as $k=>[$l,$m]):?><option value="<?=$k?>"><?=e($l)?> (alle <?=$m?> Monate)</option><?php endforeach?></select></label>
 <label>Datum<input type="date" name="day" value="<?=$today->format('Y-m-d')?>" max="<?=$today->format('Y-m-d')?>" required></label>
 <label>Unterwiesen durch<input name="trainer" maxlength="120" placeholder="z. B. Inhaber"></label><label>Notiz<input name="note" maxlength="500"></label>
 <fieldset class="wide check-list"><legend>Wer war dabei?</legend><?php foreach($workers as $w):?><label class="check-label"><input type="checkbox" name="workers[]" value="<?=(int)$w['id']?>"> <?=e($w['name'])?></label><?php endforeach?></fieldset>
 <div class="wide"><button class="primary">Eintragen</button> <button class="small" formaction="unterweisung_pdf.php" formmethod="get" formtarget="_blank" formnovalidate>Unterschriftenliste (PDF)</button></div></form>
<p class="hint">Fristen sind übliche Praxis (Unterweisung mindestens jährlich, Ersthelfer-Fortbildung alle 2 Jahre) – bitte mit deiner Fachkraft für Arbeitssicherheit abgleichen. Pflicht-Themen zählen nur für Mitarbeiter; Subunternehmer unterweisen ihre Leute selbst.</p></details>

<?php elseif($tab==='bewerbungen'):$list=gszApplicants($pdo);?>
<nav class="day-kpis" aria-label="Bewerbungen"><?php foreach(GSZ_APPLICANT_STATUS as $k=>$l):?><div class="dk<?=$k==='neu'&&$cnt[$k]?' is-warn':''?>"><strong><?=$cnt[$k]?></strong><span><?=e($l)?></span></div><?php endforeach?></nav>
<?php if(!$list):?><div class="empty"><strong>Noch keine Bewerbungen.</strong>Bewerbungen über das Karriere-Formular der Website landen automatisch hier, sobald die Mail abgerufen ist.</div><?php else:?>
<div class="list"><?php foreach($list as $a):?><a href="bewerbung.php?id=<?=(int)$a['id']?>" class="<?=$a['status']==='neu'?'unread':''?>"><span><span class="name"><?=e($a['name'])?></span><span class="sub"><?=e(trim(($a['role']!==''?$a['role'].' · ':'').($a['place']!==''?$a['place'].' · ':'').'eingegangen '.$d(substr($a['created_at'],0,10)),' ·'))?><?=$a['status']==='probetag'&&$a['trial_at']?' · Probetag '.e((new DateTimeImmutable($a['trial_at']))->format('d.m., H:i')).' Uhr':''?><?=$a['callback_on']?' · Rückruf '.e($d($a['callback_on'])):''?></span></span>
 <span class="pill <?=['neu'=>'part','kontaktiert'=>'wait','probetag'=>'wait','eingestellt'=>'ok','abgesagt'=>'bad'][$a['status']]?>"><?=e(GSZ_APPLICANT_STATUS[$a['status']])?></span></a><?php endforeach?></div><?php endif?>
<details class="card"<?=!$list?' open':''?>><summary>Bewerbung von Hand erfassen (Telefon, Empfehlung)</summary>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="applicant_new"><input type="hidden" name="tab" value="bewerbungen">
 <label>Name<input name="name" maxlength="190" required></label><label>Bereich<select name="role"><option value=""></option><?php foreach(GSZ_APPLICANT_ROLES as $r):?><option><?=e($r)?></option><?php endforeach?></select></label>
 <label>Telefon<input name="phone" maxlength="80" inputmode="tel"></label><label>E-Mail<input name="email" type="email" maxlength="190"></label>
 <label>Wohnort<input name="place" maxlength="190"></label><label>Woher<select name="source"><?php foreach(GSZ_APPLICANT_SOURCE as $k=>$l):if($k==='website')continue;?><option value="<?=$k?>"><?=e($l)?></option><?php endforeach?></select></label>
 <label class="wide">Notiz (Erfahrung, Verfügbarkeit, Führerschein)<textarea name="message" rows="3" maxlength="5000"></textarea></label><div class="wide"><button class="primary">Anlegen</button></div></form></details>
<p class="hint">Abgesagte Bewerbungen werden 6 Monate nach der Absage automatisch gelöscht. Keine Zeugnisse oder Ausweise hier ablegen.</p>

<?php elseif($tab==='abwesenheit'):$list=gszAbsences($pdo);$open=(int)($_GET['a']??0);?>
<section class="card"><h2>Abwesenheit eintragen</h2><?php if(!$workers):?><p class="muted">Noch keine Mitarbeiter angelegt.</p><?php else:?>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="absence"><input type="hidden" name="tab" value="abwesenheit">
 <label>Wer<select name="worker" required><?php foreach($workers as $w):?><option value="<?=(int)$w['id']?>"><?=e($w['name'])?></option><?php endforeach?></select></label>
 <label>Art<select name="kind"><?php foreach(GSZ_ABSENCE_KIND as $k=>$l):?><option value="<?=$k?>"><?=e($l)?></option><?php endforeach?></select></label>
 <label>Von<input type="date" name="from" required value="<?=$today->format('Y-m-d')?>"></label><label>Bis<input type="date" name="to" required value="<?=$today->format('Y-m-d')?>"></label>
 <label class="wide">Notiz<input name="note" maxlength="500" placeholder="keine Diagnosen eintragen"></label><div class="wide"><button class="primary">Eintragen und Termine prüfen</button></div></form><?php endif?></section>
<?php if(!$list):?><div class="empty"><strong>Keine aktuellen Abwesenheiten.</strong></div><?php endif?>
<?php foreach($list as $a):$plan=gszAbsencePlan($pdo,(int)$a['id']);?>
<article class="card absence" id="a<?=(int)$a['id']?>"><div class="section-head"><h2><?=e($a['name'])?> · <?=e(GSZ_ABSENCE_KIND[$a['kind']])?></h2><span><?=e($d($a['from_date']))?> – <?=e($d($a['to_date']))?></span></div><?php if($a['note']!==''):?><p class="muted"><?=e($a['note'])?></p><?php endif?>
<?php if(!$plan['rows']):?><p class="muted">✓ Keine offenen Termine mehr bei <?=e(gszTeamFirst($a['name']))?> in diesem Zeitraum.</p><?php else:?>
<form method="post"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="absence_apply"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><input type="hidden" name="tab" value="abwesenheit">
<p><strong><?=count($plan['rows'])?> Termin<?=count($plan['rows'])===1?'':'e'?> umverteilen</strong> – Vorschlag ist vorausgewählt:</p>
<div class="redistribute"><?php foreach($plan['rows'] as $r):?><div class="rd-row"><span><b><?=e($wd($r['due_date']))?></b> <?=e($r['property']??'')?> · <?=e($r['title'])?><small class="muted"><?=e($r['why'])?></small></span>
 <select name="assign[<?=(int)$r['id']?>]" aria-label="Neu zuteilen: <?=e($r['title'])?>"><option value="0"<?=$r['proposal']===null?' selected':''?>>mache ich selbst</option><?php foreach($plan['workers'] as $w):?><option value="<?=(int)$w['id']?>"<?=$r['proposal']===(int)$w['id']?' selected':''?>><?=e($w['name'])?></option><?php endforeach?></select></div><?php endforeach?></div>
<button class="primary">Alle umverteilen</button></form><?php endif?>
<form method="post" class="inline-del"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="absence_delete"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><input type="hidden" name="tab" value="abwesenheit"><button class="small ghost">Abwesenheit löschen</button></form></article>
<?php endforeach?>
<p class="hint">Vorschlag: zuerst wer das Objekt kennt (eingewiesen oder dort schon gearbeitet), dann wer an dem Tag am wenigsten verplant hat; wer selbst abwesend ist, fällt raus. Bei „krank“ nur den Zeitraum eintragen.</p>

<?php else:$list=gszOncallList($pdo);$gaps=gszOncallGaps($pdo,null,7);$fri=$today->modify('friday this week');?>
<section class="card"><h2>Dienst eintragen</h2>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="oncall"><input type="hidden" name="tab" value="bereitschaft">
 <label class="wide">Wer hat Bereitschaft?<select name="worker"><option value="0">ich (Inhaber)</option><?php foreach($workers as $w):?><option value="<?=(int)$w['id']?>"><?=e($w['name'])?></option><?php endforeach?></select></label>
 <label>Beginn<input type="date" name="from_day" required value="<?=$fri->format('Y-m-d')?>"></label><label>Uhrzeit<input type="time" name="from_time" required value="18:00"></label>
 <label>Ende<input type="date" name="to_day" required value="<?=$fri->modify('+3 days')->format('Y-m-d')?>"></label><label>Uhrzeit<input type="time" name="to_time" required value="07:00"></label>
 <label class="wide">Notiz<input name="note" maxlength="500" placeholder="z. B. Firmenwagen 2"></label><div class="wide"><button class="primary">Eintragen</button></div></form></section>
<?php if($gaps):?><div class="task-feed"><?php foreach(array_slice($gaps,0,6) as [$a,$b]):?><div class="tf tf-amber"><span class="tf-dot" aria-hidden="true"></span><span><strong>Lücke: <?=e(GSZ_TEAM_WD[(int)$a->format('N')].' '.$a->format('d.m. H:i'))?> – <?=e(GSZ_TEAM_WD[(int)$b->format('N')].' '.$b->format('d.m. H:i'))?></strong> – dann bist du dran.</span></div><?php endforeach?></div><?php endif?>
<?php if(!$list):?><div class="empty"><strong>Noch kein Dienst eingetragen.</strong>Ohne Eintrag gilt: du selbst hast Bereitschaft.</div><?php else:?>
<div class="list"><?php foreach($list as $s):?><div class="li"><span><span class="name"><?=e($s['name']??'Inhaber')?></span><span class="sub"><?=e($wd($s['starts_at']))?> <?=substr($s['starts_at'],11,5)?> – <?=e($wd($s['ends_at']))?> <?=substr($s['ends_at'],11,5)?> Uhr<?=$s['note']!==''?' · '.e($s['note']):''?></span></span>
 <form method="post"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="oncall_delete"><input type="hidden" name="id" value="<?=(int)$s['id']?>"><input type="hidden" name="tab" value="bereitschaft"><button class="small ghost" aria-label="Dienst löschen">Löschen</button></form></div><?php endforeach?></div><?php endif?>
<details class="card"><summary>Bürozeiten (keine Bereitschaft nötig)</summary><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="oncall_hours"><input type="hidden" name="tab" value="bereitschaft">
 <label>Mo–Fr von<input type="time" name="office_from" value="<?=e(gszSetting($pdo,'oncall_office_from'))?>"></label><label>bis<input type="time" name="office_to" value="<?=e(gszSetting($pdo,'oncall_office_to'))?>"></label><label>Samstag von<input type="time" name="sat_from" value="<?=e(gszSetting($pdo,'oncall_sat_from'))?>"></label><label>bis<input type="time" name="sat_to" value="<?=e(gszSetting($pdo,'oncall_sat_to'))?>"><small class="muted">leer = Samstag ganztags Bereitschaft</small></label><div class="wide"><button>Speichern</button></div></form></details>
<p class="hint">Bei einer Türöffnung zeigt die Seite „Türöffnung“ einen Knopf, um den Einsatz per WhatsApp an den Diensthabenden weiterzugeben. Push-Nachrichten gehen weiter nur an deine Geräte. Die Website zeigt keine Namen.</p>
<?php endif;gszPageEnd();
