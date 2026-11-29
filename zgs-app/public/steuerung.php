<?php
declare(strict_types=1);
// Steuerung: Monatskennzahlen, Rentabilität je Objekt, Kapazität, Preis-Rechner. Nur Auswertung – keine Buchhaltung.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/control.php';require_once dirname(__DIR__).'/private/day_view.php';$admin=(int)$_SESSION['admin_id'];
$tabs=['kennzahlen'=>'Kennzahlen','rentabilitaet'=>'Rentabilität','kapazitaet'=>'Kapazität','rechner'=>'Preis-Rechner'];$tab=isset($tabs[$_GET['tab']??''])?(string)$_GET['tab']:'kennzahlen';
$today=new DateTimeImmutable('today',gszCtlTz());$default=$today->format('Y-m');$month=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',(string)($_GET['monat']??''))?(string)$_GET['monat']:$default;
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();try{gszCtlSettingsSave($pdo,$admin,$_POST);$_SESSION['app_notice']='Einstellungen gespeichert.';}catch(Throwable $e){$_SESSION['app_error']='Speichern fehlgeschlagen.';}redirect('steuerung.php?tab='.rawurlencode((string)($_POST['tab']??'kennzahlen')).'#einstellungen');}
$S=gszCtlSettings($pdo);$csrf=csrf();$eur=fn(?int $c)=>$c===null?'–':moneyDisplay($c);$hm=fn(int $m)=>intdiv($m,60).':'.str_pad((string)($m%60),2,'0',STR_PAD_LEFT).' h';
$mName=fn(string $m)=>GSZ_MONTHS[(int)substr($m,5,2)].' '.substr($m,0,4);
gszPageStart('Steuerung','Was sich lohnt, was passt, wo es hakt – aus den Daten, die schon in der Zentrale sind.');
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}?>
<nav class="seg-tabs" aria-label="Bereiche der Steuerung"><?php foreach($tabs as $k=>$l):?><a href="?tab=<?=$k?>&amp;monat=<?=e($month)?>"<?=$k===$tab?' aria-current="page"':''?>><?=e($l)?></a><?php endforeach?></nav>
<?php if($tab==='kennzahlen'||$tab==='rentabilitaet'):$d=new DateTimeImmutable($month.'-01');?>
<nav class="month-nav" aria-label="Monat"><a href="?tab=<?=$tab?>&amp;monat=<?=$d->modify('-1 month')->format('Y-m')?>" aria-label="Vormonat">‹</a><strong><?=e($mName($month))?></strong><a href="?tab=<?=$tab?>&amp;monat=<?=$d->modify('+1 month')->format('Y-m')?>" aria-label="Nächster Monat">›</a></nav>
<?php endif;
if($tab==='kennzahlen'):$k=gszCtlMonth($pdo,$month);$py=(new DateTimeImmutable($month.'-01'))->modify('-1 year')->format('Y-m');$v=gszCtlMonth($pdo,$py);
 $sent=$k['offers_sent'];$decided=$k['offers_won']+$k['offers_lost'];$quote=$decided?(int)round(100*$k['offers_won']/$decided):null;
 $cmp=function(int|float $a,int|float $b,bool $money=false)use($eur){if(!$b&&!$a)return '';$diff=$a-$b;$t=$money?$eur((int)$diff):(string)$diff;return '<small class="'.($diff>=0?'up':'down').'">'.($diff>0?'+':'').e($t).' zum Vorjahr</small>';};?>
<section class="ctl-kpis" aria-label="Kennzahlen <?=e($mName($month))?>">
 <div class="dk"><strong><?=e($eur($k['mrr']))?></strong><span>wiederkehrend / Monat</span><?=$cmp($k['mrr'],$v['mrr'],true)?></div>
 <div class="dk"><strong><?=$k['customers']?></strong><span>Kunden mit Vertrag</span><small><?=$k['contracts']?> Verträge aktiv</small></div>
 <div class="dk"><strong>+<?=$k['new_contracts']?> / −<?=$k['cancellations']?></strong><span>neue Verträge / Kündigungen</span></div>
 <div class="dk"><strong><?=$quote===null?'–':$quote.' %'?></strong><span>Angebotsquote</span><small><?=$sent?> versendet · <?=$k['offers_won']?> angenommen · <?=$k['offers_lost']?> abgelehnt</small></div>
 <div class="dk"><strong><?=e($hm($k['minutes']))?></strong><span>erfasste Stunden</span><small><?=$k['tasks_done']?> Termine erledigt</small><?=$cmp(round($k['minutes']/60),round($v['minutes']/60))?></div>
 <div class="dk"><strong><?=e($eur($k['lock_revenue']))?></strong><span>Schlüsseldienst</span><small><?=$k['lock_jobs']?> Einsätze</small><?=$cmp($k['lock_revenue'],$v['lock_revenue'],true)?></div>
 <div class="dk"><strong><?=$k['leads']?></strong><span>neue Anfragen</span><?=$cmp($k['leads'],$v['leads'])?></div>
 <div class="dk<?=$k['reaction']['n']&&$k['reaction']['within24']<80?' is-warn':''?>"><strong><?=$k['reaction']['n']?e(number_format((float)$k['reaction']['median_h'],1,',','')).' Std.':'–'?></strong><span>Reaktionszeit Meldungen</span><small><?=$k['reaction']['n']?$k['reaction']['within24'].' % binnen 24 Std. · '.$k['reaction']['n'].' bearbeitet':$k['reports'].' Meldungen'?></small></div>
</section>
<?php $hv=[];try{$q=$pdo->prepare("SELECT c.id,c.name FROM customers c WHERE EXISTS(SELECT 1 FROM defect_reports d JOIN properties p ON p.id=d.property_id WHERE p.customer_id=c.id AND d.handled_at IS NOT NULL AND d.created_at>=?) ORDER BY c.name LIMIT 50");$q->execute([(new DateTimeImmutable($month.'-01'))->modify('-5 months')->format('Y-m-d')]);foreach($q->fetchAll(PDO::FETCH_ASSOC) as $c)$hv[]=[$c['name'],gszCtlReaction($pdo,(new DateTimeImmutable($month.'-01'))->modify('-5 months')->format('Y-m-d'),(new DateTimeImmutable($month.'-01'))->format('Y-m-t'),null,(int)$c['id'])];}catch(Throwable $e){}
if($hv):?><article class="card"><h2>Reaktionszeit je Hausverwaltung <small class="muted">(letzte 6 Monate)</small></h2><table class="mini"><?php foreach($hv as [$n,$r]):?><tr><td><?=e($n)?></td><td class="num"><?=e(gszReactionText($r))?></td></tr><?php endforeach?></table><p class="hint">Gemessen von „Meldung eingegangen“ bis „übernommen“ oder „erledigt“. Steht auch im Monatsbericht für die Hausverwaltung.</p></article><?php endif?>
<p class="hint">Wiederkehrend = aktive Verträge mit Preis: Monatspreis, Jahrespreis ÷ 12, „je Einsatz“ × erledigte regelmäßige Termine. Schlüsseldienst = abgeschlossene Einsätze. Vorjahr: <?=e($mName($py))?>. Keine Buchhaltung – die echten Zahlen stehen in Lexware.</p>
<?php elseif($tab==='rentabilitaet'):$P=gszCtlProfitability($pdo,$month);$lab=['ok'=>'über Untergrenze','part'=>'knapp','bad'=>'unter Untergrenze','none'=>'keine Zeiten','wait'=>'Untergrenze fehlt'];?>
<?php if(!$S['min_rate']):?><div class="empty"><strong>Lege zuerst deine Untergrenze fest.</strong>Was muss eine Stunde mindestens bringen (Lohn, Fahrzeug, Material, Gewinn)? Unten unter „Annahmen“ eintragen.</div><?php endif?>
<p class="muted">Zeitraum <?=e($mName($P['months'][0]))?> – <?=e($mName($month))?> · Untergrenze <?=e($eur($S['min_rate'] ?: null))?>/Std. · Fahrzeit <?=$S['travel_min']?> Min. je Einsatztag</p>
<?php if(!$P['rows']):?><div class="empty"><strong>Noch keine Objekte mit aktivem Vertrag und Preis.</strong>Die Rentabilität rechnet Vertragspreis gegen Arbeits- und Fahrzeit.</div><?php else:?>
<div class="ctl-rows"><?php foreach($P['rows'] as $r):$pct=$S['min_rate']&&$r['rate']?min(150,(int)round(100*$r['rate']/$S['min_rate'])):0;?>
 <a class="card ctl-row" href="property.php?id=<?=$r['property_id']?>"><div><strong><?=e($r['name'])?></strong><small><?=e($eur($r['revenue']))?> Umsatz · <?=e($hm($r['work_min']))?> Arbeit<?=$r['measured_min']<$r['work_min']?' (davon '.e($hm($r['measured_min'])).' gemessen)':''?> + <?=e($hm($r['travel_min']))?> Fahrt · <?=$r['days']?> Einsatztage</small><?php if($pct):?><small class="meter ctl-<?=$r['status']?>" style="--p:<?=min(100,(int)round($pct/1.5))?>%"><i></i></small><?php endif?></div>
 <span class="ctl-rate"><b><?=$r['rate']===null?'–':e($eur($r['rate'])).'/Std.'?></b><span class="pill <?=['ok'=>'ok','part'=>'part','bad'=>'bad','none'=>'wait','wait'=>'wait'][$r['status']]?>"><?=e($lab[$r['status']])?></span></span></a>
<?php endforeach?></div><?php endif?>
<p class="hint">Arbeitszeit = Zeiten aus der Helfer-App; erledigte Termine ohne erfasste Zeit zählen mit ihrer geplanten Dauer (sonst <?=$S['default_min']?> Min.). „Knapp“ = bis 15 % über der Untergrenze. Das ist eine Schätzung zum Nachsteuern, keine Kostenrechnung.</p>
<?php elseif($tab==='kapazitaet'):$C=gszCtlCapacity($pdo);?>
<div class="ctl-rows"><?php foreach($C['weeks'] as $w):$f=new DateTimeImmutable($w['from']);$t=new DateTimeImmutable($w['to']);?>
 <a class="card ctl-row" href="planner.php?view=week&amp;date=<?=e($w['from'])?>"><div><strong>KW <?=$w['kw']?> · <?=$f->format('d.m.')?>–<?=$t->format('d.m.')?></strong><small><?=$w['tasks']?> Termine · <?=e($hm($w['minutes']))?> verplant von <?=$C['settings']['week_hours']?>:00 h · frei <?=e($hm(max(0,$C['settings']['week_hours']*60-$w['minutes'])))?></small><small class="meter ctl-<?=$w['status']?>" style="--p:<?=min(100,$w['pct'])?>%"><i></i></small></div>
 <span class="ctl-rate"><b><?=$w['pct']?> %</b><span class="pill <?=$w['status']?>"><?=$w['status']==='bad'?'überbucht':($w['status']==='part'?'fast voll':'passt')?></span></span></a>
<?php endforeach?></div>
<p class="hint">Verplant = offene Termine mit ihrer Dauer (ohne Angabe <?=$C['settings']['default_min']?> Min.) + <?=$C['settings']['travel_min']?> Min. Fahrt je Objekt und Tag. Verfügbar = <?=$C['settings']['week_hours']?> Stunden je Woche für alle zusammen (Annahme, unten änderbar). Schlüsseldienst-Einsätze sind nicht planbar und nicht enthalten.</p>
<?php else:$in=fn(string $k,string $d)=>isset($_GET[$k])&&$_GET[$k]!==''?(string)$_GET[$k]:$d;$mv=max(1,min(600,(int)$in('min','45')));$vis=max(0.25,min(31,(float)str_replace(',','.',$in('besuche','4.33'))));$tr=max(0,min(180,(int)$in('fahrt',(string)$S['travel_min'])));
 $rate=$S['min_rate'];if(isset($_GET['satz'])&&$_GET['satz']!=='')$rate=max(0,financeCents(str_replace(['€',' '],'',(string)$_GET['satz']),'de'));$R=$rate?gszCtlPrice($mv,$vis,$tr,$rate):null;?>
<form method="get" class="card"><input type="hidden" name="tab" value="rechner"><h2>Was muss das Objekt mindestens kosten?</h2><div class="form-grid">
 <label>Minuten je Einsatz<input name="min" type="number" min="1" max="600" value="<?=$mv?>" inputmode="numeric"></label>
 <label>Einsätze je Monat<input name="besuche" value="<?=e(str_replace('.',',',(string)$vis))?>" inputmode="decimal"><small class="muted">wöchentlich ≈ 4,33 · 14-täglich ≈ 2,17</small></label>
 <label>Fahrzeit je Einsatz (Min.)<input name="fahrt" type="number" min="0" max="180" value="<?=$tr?>" inputmode="numeric"></label>
 <label>Stundensatz (€)<input name="satz" value="<?=e($rate?str_replace('.',',',number_format($rate/100,2,'.','')):'')?>" inputmode="decimal" placeholder="z. B. 38,00"></label></div><button class="primary">Berechnen</button></form>
<?php if($R):?><article class="card ctl-result" aria-live="polite"><p class="ctl-big"><?=e($eur($R['price']))?> <small>pro Monat (netto, auf 5 € aufgerundet)</small></p><p class="muted"><?=e($hm($R['minutes']))?> im Monat inkl. Fahrt · ≈ <?=e($eur($R['per_visit']))?> je Einsatz · bei <?=e($eur($rate))?>/Std.</p><p><a class="btn small" href="angebote.php">Zu den Angeboten</a></p></article>
<?php else:?><div class="empty"><strong>Stundensatz fehlt.</strong>Trag ihn oben ein oder lege unten deine Untergrenze fest.</div><?php endif?>
<?php endif?>
<details class="card" id="einstellungen"<?=$tab!=='kennzahlen'&&!$S['min_rate']?' open':''?>><summary>Annahmen für die Auswertung</summary>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="tab" value="<?=e($tab)?>">
 <label>Untergrenze je Stunde (€)<input name="min_rate" value="<?=e($S['min_rate']?str_replace('.',',',number_format($S['min_rate']/100,2,'.','')):'')?>" inputmode="decimal" placeholder="z. B. 38,00"></label>
 <label>Fahrzeit je Einsatztag (Min.)<input name="travel_min" type="number" min="0" max="180" value="<?=$S['travel_min']?>"></label>
 <label>Dauer, wenn nichts geplant ist (Min.)<input name="default_min" type="number" min="5" max="480" value="<?=$S['default_min']?>"></label>
 <label>Verfügbare Stunden je Woche (alle zusammen)<input name="week_hours" type="number" min="1" max="400" value="<?=$S['week_hours']?>"></label>
 <div class="wide"><button class="primary">Speichern</button></div></form></details>
<?php gszPageEnd();
