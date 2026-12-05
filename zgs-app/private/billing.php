<?php
declare(strict_types=1);
/**
 * Schema 470: Abrechnungsliste. Zeigt je Monat, wem welche Rechnung über wie viel zu schreiben ist – die Rechnung selbst entsteht in Lexware.
 * Quellen: aktive Verträge (monatlich, jährlich im Startmonat, je Einsatz × erledigte Regeltermine), einmalige Positionen aus
 * angenommenen Angeboten (bis abgehakt), „Rechnung offen“ aus der Merkliste (inkl. Schlüsseldienst auf Rechnung).
 * Abgehakt wird je Kunde („in Lexware erstellt“); Merklisten-Posten werden dabei dort ebenfalls erledigt.
 */
require_once __DIR__.'/offers.php';

function gszBillingReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='470_abrechnung'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszBillingMonth(string $m):string {if(!preg_match('/^(\d{4})-(\d{2})$/D',$m,$x)||(int)$x[2]<1||(int)$x[2]>12||(int)$x[1]<2000||(int)$x[1]>2100)throw new InvalidArgumentException('Monat ungültig.');return $m;}
function gszBillingMonthName(string $m):string {require_once __DIR__.'/day_view.php';return GSZ_MONTHS[(int)substr($m,5,2)].' '.substr($m,0,4);}
function gszBillingMarks(PDO $pdo,string $period):array {$q=$pdo->prepare('SELECT item_key,done_at FROM billing_marks WHERE period=?');$q->execute([$period]);return array_column($q->fetchAll(PDO::FETCH_ASSOC),'done_at','item_key');}

/**
 * Alle Posten eines Monats. Jeder Posten: key, group (Kunde), address, object, text, qty, unit, amount, vat, badges[], link, done.
 * Zusätzlich 'warnings': Verträge ohne Preis, Objekte mit regelmäßigen Arbeiten ohne aktiven Vertrag.
 */
function gszBillingItems(PDO $pdo,string $month):array {
 $month=gszBillingMonth($month);$ms=$month.'-01';$me=(new DateTimeImmutable($ms))->format('Y-m-t');$marks=gszBillingMarks($pdo,$month);$items=[];$warn=[];
 // 1) Verträge
 $q=$pdo->prepare("SELECT c.*,p.name property_name FROM property_contracts c LEFT JOIN properties p ON p.id=c.property_id WHERE c.status IN('aktiv','gekuendigt','beendet') AND c.starts_on IS NOT NULL AND c.starts_on<=? AND (c.ends_on IS NULL OR c.ends_on>=?) ORDER BY c.client_name,c.object_name,c.id");
 $q->execute([$me,$ms]);$visitQ=$pdo->prepare("SELECT COUNT(*) FROM tasks WHERE property_id=? AND done=1 AND recurring_job_id IS NOT NULL AND COALESCE(completed_on,DATE(completed_at),due_date) BETWEEN ? AND ?");
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $c){
  if($c['status']==='beendet'&&!$c['ends_on'])continue;
  $obj=$c['object_name']?:(string)$c['property_name'];$base=['group'=>(string)$c['client_name'],'address'=>(string)$c['client_address'],'object'=>$obj,'vat'=>$c['vat_mode'],'link'=>'vertrag.php?id='.(int)$c['id']];
  if($c['price_cents']===null){$warn[]=['vertrag.php?id='.(int)$c['id'],'Vertrag '.$obj.' ('.$c['client_name'].') hat keinen Preis – nicht in der Liste'];continue;}
  $badges=[];if(substr((string)$c['starts_on'],0,7)===$month)$badges[]='neu';if($c['ends_on']&&substr((string)$c['ends_on'],0,7)===$month)$badges[]='letzter Monat';
  $partial=($c['starts_on']>$ms)||($c['ends_on']&&$c['ends_on']<$me);
  $first=trim(strtok((string)$c['services'],"\n")?:'Gebäudeservice');$svc=count(array_filter(explode("\n",(string)$c['services'])))>1?$first.' u. a.':$first;
  if($c['price_period']==='month'){$key='contract:'.(int)$c['id'];$items[]=$base+['key'=>$key,'text'=>$svc.' – Pauschale '.gszBillingMonthName($month),'qty'=>1,'unit'=>(int)$c['price_cents'],'amount'=>(int)$c['price_cents'],'badges'=>$partial?array_merge($badges,['anteilig prüfen']):$badges,'done'=>isset($marks[$key])];}
  elseif($c['price_period']==='year'){$diff=((int)substr($month,0,4)*12+(int)substr($month,5,2))-((int)substr($c['starts_on'],0,4)*12+(int)substr($c['starts_on'],5,2));
   if($diff>=0&&$diff%12===0){$key='contract:'.(int)$c['id'];$items[]=$base+['key'=>$key,'text'=>$svc.' – Jahrespauschale','qty'=>1,'unit'=>(int)$c['price_cents'],'amount'=>(int)$c['price_cents'],'badges'=>$badges,'done'=>isset($marks[$key])];}}
  else{$n=0;if($c['property_id']){$visitQ->execute([(int)$c['property_id'],max($ms,(string)$c['starts_on']),$c['ends_on']?min($me,(string)$c['ends_on']):$me]);$n=(int)$visitQ->fetchColumn();}
   $key='visits:'.(int)$c['id'];$items[]=$base+['key'=>$key,'text'=>$svc.' – '.($n===1?'1 Einsatz':$n.' Einsätze').' laut erledigten Terminen','qty'=>$n,'unit'=>(int)$c['price_cents'],'amount'=>$n*(int)$c['price_cents'],'badges'=>$n?$badges:array_merge($badges,['keine Einsätze']),'done'=>isset($marks[$key])];}
 }
 // 2) Einmalige Positionen aus angenommenen Angeboten (bis sie in irgendeinem Monat abgehakt sind)
 try{$q=$pdo->prepare("SELECT o.* FROM offers o WHERE o.status='angenommen' AND o.decided_on<=? ORDER BY o.decided_on,o.id");$q->execute([$me]);$mk=$pdo->prepare('SELECT period FROM billing_marks WHERE item_key=? LIMIT 1');
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $o){$once=array_values(array_filter(gszOfferItems($o),fn($i)=>($i['per']??'')==='once'&&isset($i['p'])&&$i['p']!==null));if(!$once)continue;
   $key='offer:'.(int)$o['id'];$mk->execute([$key]);$period=$mk->fetchColumn();if($period!==false&&$period!==$month)continue;
   foreach($once as $n=>$i)$items[]=['key'=>$key,'group'=>(string)$o['client_name'],'address'=>(string)$o['client_address'],'object'=>(string)$o['object_name'],'vat'=>$o['vat_mode'],'link'=>'angebot.php?id='.(int)$o['id'],'text'=>$i['t'].' (einmalig, '.gszOfferNo($o).')','qty'=>1,'unit'=>(int)$i['p'],'amount'=>(int)$i['p'],'badges'=>substr((string)$o['decided_on'],0,7)<$month&&$period===false?['aus Vormonat']:[],'done'=>$period===$month];}}catch(Throwable $e){}
 // 3) „Rechnung offen“ aus der Merkliste (offen, oder in diesem Monat erledigt)
 try{$q=$pdo->prepare("SELECT n.*,p.name property_name,c.name customer_name,j.amount_cents lock_amount,j.customer lock_customer FROM quick_notes n LEFT JOIN properties p ON p.id=n.property_id LEFT JOIN customers c ON c.id=p.customer_id LEFT JOIN lock_jobs j ON j.note_id=n.id WHERE n.kind='invoice' AND DATE(n.created_at)<=? AND (n.done_at IS NULL OR (n.done_at BETWEEN ? AND ? AND NOT EXISTS(SELECT 1 FROM billing_marks b WHERE b.item_key=CONCAT('note:',n.id) AND b.period<>?)) OR EXISTS(SELECT 1 FROM billing_marks b WHERE b.item_key=CONCAT('note:',n.id) AND b.period=?)) ORDER BY n.created_at,n.id");
  // Abgehakt gilt für den Abrechnungsmonat, in dem abgehakt wurde (billing_marks), nicht für das Datum des Abhakens.
  $q->execute([$me,$ms.' 00:00:00',$me.' 23:59:59',$month,$month]);
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $n){$g=trim((string)($n['customer_name']?:$n['lock_customer']?:''));$amt=$n['lock_amount']!==null?(int)$n['lock_amount']:null;
   $items[]=['key'=>'note:'.(int)$n['id'],'group'=>$g!==''?$g:'Einzelposten aus der Merkliste','address'=>'','object'=>(string)($n['property_name']??''),'vat'=>'inkl','link'=>'notes.php','text'=>(string)$n['title'].(trim((string)$n['note'])!==''?' – '.mb_strimwidth((string)$n['note'],0,80,'…'):''),'qty'=>1,'unit'=>$amt,'amount'=>$amt,'badges'=>$n['lock_amount']!==null?['Schlüsseldienst']:['Betrag eintragen'],'done'=>$n['done_at']!==null];}}catch(Throwable $e){}
 // Warnung: Objekte mit regelmäßigen Arbeiten, aber ohne laufenden Vertrag
 try{$q=$pdo->prepare("SELECT p.id,p.name FROM properties p WHERE EXISTS(SELECT 1 FROM recurring_jobs r WHERE r.property_id=p.id AND r.active=1) AND NOT EXISTS(SELECT 1 FROM property_contracts c WHERE c.property_id=p.id AND c.status IN('aktiv','gekuendigt') AND c.starts_on<=?) ORDER BY p.name LIMIT 200");$q->execute([$me]);$no=$q->fetchAll(PDO::FETCH_ASSOC);
  if($no)$warn[]=['vertraege.php',count($no)===1?'1 Objekt mit regelmäßigen Arbeiten hat keinen aktiven Vertrag ('.$no[0]['name'].') – fehlt in der Liste':count($no).' Objekte mit regelmäßigen Arbeiten haben keinen aktiven Vertrag ('.implode(', ',array_slice(array_column($no,'name'),0,3)).(count($no)>3?' …':'').') – fehlen in der Liste'];}catch(Throwable $e){}
 return ['month'=>$month,'items'=>$items,'warnings'=>$warn];
}
/** Gruppiert nach Kunde: [['name','address','lines'=>[],'sum','done','keys'=>[]], …] – offene zuerst. */
function gszBillingGroups(array $items):array {
 $g=[];foreach($items as $i){$k=mb_strtolower(trim($i['group']));$g[$k]??=['name'=>$i['group'],'address'=>$i['address'],'lines'=>[],'sum'=>0,'open'=>0,'unknown'=>false,'keys'=>[]];$g[$k]['lines'][]=$i;$g[$k]['sum']+=(int)($i['amount']??0);if($i['amount']===null)$g[$k]['unknown']=true;if(!$i['done'])$g[$k]['open']++;if($g[$k]['address']===''&&$i['address']!=='')$g[$k]['address']=$i['address'];$g[$k]['keys'][$i['key']]=true;}
 foreach($g as &$x){$x['done']=$x['open']===0;$x['keys']=array_keys($x['keys']);}unset($x);
 usort($g,fn($a,$b)=>[$a['done'],mb_strtolower($a['name'])]<=>[$b['done'],mb_strtolower($b['name'])]);return $g;
}
function gszBillingSummary(array $items):array {$g=gszBillingGroups($items);$open=array_filter($g,fn($x)=>!$x['done']);return ['customers'=>count($g),'open'=>count($open),'sum'=>array_sum(array_map(fn($i)=>(int)($i['amount']??0),$items)),'open_sum'=>array_sum(array_map(fn($x)=>$x['sum'],$open))];}
/** Abhaken/zurücknehmen: alle Posten eines Kunden (nur Schlüssel, die in diesem Monat wirklich vorkommen). */
function gszBillingMark(PDO $pdo,int $admin,string $month,array $keys,bool $done):int {
 $data=gszBillingItems($pdo,$month);$valid=[];foreach($data['items'] as $i)$valid[$i['key']]=$i;$n=0;
 foreach(array_unique($keys) as $k){$k=(string)$k;if(!isset($valid[$k]))continue;$i=$valid[$k];
  if(str_starts_with($k,'note:')){$pdo->prepare('UPDATE quick_notes SET done_at=IF(?,COALESCE(done_at,NOW()),NULL),row_version=row_version+1 WHERE id=? AND kind=\'invoice\'')->execute([$done?1:0,(int)substr($k,5)]);
   if($done)$pdo->prepare('INSERT IGNORE INTO billing_marks(period,item_key,amount_cents,label,admin_id) VALUES(?,?,?,?,?)')->execute([$month,$k,$i['amount'],mb_substr($i['group'].' · '.$i['text'],0,255),$admin]);else $pdo->prepare('DELETE FROM billing_marks WHERE item_key=?')->execute([$k]);$n++;continue;}
  if($done){$pdo->prepare('INSERT IGNORE INTO billing_marks(period,item_key,amount_cents,label,admin_id) VALUES(?,?,?,?,?)')->execute([$month,$k,$i['amount'],mb_substr($i['group'].' · '.$i['text'],0,255),$admin]);}
  else $pdo->prepare('DELETE FROM billing_marks WHERE period=? AND item_key=?')->execute([$month,$k]);$n++;}
 gszAudit($pdo,$admin,$done?'billing_marked':'billing_unmarked',['month'=>$month,'keys'=>count($keys)]);return $n;
}
/** CSV für Lexware/Steuerbüro: eine Zeile je Posten. */
function gszBillingCsv(array $data):string {
 require_once __DIR__.'/export_core.php';$rows=[];$eur=fn(?int $c)=>$c===null?'':number_format($c/100,2,',','');
 foreach($data['items'] as $i)$rows[]=[gszBillingMonthName($data['month']),$i['group'],str_replace("\n",', ',$i['address']),$i['object'],$i['text'],(string)$i['qty'],$eur($i['unit']),$eur($i['amount']),['zzgl'=>'netto zzgl. USt','inkl'=>'brutto inkl. USt','none'=>'ohne USt (§ 19)'][$i['vat']]??'',$i['done']?'erstellt':'offen'];
 return gszCsv(['Monat','Kunde','Rechnungsanschrift','Objekt','Leistung','Menge','Einzelpreis EUR','Betrag EUR','Steuer','Status'],$rows);
}
/** Hinweis für „Heute“: vom 1. bis 15. eines Monats, solange im Vormonat noch Rechnungen offen sind. */
function gszBillingAttention(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszBillingReady($pdo))return [];$today??=new DateTimeImmutable('today');if((int)$today->format('j')>15)return [];$prev=$today->modify('first day of last month')->format('Y-m');
 try{$s=gszBillingSummary(gszBillingItems($pdo,$prev)['items']);}catch(Throwable $e){return [];}
 return $s['open']?[['abrechnung.php?monat='.$prev,'Abrechnung '.gszBillingMonthName($prev).': '.($s['open']===1?'1 Rechnung':$s['open'].' Rechnungen').' in Lexware schreiben ('.moneyDisplay($s['open_sum']).')']]:[];
}
