<?php
declare(strict_types=1);
// Eine Bewerbung: Daten, Status (kontaktiert → Probetag → eingestellt/abgesagt), Mail-Entwürfe, WhatsApp, Löschen.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/team.php';$admin=(int)$_SESSION['admin_id'];
if(!gszTeamReady($pdo))redirect('team.php');
$id=(int)($_GET['id']??0);try{$a=gszApplicant($pdo,$id);}catch(Throwable $e){$_SESSION['app_error']='Bewerbung nicht gefunden.';redirect('team.php?tab=bewerbungen');}
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();$act=(string)($_POST['action']??'');
 try{switch($act){
  case 'save':gszApplicantSave($pdo,$admin,$_POST,$id);$_SESSION['app_notice']='Gespeichert.';break;
  case 'status':$st=(string)($_POST['status']??'');$o=gszApplicantStatus($pdo,$admin,$id,$st,$_POST);
   $_SESSION['app_notice']=match($st){'probetag'=>'Probetag eingetragen – steht im Kalender.','eingestellt'=>'Eingestellt – als Mitarbeiter angelegt. Jetzt Einarbeitung starten.','abgesagt'=>'Abgesagt. Wird nach 6 Monaten automatisch gelöscht.',default=>'Status geändert.'};
   if($st==='eingestellt')redirect('mitarbeiter.php?id='.(int)$o['worker']);break;
  case 'mail':$draft=gszApplicantMailDraft($pdo,$admin,$id,(string)($_POST['kind']??''));redirect('compose.php?draft='.$draft);
  case 'delete':gszApplicantDelete($pdo,$admin,$id);$_SESSION['app_notice']='Bewerbung gelöscht.';redirect('team.php?tab=bewerbungen');
  default:throw new InvalidArgumentException('Unbekannte Aktion.');}
 }catch(Throwable $e){$_SESSION['app_error']=$e instanceof RuntimeException||$e instanceof InvalidArgumentException?$e->getMessage():'Speichern fehlgeschlagen.';}
 redirect('bewerbung.php?id='.$id);}
$csrf=csrf();$today=gszTeamToday();$h='<input type="hidden" name="csrf" value="'.e($csrf).'">';$wa=gszApplicantWhatsApp($pdo,$a);$tr=$a['trial_at']?new DateTimeImmutable($a['trial_at']):null;
gszPageStart($a['name'],'Bewerbung'.($a['role']!==''?' · '.$a['role']:'').' · eingegangen '.(new DateTimeImmutable($a['created_at']))->format('d.m.Y').' ('.GSZ_APPLICANT_SOURCE[$a['source']].')');
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}?>
<p><a class="back-link" href="team.php?tab=bewerbungen">‹ Bewerbungen</a></p>
<ol class="steps applicant-steps" aria-label="Ablauf"><?php $order=array_keys(GSZ_APPLICANT_STATUS);$pos=array_search($a['status'],$order,true);foreach(['neu','kontaktiert','probetag','eingestellt'] as $i=>$s):?><li class="<?=$a['status']===$s?'current':($a['status']!=='abgesagt'&&$pos>$i?'done':'')?>"><?=e(GSZ_APPLICANT_STATUS[$s])?></li><?php endforeach?><?php if($a['status']==='abgesagt'):?><li class="current">Abgesagt</li><?php endif?></ol>
<section class="card"><h2>Kontakt</h2><p class="lead-actions"><?php if($a['phone']!==''):?><a class="btn primary" href="tel:<?=e(preg_replace('/[^0-9+]/','',$a['phone']))?>">Anrufen <?=e($a['phone'])?></a><?php endif?><?php if($wa):?><a class="btn" href="<?=e($wa)?>" target="_blank" rel="noopener">WhatsApp</a><?php endif?><?php if($a['email']!==''):?><a class="btn" href="mailto:<?=e($a['email'])?>"><?=e($a['email'])?></a><?php endif?></p>
<?php if(trim((string)$a['message'])!==''):?><div class="pre"><?=e($a['message'])?></div><?php endif?><?php if($a['place']!==''):?><p class="muted">Wohnort: <?=e($a['place'])?></p><?php endif?>
<?php if($a['worker_id']):?><p>→ <a href="mitarbeiter.php?id=<?=(int)$a['worker_id']?>">Mitarbeiter-Akte öffnen</a></p><?php endif?></section>
<?php if($a['status']!=='eingestellt'):?><section class="card"><h2>Nächster Schritt</h2><div class="applicant-actions">
 <form method="post" class="form-grid"><?=$h?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="kontaktiert"><label>Gesprochen – wieder melden am<input type="date" name="callback_on" value="<?=e($a['callback_on']??$today->modify('+2 days')->format('Y-m-d'))?>"></label><div><button>Kontaktiert</button></div></form>
 <form method="post" class="form-grid"><?=$h?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="probetag"><label>Probetag am<input type="date" name="trial_day" required value="<?=$tr?$tr->format('Y-m-d'):$today->modify('+3 days')->format('Y-m-d')?>"></label><label>um<input type="time" name="trial_time" required value="<?=$tr?$tr->format('H:i'):'08:00'?>"></label><div class="wide"><button class="primary">Probetag eintragen</button></div></form>
 <?php if($a['status']==='probetag'&&$a['email']!==''):?><form method="post"><?=$h?><input type="hidden" name="action" value="mail"><input type="hidden" name="kind" value="einladung"><button class="small">Einladung als Mail-Entwurf</button></form><?php endif?>
 <div class="lead-actions"><form method="post"><?=$h?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="eingestellt"><button class="primary">✓ Einstellen</button></form>
 <?php if($a['status']!=='abgesagt'):?><form method="post"><?=$h?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="abgesagt"><button class="ghost">Absagen</button></form><?php endif?>
 <?php if($a['email']!==''):?><form method="post"><?=$h?><input type="hidden" name="action" value="mail"><input type="hidden" name="kind" value="absage"><button class="small ghost">Absage als Mail-Entwurf</button></form><?php endif?></div></div>
<?php if($tr):?><p class="muted">Probetag: <?=e($tr->format('d.m.Y, H:i'))?> Uhr (steht im Kalender).</p><?php endif?></section><?php endif?>
<details class="card"><summary>Daten bearbeiten</summary><form method="post" class="form-grid"><?=$h?><input type="hidden" name="action" value="save">
 <label>Name<input name="name" maxlength="190" required value="<?=e($a['name'])?>"></label><label>Bereich<input name="role" maxlength="120" list="roles" value="<?=e($a['role'])?>"><datalist id="roles"><?php foreach(GSZ_APPLICANT_ROLES as $r):?><option value="<?=e($r)?>"><?php endforeach?></datalist></label>
 <label>Telefon<input name="phone" maxlength="80" value="<?=e($a['phone'])?>"></label><label>E-Mail<input type="email" name="email" maxlength="190" value="<?=e($a['email'])?>"></label>
 <label>Wohnort<input name="place" maxlength="190" value="<?=e($a['place'])?>"></label><label>Rückruf am<input type="date" name="callback_on" value="<?=e((string)$a['callback_on'])?>"></label>
 <label class="wide">Nachricht<textarea name="message" rows="4" maxlength="5000"><?=e((string)$a['message'])?></textarea></label><label class="wide">Eigene Notiz<textarea name="note" rows="3" maxlength="5000"><?=e((string)$a['note'])?></textarea></label>
 <div class="wide"><button class="primary">Speichern</button></div></form>
<form method="post" onsubmit="return confirm('Bewerbung endgültig löschen?')"><?=$h?><input type="hidden" name="action" value="delete"><button class="small ghost">Bewerbung löschen</button></form></details>
<?php gszPageEnd();
