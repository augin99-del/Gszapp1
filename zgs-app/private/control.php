<?php
declare(strict_types=1);
/**
 * Paket 4 – Steuerung (ohne neue Tabellen, nur Auswertung vorhandener Daten).
 * - Monatskennzahlen: wiederkehrender Monatsumsatz (aktive Verträge), neue Verträge, Kündigungen, Angebote, Stunden,
 *   Einsätze, Schlüsseldienst, Anfragen, Meldungen – mit Vorjahresmonat.
 * - Rentabilität je Objekt: Vertragsumsatz ÷ Stunden (Helfer-App-Zeiten, sonst geplante Dauer) + Fahrzeit je Einsatztag → €/Stunde.
 * - Reaktionszeit: Meldung eingegangen → übernommen/erledigt.
 * - Kapazität: geplante Stunden je Woche gegen verfügbare Stunden.
 * Annahmen (Fahrzeit, Standarddauer, Untergrenze, Wochenstunden) sind Einstellungen und werden so angezeigt.
 */
require_once __DIR__.'/leads.php';require_once __DIR__.'/money.php';
function gszCtlTz():DateTimeZone {return new DateTimeZone('Europe/Berlin');}
function gszCtlInt(PDO $pdo,string $k,int $def):int {$v=gszSetting($pdo,$k);return $v!==''&&is_numeric($v)?(int)$v:$def;}
function gszCtlSettings(PDO $pdo):array {$rate=gszCtlInt($pdo,'control_min_rate',0);if(!$rate&&($c=gszSetting($pdo,'calc_rate'))!==''&&is_numeric(str_replace(',','.',$c)))$rate=(int)round((float)str_replace(',','.',$c)*100);
 return ['min_rate'=>$rate,'travel_min'=>gszCtlInt($pdo,'control_travel_min',15),'default_min'=>gszCtlInt($pdo,'control_default_min',30),'week_hours'=>gszCtlInt($pdo,'control_week_hours',40)];}
function gszCtlSettingsSave(PDO $pdo,int $admin,array $in):void {
 $rate=trim((string)($in['min_rate']??''));gszSettingSet($pdo,'control_min_rate',$rate===''?'':(string)max(0,financeCents(str_replace(['€',' '],'',$rate),'de')));
 foreach(['travel_min'=>[0,180],'default_min'=>[5,480],'week_hours'=>[1,400]] as $k=>[$lo,$hi])if(isset($in[$k]))gszSettingSet($pdo,'control_'.$k,(string)max($lo,min($hi,(int)$in[$k])));
 gszAudit($pdo,$admin,'control_settings_saved',[]);
}
function gszCtlHas(PDO $pdo,string $marker):bool {try{$q=$pdo->prepare('SELECT COUNT(*) FROM app_migrations WHERE version=?');$q->execute([$marker]);return (bool)$q->fetchColumn();}catch(Throwable $e){return false;}}
function gszCtlRange(string $month):array {$f=$month.'-01';return [$f,(new DateTimeImmutable($f))->format('Y-m-t')];}
/** Monatswert eines Vertrags in Cent (je Einsatz: × erledigte Regeltermine im Monat). */
function gszCtlContractValue(PDO $pdo,array $c,string $month):int {
 if($c['price_cents']===null)return 0;[$f,$t]=gszCtlRange($month);$p=(int)$c['price_cents'];
 return match($c['price_period']){'year'=>intdiv($p,12),'visit'=>$c['property_id']?$p*(int)(function()use($pdo,$c,$f,$t){$q=$pdo->prepare('SELECT COUNT(*) FROM tasks WHERE property_id=? AND done=1 AND recurring_job_id IS NOT NULL AND COALESCE(completed_on,DATE(completed_at),due_date) BETWEEN ? AND ?');$q->execute([(int)$c['property_id'],$f,$t]);return (int)$q->fetchColumn();})():0,default=>$p};
}
function gszCtlActiveContracts(PDO $pdo,string $month):array {if(!gszCtlHas($pdo,'450_vertraege'))return [];[$f,$t]=gszCtlRange($month);
 $q=$pdo->prepare("SELECT * FROM property_contracts WHERE status IN('aktiv','gekuendigt','beendet') AND starts_on IS NOT NULL AND starts_on<=? AND (ends_on IS NULL OR ends_on>=?)");$q->execute([$t,$f]);return array_filter($q->fetchAll(PDO::FETCH_ASSOC),fn($c)=>!($c['status']==='beendet'&&!$c['ends_on']));}
/** Kennzahlen eines Monats. */
function gszCtlMonth(PDO $pdo,string $month):array {
 [$f,$t]=gszCtlRange($month);$one=function(string $sql,array $a=[])use($pdo){try{$q=$pdo->prepare($sql);$q->execute($a);return (int)$q->fetchColumn();}catch(Throwable $e){return 0;}};
 $contracts=gszCtlActiveContracts($pdo,$month);$mrr=0;foreach($contracts as $c)$mrr+=gszCtlContractValue($pdo,$c,$month);
 $customers=count(array_unique(array_filter(array_map(fn($c)=>$c['customer_id']?:('n:'.$c['client_name']),$contracts))));
 $k=['mrr'=>$mrr,'contracts'=>count($contracts),'customers'=>$customers,
  'new_contracts'=>gszCtlHas($pdo,'450_vertraege')?$one("SELECT COUNT(*) FROM property_contracts WHERE signed_on BETWEEN ? AND ?",[$f,$t]):0,
  'cancellations'=>gszCtlHas($pdo,'450_vertraege')?$one("SELECT COUNT(*) FROM property_contracts WHERE cancelled_on BETWEEN ? AND ?",[$f,$t]):0,
  'offers_sent'=>gszCtlHas($pdo,'460_angebote')?$one("SELECT COUNT(*) FROM offers WHERE sent_on BETWEEN ? AND ?",[$f,$t]):0,
  'offers_won'=>gszCtlHas($pdo,'460_angebote')?$one("SELECT COUNT(*) FROM offers WHERE status='angenommen' AND decided_on BETWEEN ? AND ?",[$f,$t]):0,
  'offers_lost'=>gszCtlHas($pdo,'460_angebote')?$one("SELECT COUNT(*) FROM offers WHERE status='abgelehnt' AND decided_on BETWEEN ? AND ?",[$f,$t]):0,
  'minutes'=>$one('SELECT COALESCE(SUM(duration_minutes),0) FROM work_logs WHERE performed_on BETWEEN ? AND ?',[$f,$t]),
  'tasks_done'=>$one('SELECT COUNT(*) FROM tasks WHERE done=1 AND COALESCE(completed_on,DATE(completed_at),due_date) BETWEEN ? AND ?',[$f,$t]),
  'lock_jobs'=>$one("SELECT COUNT(*) FROM lock_jobs WHERE job_date BETWEEN ? AND ? AND status='erledigt'",[$f,$t]),
  'lock_revenue'=>$one('SELECT COALESCE(SUM(amount_cents),0) FROM lock_jobs WHERE job_date BETWEEN ? AND ? AND status=\'erledigt\'',[$f,$t]),
  'leads'=>$one("SELECT COUNT(*) FROM leads WHERE DATE(created_at) BETWEEN ? AND ? AND COALESCE(note,'')<>?",[$f,$t,GSZ_LEAD_DELETED]),
  'reports'=>$one('SELECT COUNT(*) FROM defect_reports WHERE DATE(created_at) BETWEEN ? AND ?',[$f,$t])];
 $k['reaction']=gszCtlReaction($pdo,$f,$t);return $k;
}
/** Reaktionszeit Meldungen (Stunden): Median und Anteil binnen 24 h. */
function gszCtlReaction(PDO $pdo,string $from,string $to,?int $property=null,?int $customer=null):array {
 $sql='SELECT TIMESTAMPDIFF(MINUTE,d.created_at,d.handled_at) m FROM defect_reports d JOIN properties p ON p.id=d.property_id WHERE d.handled_at IS NOT NULL AND DATE(d.created_at) BETWEEN ? AND ?';$a=[$from,$to];
 if($property){$sql.=' AND d.property_id=?';$a[]=$property;}if($customer){$sql.=' AND p.customer_id=?';$a[]=$customer;}
 try{$q=$pdo->prepare($sql);$q->execute($a);$m=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));}catch(Throwable $e){$m=[];}
 if(!$m)return ['n'=>0,'median_h'=>null,'within24'=>null];sort($m);$c=count($m);$med=$c%2?$m[intdiv($c,2)]:intdiv($m[$c/2-1]+$m[$c/2],2);
 return ['n'=>$c,'median_h'=>round($med/60,1),'within24'=>(int)round(100*count(array_filter($m,fn($x)=>$x<=1440))/$c)];
}
/** Rentabilität je Objekt über $months Monate bis einschließlich $month. */
function gszCtlProfitability(PDO $pdo,string $month,int $months=3):array {
 $s=gszCtlSettings($pdo);$end=new DateTimeImmutable($month.'-01');$ms=[];for($i=$months-1;$i>=0;$i--)$ms[]=$end->modify("-$i months")->format('Y-m');
 $from=$ms[0].'-01';$to=$end->format('Y-m-t');$rev=[];$names=[];
 foreach($ms as $m)foreach(gszCtlActiveContracts($pdo,$m) as $c){if(!$c['property_id'])continue;$pid=(int)$c['property_id'];$rev[$pid]=($rev[$pid]??0)+gszCtlContractValue($pdo,$c,$m);$names[$pid]=$c['object_name'];}
 $out=[];$log=$pdo->prepare('SELECT COALESCE(SUM(duration_minutes),0) m,COUNT(DISTINCT performed_on) d FROM work_logs WHERE property_id=? AND performed_on BETWEEN ? AND ?');
 $plan=$pdo->prepare('SELECT COALESCE(SUM(COALESCE(t.duration_minutes,r.duration_minutes,?)),0) m,COUNT(DISTINCT COALESCE(t.completed_on,t.due_date)) d FROM tasks t LEFT JOIN recurring_jobs r ON r.id=t.recurring_job_id WHERE t.property_id=? AND t.done=1 AND COALESCE(t.completed_on,DATE(t.completed_at),t.due_date) BETWEEN ? AND ? AND NOT EXISTS(SELECT 1 FROM work_logs w WHERE w.task_id=t.id)');
 foreach($rev as $pid=>$cents){$log->execute([$pid,$from,$to]);$l=$log->fetch(PDO::FETCH_ASSOC);$plan->execute([$s['default_min'],$pid,$from,$to]);$pl=$plan->fetch(PDO::FETCH_ASSOC);
  $work=(int)$l['m']+(int)$pl['m'];$days=(int)$l['d']+(int)$pl['d'];$travel=$days*$s['travel_min'];$min=$work+$travel;
  $rate=$min>0?(int)round($cents*60/$min):null;$out[]=['property_id'=>$pid,'name'=>$names[$pid],'revenue'=>$cents,'work_min'=>$work,'measured_min'=>(int)$l['m'],'travel_min'=>$travel,'days'=>$days,'rate'=>$rate,
   'status'=>$rate===null?'none':($s['min_rate']?($rate<$s['min_rate']?'bad':($rate<$s['min_rate']*1.15?'part':'ok')):'wait')];}
 usort($out,fn($a,$b)=>[$a['rate']===null,$a['rate']??0]<=>[$b['rate']===null,$b['rate']??0]);return ['rows'=>$out,'months'=>$ms,'settings'=>$s];
}
/** Kapazität: geplante Stunden je Woche (offene Aufgaben) gegen verfügbare Stunden. */
function gszCtlCapacity(PDO $pdo,int $weeks=4,?DateTimeImmutable $today=null):array {
 $s=gszCtlSettings($pdo);$today??=new DateTimeImmutable('today',gszCtlTz());$mon=$today->modify('monday this week');$out=[];
 $q=$pdo->prepare('SELECT COALESCE(SUM(COALESCE(t.duration_minutes,r.duration_minutes,?)),0) m,COUNT(*) n,COUNT(DISTINCT CONCAT(t.due_date,"-",COALESCE(t.property_id,0))) stops FROM tasks t LEFT JOIN recurring_jobs r ON r.id=t.recurring_job_id WHERE t.done=0 AND t.due_date BETWEEN ? AND ?');
 for($i=0;$i<$weeks;$i++){$a=$mon->modify("+$i weeks");$b=$a->modify('+6 days');$q->execute([$s['default_min'],$a->format('Y-m-d'),$b->format('Y-m-d')]);$r=$q->fetch(PDO::FETCH_ASSOC);$min=(int)$r['m']+(int)$r['stops']*$s['travel_min'];
  $pct=$s['week_hours']?(int)round(100*$min/($s['week_hours']*60)):0;$out[]=['from'=>$a->format('Y-m-d'),'to'=>$b->format('Y-m-d'),'kw'=>(int)$a->format('W'),'tasks'=>(int)$r['n'],'minutes'=>$min,'pct'=>$pct,'status'=>$pct>100?'bad':($pct>85?'part':'ok')];}
 return ['weeks'=>$out,'settings'=>$s];
}
/** Preis-Rechner: Mindestpreis pro Monat für eine Untergrenze in €/Stunde. */
function gszCtlPrice(int $minutesPerVisit,float $visitsPerMonth,int $travelMin,int $rateCents):array {
 $min=(int)round(($minutesPerVisit+$travelMin)*$visitsPerMonth);$p=(int)(ceil($min*$rateCents/60/500)*500);return ['minutes'=>$min,'price'=>$p,'per_visit'=>$visitsPerMonth>0?(int)round($p/$visitsPerMonth):0];
}
/** Hinweis für „Heute“: Objekte unter der Untergrenze (einmal im Monat sinnvoll – erscheint vom 1. bis 7.). */
function gszCtlAttention(PDO $pdo,?DateTimeImmutable $today=null):array {
 $today??=new DateTimeImmutable('today',gszCtlTz());if((int)$today->format('j')>7)return [];$s=gszCtlSettings($pdo);if(!$s['min_rate'])return [];
 try{$p=gszCtlProfitability($pdo,$today->modify('first day of last month')->format('Y-m'));}catch(Throwable $e){return [];}
 $bad=array_filter($p['rows'],fn($r)=>$r['status']==='bad');return $bad?[['steuerung.php?tab=rentabilitaet',count($bad)===1?'1 Objekt unter deiner Untergrenze ('.reset($bad)['name'].') – Preis prüfen':count($bad).' Objekte unter deiner Untergrenze – Preise prüfen']]:[];
}
/** „im Mittel 3,5 Std. · 80 % binnen 24 Std. (5 Meldungen)“ – Median, gemessen bis „übernommen“ oder „erledigt“. */
function gszReactionText(array $r):string {if(empty($r['n']))return 'noch keine bearbeiteten Meldungen';$h=(float)$r['median_h'];
 $t=$h<1?((int)round($h*60)).' Min.':number_format($h,1,',','').' Std.';return 'im Mittel '.$t.' · '.$r['within24'].' % binnen 24 Std. ('.$r['n'].($r['n']===1?' Meldung':' Meldungen').')';}
