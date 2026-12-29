<?php
declare(strict_types=1);
// Eine Hausverwaltung / ein Interessent: Kontakt, Verlauf, Wiedervorlage, Mail-Vorlagen, Angebot.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/lock_outreach.php';$admin=(int)$_SESSION['admin_id'];
if(!gszSalesReady($pdo))redirect('vertrieb.php');
$id=(int)($_GET['id']??0);try{gszProspectSync($pdo);$p=gszProspect($pdo,$id);}catch(Throwable $e){$_SESSION['app_error']='Eintrag nicht gefunden.';redirect('vertrieb.php');}
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();$act=(string)($_POST['action']??'');
 try{switch($act){
  case 'log':gszProspectLog($pdo,$admin,$id,(string)($_POST['kind']??'anruf'),(string)($_POST['text']??''),(string)($_POST['next_on']??''),(string)($_POST['status']??''));$_SESSION['app_notice']='Festgehalten.';break;
  case 'save':gszProspectSave($pdo,$admin,$_POST,$id);$_SESSION['app_notice']='Gespeichert.';break;
  case 'mail':$dr=gszProspectMailDraft($pdo,$admin,$id,(string)($_POST['kind']??''));redirect('compose.php?draft='.$dr);
  case 'offer':$o=gszProspectOffer($pdo,$admin,$id);redirect('angebot.php?id='.$o);
  case 'delete':gszProspectDelete($pdo,$admin,$id);$_SESSION['app_notice']='Gelöscht.';redirect(gszOutreachIs($p)?'vertrieb.php?tab=schluesseldienst':'vertrieb.php');
  default:throw new InvalidArgumentException('Unbekannte Aktion.');}
 }catch(Throwable $e){$_SESSION['app_error']=$e instanceof RuntimeException||$e instanceof InvalidArgumentException?$e->getMessage():'Speichern fehlgeschlagen.';}
 redirect('interessent.php?id='.$id);}
$csrf=csrf();$h='<input type="hidden" name="csrf" value="'.e($csrf).'">';$today=gszSalesToday();$ev=gszProspectEvents($pdo,$id);$d=fn(?string $x)=>$x?(new DateTimeImmutable($x))->format('d.m.Y'):'';
[$sl,$sc]=GSZ_PROSPECT_STATUS[$p['status']];$lock=gszOutreachIs($p);$home=$lock?'vertrieb.php?tab=schluesseldienst':'vertrieb.php';$tpl=$lock?['tueroeffnung'=>GSZ_SALES_TEMPLATES['tueroeffnung']]:array_diff_key(GSZ_SALES_TEMPLATES,['tueroeffnung'=>1]);$wa=$p['phone']!==''&&gszWaNumber($p['phone'])!==''?'https://wa.me/'.gszWaNumber($p['phone']):null;
gszPageStart($p['name'],($lock?(gszOutreachGroup($p)?:'Schlüsseldienst'):GSZ_PROSPECT_KIND[$p['kind']]).($p['place']!==''?' · '.$p['place']:'').($p['units']?' · '.$p['units'].' Objekte':''));
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}?>
<p><a class="back-link" href="<?=$home?>">‹ Vertrieb</a> · <span class="pill <?=$sc?>"><?=e($sl)?></span><?=$p['next_on']?' · Wiedervorlage <strong>'.e($d($p['next_on'])).'</strong>':''?><?=$p['last_contact_on']?' · zuletzt Kontakt '.e($d($p['last_contact_on'])):''?></p>
<section class="card"><h2><?=e($p['contact_name']!==''?$p['contact_name']:'Kontakt')?></h2><p class="lead-actions"><?php if($p['phone']!==''):?><a class="btn primary" href="tel:<?=e(preg_replace('/[^0-9+]/','',$p['phone']))?>">Anrufen <?=e($p['phone'])?></a><?php endif?><?php if($wa):?><a class="btn" href="<?=e($wa)?>" target="_blank" rel="noopener">WhatsApp</a><?php endif?><?php if($p['email']!==''):?><a class="btn" href="mailto:<?=e($p['email'])?>"><?=e($p['email'])?></a><?php endif?></p>
<?php if($p['address']!==''):?><p class="muted"><?=e($p['address'])?></p><?php endif?><?php if(trim((string)$p['note'])!==''):?><div class="pre"><?=e($p['note'])?></div><?php endif?></section>
<section class="card" id="kontakt"><h2>Kontakt festhalten</h2><form method="post" class="form-grid"><?=$h?><input type="hidden" name="action" value="log">
 <label>Art<select name="kind"><?php foreach(['anruf','mail','besuch','notiz'] as $k):?><option value="<?=$k?>"><?=e(GSZ_PROSPECT_EVENT[$k])?></option><?php endforeach?></select></label>
 <label>Neuer Status<select name="status"><option value="">unverändert (<?=e($sl)?>)</option><?php foreach(GSZ_PROSPECT_STATUS as $k=>[$l]):?><option value="<?=$k?>"><?=e($l)?></option><?php endforeach?></select></label>
 <label class="wide">Was wurde besprochen?<textarea name="text" rows="2" maxlength="1000" placeholder="z. B. Frau Muster: Vertrag mit bisherigem Dienstleister läuft bis 30.06., im April melden"></textarea></label>
 <label>Wieder melden am<input type="date" name="next_on" value=""><small class="muted">leer = in 14 Tagen</small></label><div class="wide"><button class="primary">Festhalten</button></div></form></section>
<section class="card"><h2>Vorlagen &amp; Angebot</h2><div class="lead-actions"><?php if($lock):?><a class="btn small" href="anschreiben_pdf.php?id=<?=$id?>" target="_blank" rel="noopener">Brief (PDF)</a><?php endif;foreach($tpl as $k=>$l):?><form method="post"><?=$h?><input type="hidden" name="action" value="mail"><input type="hidden" name="kind" value="<?=$k?>"><button class="small"<?=$p['email']===''?' disabled title="Keine E-Mail-Adresse"':''?>>Mail: <?=e($l)?></button></form><?php endforeach?>
 <form method="post"><?=$h?><input type="hidden" name="action" value="offer"><button class="small primary"><?=$p['offer_id']?'Angebot öffnen':'Angebot erstellen'?></button></form></div>
<p class="hint">Mails landen als Entwurf – du liest sie vor dem Senden noch einmal. Wird das Angebot angenommen, steht der Eintrag automatisch auf „Kunde“.</p></section>
<section class="card"><h2>Verlauf</h2><?php if(!$ev):?><p class="muted">Noch nichts festgehalten.</p><?php else:?><ul class="sales-log"><?php foreach($ev as $x):?><li><small class="muted"><?=e((new DateTimeImmutable($x['created_at']))->format('d.m.Y H:i'))?> · <?=e(GSZ_PROSPECT_EVENT[$x['kind']])?></small><span><?=e($x['text'])?></span></li><?php endforeach?></ul><?php endif?></section>
<details class="card"><summary>Daten bearbeiten</summary><form method="post" class="form-grid"><?=$h?><input type="hidden" name="action" value="save">
 <label>Name<input name="name" maxlength="190" required value="<?=e($p['name'])?>"></label><label>Art<select name="kind"><?php foreach(GSZ_PROSPECT_KIND as $k=>$l):?><option value="<?=$k?>"<?=$p['kind']===$k?' selected':''?>><?=e($l)?></option><?php endforeach?></select></label>
 <label>Ansprechpartner<input name="contact_name" maxlength="190" value="<?=e($p['contact_name'])?>"></label><label>Telefon<input name="phone" maxlength="80" value="<?=e($p['phone'])?>"></label>
 <label>E-Mail<input type="email" name="email" maxlength="190" value="<?=e($p['email'])?>"></label><label>Adresse<input name="address" maxlength="255" value="<?=e($p['address'])?>"></label>
 <label>Ort<input name="place" maxlength="120" value="<?=e($p['place'])?>"></label><label>Objekte<input type="number" name="units" min="0" value="<?=e((string)$p['units'])?>"></label>
 <label>Wiedervorlage<input type="date" name="next_on" value="<?=e((string)$p['next_on'])?>"></label><label>Woher bekannt<input name="source" maxlength="120" value="<?=e($p['source'])?>"></label>
 <label class="wide">Notiz<textarea name="note" rows="3" maxlength="5000"><?=e((string)$p['note'])?></textarea></label><div class="wide"><button class="primary">Speichern</button></div></form>
<form method="post" onsubmit="return confirm('Eintrag mit Verlauf löschen?')"><?=$h?><input type="hidden" name="action" value="delete"><button class="small ghost">Löschen</button></form></details>
<?php gszPageEnd();
