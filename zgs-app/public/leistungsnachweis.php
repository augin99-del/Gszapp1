<?php
declare(strict_types=1);
// Leistungsnachweise je Kunde und Monat: Mail-Entwurf mit PDF je Objekt (Einsätze, Zeiten, Fotos, Checklisten, Streuprotokoll, Mängel).
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/proof.php';$admin=(int)$_SESSION['admin_id'];
if(!gszProofReady($pdo)){gszPageStart('Leistungsnachweise');echo '<div class="empty"><strong>Update nötig.</strong>Leistungsnachweise gibt es ab Stand 480 – bitte unter Einstellungen → Update aktualisieren.</div>';gszPageEnd();exit;}
$tz=gszProofTz();$default=(new DateTimeImmutable('today',$tz))->modify('first day of last month')->format('Y-m');$month=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',(string)($_GET['monat']??''))?(string)$_GET['monat']:$default;
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();try{$a=(string)($_POST['action']??'');$m=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',(string)($_POST['monat']??''))?(string)$_POST['monat']:$month;
 if($a==='prepare'){$ids=gszProofPrepare($pdo,$admin,$m,(int)($_POST['customer']??0));$_SESSION['app_notice']='Mail vorbereitet – prüfen und senden.';redirect('compose.php?draft='.$ids[0]);}
 elseif($a==='auto'){gszSettingSet($pdo,'proof_auto',!empty($_POST['proof_auto'])?'1':'0');$_SESSION['app_notice']='Gespeichert.';}
 else throw new RuntimeException('Aktion unbekannt.');}catch(Throwable $e){$_SESSION['app_error']=$e instanceof RuntimeException||$e instanceof InvalidArgumentException?$e->getMessage():'Das hat nicht geklappt.';error_log('GSZ proof: '.$e->getMessage());}
 redirect('leistungsnachweis.php?monat='.$month);}
$c=gszProofCandidates($pdo,$month);$d=new DateTimeImmutable($month.'-01');
gszPageStart('Leistungsnachweise '.gszMonthName($month),'Für jede Hausverwaltung eine Mail mit dem Nachweis je Objekt.');
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}?>
<nav class="month-nav" aria-label="Monat"><a href="?monat=<?=e($d->modify('-1 month')->format('Y-m'))?>">‹</a><strong><?=e(gszMonthName($month))?></strong><a href="?monat=<?=e($d->modify('+1 month')->format('Y-m'))?>">›</a></nav>
<?php if(!$c):?><div class="empty"><strong>In <?=e(gszMonthName($month))?> gibt es keine Einsätze bei Kunden.</strong>Nachweise entstehen aus erledigten Aufgaben, Helfer-Einsätzen, Streuprotokoll und Meldungen.</div><?php else:?><div class="list"><?php foreach($c as $x):$st=$x['sent']?gszProofDraftState($pdo,(string)$x['sent']['draft_ids']):'none';$hasMail=(bool)filter_var((string)$x['email'],FILTER_VALIDATE_EMAIL);?>
<div class="li proof-row"><span class="name"><?=e($x['name'])?><span class="sub"><?=e(implode(', ',array_column($x['properties'],'name')))?><?=$hasMail?' · '.e($x['email']):' · <strong>keine E-Mail beim Kunden</strong>'?></span></span>
 <span class="proof-act"><?php foreach($x['properties'] as $pr):?><a class="btn small ghost" href="monatsbericht.php?id=<?=(int)$pr['id']?>&amp;m=<?=e($month)?>" target="_blank" rel="noopener" title="<?=e($pr['name'])?>">PDF</a><?php endforeach?>
 <?php if($st==='sent'):?><span class="pill ok">gesendet</span><?php elseif($st==='draft'):?><a class="btn small primary" href="compose.php?draft=<?=(int)explode(',',(string)$x['sent']['draft_ids'])[0]?>">Entwurf öffnen</a><?php else:?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="prepare"><input type="hidden" name="monat" value="<?=e($month)?>"><input type="hidden" name="customer" value="<?=(int)$x['customer_id']?>"><button class="small primary">Mail vorbereiten</button></form><?php endif?></span></div><?php endforeach?></div><?php endif?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="auto"><label class="check-label"><input type="checkbox" name="proof_auto" value="1"<?=gszSetting($pdo,'proof_auto')==='1'?' checked':''?>> Am 1. des Monats automatisch für alle Kunden mit E-Mail vorbereiten (du prüfst und sendest selbst)</label><button class="small">Speichern</button></form>
<p class="hint">Gesendet wird nie automatisch – die Zentrale legt nur Entwürfe mit den PDFs an. Kunden ohne E-Mail: Adresse unter „Kunden“ ergänzen oder PDF selbst weitergeben.</p>
<?php gszPageEnd();
