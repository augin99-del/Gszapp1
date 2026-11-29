<?php
declare(strict_types=1);
/**
 * Schema 480: Einsatz-Nachweis.
 * - Checklisten je Objekt (für alle Einsätze oder je regelmäßiger Arbeit), abgehakt in der Helfer-App.
 * - Streuprotokoll: aus der Helfer-App (Winterdienst-Aufgaben) oder von Hand; „bis 06:00 erledigt“ wird geprüft.
 * - Mängel durch Helfer: Foto + Text → Meldung am Objekt (sichtbar im Portal der Hausverwaltung).
 * - Leistungsnachweis: Monatsbericht je Objekt, am Monatsersten je Kunde als Mail-Entwurf mit PDF(s) vorbereitet.
 */
require_once __DIR__.'/reports.php';require_once __DIR__.'/leads.php';
const GSZ_WINTER_RE='/winter|streu|räum|glätte|schnee/iu';
const GSZ_WINTER_MATERIAL=['salz'=>'Streusalz','splitt'=>'Splitt','granulat'=>'Granulat','sand'=>'Sand','ohne'=>'nur geräumt','sonstiges'=>'Sonstiges'];

function gszProofReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='480_nachweis'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszIsWinterTitle(string $t):bool {return (bool)preg_match(GSZ_WINTER_RE,$t);}
function gszProofTz():DateTimeZone {return new DateTimeZone('Europe/Berlin');}
function gszProofText(mixed $v,int $max):string {return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',(string)$v)??''),0,$max);}

/* ---------- Checklisten ---------- */
/** Aktive Punkte für einen Einsatz: allgemeine Punkte des Objekts + Punkte der regelmäßigen Arbeit. */
function gszChecklist(PDO $pdo,int $property,?int $rule=null):array {
 $q=$pdo->prepare('SELECT * FROM checklist_items WHERE property_id=? AND active=1 AND (recurring_job_id IS NULL'.($rule?' OR recurring_job_id=?':'').') ORDER BY recurring_job_id IS NOT NULL,sort_order,id');$q->execute($rule?[$property,$rule]:[$property]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
/** Alle Listen eines Objekts: [rule_id|0 => [items]] */
function gszChecklistAll(PDO $pdo,int $property):array {$q=$pdo->prepare('SELECT * FROM checklist_items WHERE property_id=? AND active=1 ORDER BY sort_order,id');$q->execute([$property]);$o=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$o[(int)$r['recurring_job_id']][]=$r;return $o;}
/** Speichert eine Liste (eine Zeile = ein Punkt). Alte Punkte bleiben in vergangenen Nachweisen erhalten (nur deaktiviert). */
function gszChecklistSave(PDO $pdo,int $admin,int $property,?int $rule,string $lines):int {
 $q=$pdo->prepare('SELECT COUNT(*) FROM properties WHERE id=?');$q->execute([$property]);if(!(int)$q->fetchColumn())throw new RuntimeException('Objekt nicht gefunden.');
 if($rule){$q=$pdo->prepare('SELECT COUNT(*) FROM recurring_jobs WHERE id=? AND property_id=?');$q->execute([$rule,$property]);if(!(int)$q->fetchColumn())throw new RuntimeException('Regelmäßige Arbeit gehört nicht zum Objekt.');}
 $items=array_values(array_unique(array_filter(array_map(fn($l)=>gszProofText(ltrim($l,"-•* \t"),190),preg_split('/\r?\n/',$lines)?:[]))));if(count($items)>30)throw new InvalidArgumentException('Höchstens 30 Punkte je Liste.');
 $pdo->beginTransaction();try{
  $pdo->prepare('UPDATE checklist_items SET active=0 WHERE property_id=? AND '.($rule?'recurring_job_id=?':'recurring_job_id IS NULL'))->execute($rule?[$property,$rule]:[$property]);
  $ins=$pdo->prepare('INSERT INTO checklist_items(property_id,recurring_job_id,label,sort_order) VALUES(?,?,?,?)');foreach($items as $i=>$l)$ins->execute([$property,$rule,$l,$i+1]);
  $pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 gszAudit($pdo,$admin,'checklist_saved',['property'=>$property,'rule'=>$rule,'items'=>count($items)]);return count($items);
}
/** Checkliste eines Einsatzes in der Helfer-App, mit Haken. */
function gszWorkerChecklist(PDO $pdo,int $worker,int $log):array {
 $q=$pdo->prepare('SELECT w.*,t.recurring_job_id FROM work_logs w LEFT JOIN tasks t ON t.id=w.task_id WHERE w.id=? AND w.worker_id=?');$q->execute([$log,$worker]);$l=$q->fetch(PDO::FETCH_ASSOC);if(!$l)return [];
 $done=[];$c=$pdo->prepare('SELECT item_id,done FROM work_log_checks WHERE work_log_id=?');$c->execute([$log]);foreach($c->fetchAll(PDO::FETCH_ASSOC) as $r)$done[(int)$r['item_id']]=(int)$r['done'];
 return array_map(fn($i)=>$i+['done'=>($done[(int)$i['id']]??0)===1],gszChecklist($pdo,(int)$l['property_id'],$l['recurring_job_id']?(int)$l['recurring_job_id']:null));
}
function gszWorkerCheck(PDO $pdo,int $worker,int $log,int $item,bool $done):void {
 $q=$pdo->prepare('SELECT ended_at FROM work_logs WHERE id=? AND worker_id=?');$q->execute([$log,$worker]);$l=$q->fetch(PDO::FETCH_ASSOC);if(!$l)throw new RuntimeException('Nachweis nicht gefunden.');if($l['ended_at'])throw new RuntimeException('Dieser Einsatz ist schon abgeschlossen.');
 $it=null;foreach(gszWorkerChecklist($pdo,$worker,$log) as $i)if((int)$i['id']===$item)$it=$i;if(!$it)throw new RuntimeException('Punkt gehört nicht zu diesem Einsatz.');
 $pdo->prepare('INSERT INTO work_log_checks(work_log_id,item_id,label,done) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE done=VALUES(done),label=VALUES(label)')->execute([$log,$item,$it['label'],$done?1:0]);
}
/** Beim „Fertig“: alle Punkte der Liste festschreiben (auch nicht abgehakte, damit der Nachweis offen zeigt, was fehlt). */
function gszChecklistSeal(PDO $pdo,int $worker,int $log):array {
 $all=gszWorkerChecklist($pdo,$worker,$log);$ins=$pdo->prepare('INSERT IGNORE INTO work_log_checks(work_log_id,item_id,label,done) VALUES(?,?,?,0)');foreach($all as $i)if(!$i['done'])$ins->execute([$log,(int)$i['id'],$i['label']]);
 return ['total'=>count($all),'done'=>count(array_filter($all,fn($i)=>$i['done']))];
}

/* ---------- Mängel durch Helfer ---------- */
function gszWorkerDefect(PDO $pdo,int $worker,int $task,array $in,?array $photo=null):int {
 $q=$pdo->prepare('SELECT t.*,p.name property_name FROM tasks t JOIN properties p ON p.id=t.property_id WHERE t.id=? AND t.assigned_worker_id=?');$q->execute([$task,$worker]);$t=$q->fetch(PDO::FETCH_ASSOC);if(!$t)throw new RuntimeException('Diese Aufgabe ist dir nicht zugeteilt.');
 $msg=gszProofText($in['message']??'',1900);if(mb_strlen($msg)<3)throw new RuntimeException('Bitte kurz beschreiben, was kaputt ist.');$loc=gszProofText($in['location']??'',120);
 $w=$pdo->prepare('SELECT name FROM operations_workers WHERE id=?');$w->execute([$worker]);$name=(string)$w->fetchColumn();
 $file=null;$mime=null;if(is_array($photo)&&($photo['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)[$file,$mime]=gszStoreCleanPhoto($photo,gszDefectPhotoDir());
 try{$pdo->prepare("INSERT INTO defect_reports(property_id,location,message,contact,photo_name,photo_mime,source,worker_id,task_id) VALUES(?,?,?,?,?,?,'helfer',?,?)")->execute([(int)$t['property_id'],$loc,$msg,mb_substr('Helfer: '.$name,0,190),$file,$mime,$worker,$task]);}
 catch(Throwable $e){if($p=gszDefectPhotoPath($file))@unlink($p);throw $e;}
 $id=(int)$pdo->lastInsertId();gszAudit($pdo,null,'defect_by_worker',['id'=>$id,'worker'=>$worker,'task'=>$task]);
 try{require_once __DIR__.'/push.php';gszPushNotify($pdo,'reports','defect:'.$id,'🛠 Mangel vom Helfer: '.$t['property_name'],mb_strimwidth(($loc!==''?$loc.': ':'').$msg,0,140,'…'),'meldungen.php#meldung-'.$id);}catch(Throwable $e){}
 return $id;
}

/* ---------- Streuprotokoll ---------- */
function gszWinterDeadline(PDO $pdo):string {$v=gszSetting($pdo,'winter_deadline');return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$v)?$v:'06:00';}
/** Zu spät, wenn am Einsatztag nach der Frist fertig (oder an einem späteren Tag). */
function gszWinterIsLate(string $day,DateTimeImmutable $finishedLocal,string $deadline):bool {$d=$finishedLocal->format('Y-m-d');return $d>$day||($d===$day&&$finishedLocal->format('H:i')>$deadline);}
/** Aktuelle amtliche Warnung als Text für das Protokoll (falls vorhanden). */
function gszWinterWeatherNow(PDO $pdo):string {try{$q=$pdo->query("SELECT event,headline FROM weather_alerts WHERE winter>=1 AND (onset IS NULL OR onset<=UTC_TIMESTAMP()+INTERVAL 12 HOUR) AND (expires IS NULL OR expires>UTC_TIMESTAMP()-INTERVAL 6 HOUR) ORDER BY winter DESC,onset LIMIT 1");$a=$q->fetch(PDO::FETCH_ASSOC);return $a?mb_substr('DWD: '.mb_convert_case(mb_strtolower((string)$a['event']),MB_CASE_TITLE),0,190):'';}catch(Throwable $e){return '';}}
function gszWinterInput(array $in):array {
 $mat=(string)($in['material']??'');if(!isset(GSZ_WINTER_MATERIAL[$mat]))$mat='';$cleared=!empty($in['cleared']);$gritted=!empty($in['gritted']);
 if(!$cleared&&!$gritted)throw new InvalidArgumentException('Bitte angeben: geräumt und/oder gestreut.');if($gritted&&($mat===''||$mat==='ohne'))throw new InvalidArgumentException('Bitte das Streumittel wählen.');
 return ['cleared'=>$cleared?1:0,'gritted'=>$gritted?1:0,'material'=>$mat,'areas'=>gszProofText($in['areas']??'',300),'note'=>gszProofText($in['winter_note']??$in['note']??'',1000)];
}
/** Aus der Helfer-App (beim „Fertig“ einer Winterdienst-Aufgabe). */
function gszWinterFromWorker(PDO $pdo,int $worker,int $log,array $in):int {
 $q=$pdo->prepare('SELECT w.*,t.due_date,t.title,o.name worker_name FROM work_logs w LEFT JOIN tasks t ON t.id=w.task_id LEFT JOIN operations_workers o ON o.id=w.worker_id WHERE w.id=? AND w.worker_id=?');$q->execute([$log,$worker]);$l=$q->fetch(PDO::FETCH_ASSOC);if(!$l)throw new RuntimeException('Nachweis nicht gefunden.');
 $v=gszWinterInput($in);$tz=gszProofTz();$end=$l['ended_at']?(new DateTimeImmutable($l['ended_at'].' UTC'))->setTimezone($tz):new DateTimeImmutable('now',$tz);$day=(string)($l['due_date']?:$l['performed_on']);
 if($day>$end->format('Y-m-d'))$day=$end->format('Y-m-d');$dl=gszWinterDeadline($pdo);
 $pdo->prepare('INSERT INTO winter_logs(property_id,task_id,work_log_id,worker_id,person,day,started_at,finished_at,cleared,gritted,material,areas,weather,deadline,late,note) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE cleared=VALUES(cleared),gritted=VALUES(gritted),material=VALUES(material),areas=VALUES(areas),note=VALUES(note)')
  ->execute([$l['property_id'],$l['task_id'],$log,$worker,mb_substr((string)$l['worker_name'],0,120),$day,$l['started_at'],$end->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),$v['cleared'],$v['gritted'],$v['material'],$v['areas'],gszWinterWeatherNow($pdo),$dl.':00',gszWinterIsLate($day,$end,$dl)?1:0,$v['note']]);
 $q=$pdo->prepare('SELECT id FROM winter_logs WHERE work_log_id=?');$q->execute([$log]);return (int)$q->fetchColumn();
}
/** Von Hand (Inhaber streut selbst oder trägt nach). Zeiten in deutscher Zeit. */
function gszWinterAdd(PDO $pdo,int $admin,array $in):int {
 $prop=(int)($in['property_id']??0);$q=$pdo->prepare('SELECT COUNT(*) FROM properties WHERE id=?');$q->execute([$prop]);if(!(int)$q->fetchColumn())throw new RuntimeException('Bitte ein Objekt wählen.');
 $day=(string)($in['day']??'');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||!checkdate((int)substr($day,5,2),(int)substr($day,8,2),(int)substr($day,0,4)))throw new InvalidArgumentException('Datum ungültig.');
 $tz=gszProofTz();$t=fn(string $k)=>preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',(string)($in[$k]??''))?(string)$in[$k]:null;$from=$t('from');$to=$t('to');if(!$to)throw new InvalidArgumentException('Bitte die Uhrzeit „fertig um“ angeben.');
 $end=new DateTimeImmutable($day.' '.$to,$tz);$start=$from?new DateTimeImmutable($day.' '.$from,$tz):null;if($start&&$start>$end)$start=$start->modify('-1 day');
 if($end>new DateTimeImmutable('now +10 minutes',$tz))throw new InvalidArgumentException('Ein Einsatz in der Zukunft kann nicht protokolliert werden.');
 $v=gszWinterInput($in);$person=gszProofText($in['person']??'',120);if($person==='')$person=gszSetting($pdo,'owner_name');$dl=gszWinterDeadline($pdo);$utc=new DateTimeZone('UTC');
 $pdo->prepare('INSERT INTO winter_logs(property_id,person,day,started_at,finished_at,cleared,gritted,material,areas,weather,deadline,late,note,admin_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
  ->execute([$prop,$person,$day,$start?->setTimezone($utc)->format('Y-m-d H:i:s'),$end->setTimezone($utc)->format('Y-m-d H:i:s'),$v['cleared'],$v['gritted'],$v['material'],$v['areas'],gszProofText($in['weather']??'',190),$dl.':00',gszWinterIsLate($day,$end,$dl)?1:0,$v['note'],$admin]);
 $id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'winter_logged',['id'=>$id,'property'=>$prop]);return $id;
}
function gszWinterDelete(PDO $pdo,int $admin,int $id):void {$q=$pdo->prepare('SELECT admin_id FROM winter_logs WHERE id=?');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException('Eintrag nicht gefunden.');if($r['admin_id']===null)throw new RuntimeException('Einträge aus der Helfer-App bleiben als Nachweis erhalten.');$pdo->prepare('DELETE FROM winter_logs WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'winter_deleted',['id'=>$id]);}
/** Saison 1.10. bis 30.4. – zum Datum passende Saison. */
function gszWinterSeason(?string $day=null):array {$d=new DateTimeImmutable($day??'today',gszProofTz());$y=(int)$d->format('Y');if((int)$d->format('n')<7)$y--;return ['from'=>$y.'-10-01','to'=>($y+1).'-04-30','label'=>$y.'/'.substr((string)($y+1),2),'key'=>(string)$y];}
function gszWinterLogs(PDO $pdo,?int $property,string $from,string $to):array {
 $q=$pdo->prepare('SELECT w.*,p.name property_name,p.address property_address FROM winter_logs w LEFT JOIN properties p ON p.id=w.property_id WHERE w.day BETWEEN ? AND ?'.($property?' AND w.property_id=?':'').' ORDER BY w.day DESC,w.finished_at DESC,w.id DESC LIMIT 2000');$q->execute($property?[$from,$to,$property]:[$from,$to]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function gszWinterLocal(?string $utc,string $fmt='H:i'):string {return $utc?(new DateTimeImmutable($utc.' UTC'))->setTimezone(gszProofTz())->format($fmt):'';}
/** Streuprotokoll eines Objekts als PDF (Saison oder Monat). */
function gszWinterPdf(PDO $pdo,array $prop,string $from,string $to,string $title):string {
 require_once __DIR__.'/service_pdf.php';$rows=array_reverse(gszWinterLogs($pdo,(int)$prop['id'],$from,$to));$co=gszSetting($pdo,'company');$grey=[91,107,120];
 $p=gszPdfNew($co.' · Streuprotokoll · '.$prop['name']);$p->AddPage();$p->para(5,$co.' · '.str_replace("\n",' · ',gszSetting($pdo,'company_address')),8,'L',$grey);$p->Ln(5);
 $p->para(9,'Streuprotokoll Winterdienst',18);$p->para(6,$prop['name'].($prop['address']!==''?' · '.$prop['address']:''),11,'L',$grey);$p->para(6,$title.' · Frist: bis '.gszWinterDeadline($pdo).' Uhr erledigt',10,'L',$grey);$p->Ln(4);
 $late=count(array_filter($rows,fn($r)=>(int)$r['late']));$p->para(6,count($rows).' Einsätze'.($late?' · davon '.$late.' nach der Frist':' · alle rechtzeitig'),11);$p->Ln(2);
 $w=[22,26,34,34,26,32];$head=['Datum','Uhrzeit','Was','Streumittel','Person','Warnung'];$p->SetFillColor(234,244,232);$p->SetFont('DejaVu','',8.5);foreach($head as $i=>$h)$p->Cell($w[$i],7,$p->safe($h),0,$i===5?1:0,'L',true);
 foreach($rows as $r){if($p->GetY()>268){$p->AddPage();}$y=$p->GetY();$p->SetFont('DejaVu','',8.5);if((int)$r['late'])$p->SetTextColor(180,35,24);
  $cells=[(new DateTimeImmutable($r['day']))->format('d.m.Y'),trim(gszWinterLocal($r['started_at']).'–'.gszWinterLocal($r['finished_at']),'–').((int)$r['late']?' !':''),trim(((int)$r['cleared']?'geräumt ':'').((int)$r['gritted']?'gestreut':'')),GSZ_WINTER_MATERIAL[$r['material']]??'',(string)$r['person'],(string)$r['weather']];
  foreach($cells as $i=>$c)$p->Cell($w[$i],6,$p->safe(mb_strimwidth($c,0,$i===5?30:28,'…')),'B',$i===5?1:0);$p->SetTextColor(0,0,0);
  if(trim((string)$r['areas'].(string)$r['note'])!==''){$p->SetFont('DejaVu','',7.5);$p->SetTextColor(...$grey);$p->Cell(22,5,'',0,0);$p->MultiCell(152,4.5,$p->safe(trim(($r['areas']!==''?'Flächen: '.$r['areas']:'').($r['note']!==''?' · '.$r['note']:''),' ·')),0,'L');$p->SetTextColor(0,0,0);}}
 if(!$rows)$p->para(6,'Keine Einsätze im Zeitraum.',10,'L',$grey);
 $p->Ln(6);$p->para(4.5,'Uhrzeiten in deutscher Zeit. Einträge aus der Helfer-App mit getippter Start-/Fertig-Zeit; „!“ = nach der Frist erledigt. Warnung = amtliche DWD-Warnung zum Zeitpunkt des Einsatzes.',8,'L',$grey);
 return $p->Output('S');
}

/* ---------- Leistungsnachweise je Kunde (Monat) ---------- */
/** Kunden mit Aktivität im Monat: Einsätze, erledigte Aufgaben, Streuprotokoll oder Meldungen. */
function gszProofCandidates(PDO $pdo,string $month):array {
 $from=$month.'-01';$to=(new DateTimeImmutable($from))->format('Y-m-t');
 $q=$pdo->prepare("SELECT c.id customer_id,c.name customer_name,c.email,p.id property_id,p.name property_name FROM properties p JOIN customers c ON c.id=p.customer_id WHERE (c.archived_at IS NULL) AND (
  EXISTS(SELECT 1 FROM work_logs w WHERE w.property_id=p.id AND w.performed_on BETWEEN ? AND ?) OR EXISTS(SELECT 1 FROM tasks t WHERE t.property_id=p.id AND t.done=1 AND t.completed_on BETWEEN ? AND ?)
  OR EXISTS(SELECT 1 FROM winter_logs x WHERE x.property_id=p.id AND x.day BETWEEN ? AND ?) OR EXISTS(SELECT 1 FROM defect_reports d WHERE d.property_id=p.id AND DATE(d.created_at) BETWEEN ? AND ?)) ORDER BY c.name,p.name");
 $q->execute([$from,$to,$from,$to,$from,$to,$from,$to]);$out=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$k=(int)$r['customer_id'];$out[$k]??=['customer_id'=>$k,'name'=>$r['customer_name'],'email'=>$r['email'],'properties'=>[],'sent'=>null];$out[$k]['properties'][]=['id'=>(int)$r['property_id'],'name'=>$r['property_name']];}
 $s=$pdo->prepare('SELECT * FROM proof_sends WHERE period=?');$s->execute([$month]);foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)if(isset($out[(int)$x['customer_id']]))$out[(int)$x['customer_id']]['sent']=$x;
 return array_values($out);
}
/** Erstellt die Mail-Entwürfe (je höchstens 8 PDFs bzw. ~9 MB) für einen Kunden. Rückgabe: Entwurfs-IDs. */
function gszProofPrepare(PDO $pdo,?int $admin,string $month,int $customer,bool $auto=false):array {
 require_once __DIR__.'/service_pdf.php';require_once __DIR__.'/offers.php';
 $cand=null;foreach(gszProofCandidates($pdo,$month) as $c)if($c['customer_id']===$customer)$cand=$c;if(!$cand)throw new RuntimeException('Für diesen Kunden gibt es im Monat keine Einsätze.');
 $to=filter_var((string)$cand['email'],FILTER_VALIDATE_EMAIL)?(string)$cand['email']:'';if($auto&&$to==='')throw new RuntimeException('Keine E-Mail-Adresse beim Kunden.');
 $files=[];foreach($cand['properties'] as $pr){$q=$pdo->prepare('SELECT id,name,address FROM properties WHERE id=?');$q->execute([$pr['id']]);$prop=$q->fetch(PDO::FETCH_ASSOC);
  $files[]=['name'=>'Leistungsnachweis-'.$month.'-'.trim(preg_replace('/[^A-Za-z0-9]+/','-',iconv('UTF-8','ASCII//TRANSLIT//IGNORE',(string)$prop['name'])?:'Objekt'),'-').'.pdf','data'=>gszMonthReportPdf($pdo,$prop,gszPortalData($pdo,(int)$prop['id'],$month)),'prop'=>$prop['name']];}
 $chunks=[];$cur=[];$bytes=0;foreach($files as $f){if($cur&&(count($cur)>=8||$bytes+strlen($f['data'])>9*1024*1024)){$chunks[]=$cur;$cur=[];$bytes=0;}$cur[]=$f;$bytes+=strlen($f['data']);}if($cur)$chunks[]=$cur;
 $mn=gszMonthName($month);$ids=[];$hello='Sehr geehrte Damen und Herren,';
 foreach($chunks as $i=>$chunk){$list=implode("\n",array_map(fn($f)=>'• '.$f['prop'],$chunk));
  $body=$hello."\n\nanbei erhalten Sie den Leistungsnachweis für ".$mn.(count($chunks)>1?' (Teil '.($i+1).' von '.count($chunks).')':'')." für folgende Objekte:\n".$list."\n\nDarin finden Sie die erledigten Einsätze mit Zeiten und Fotos, die Checklisten, das Streuprotokoll (im Winter) und die gemeldeten Mängel.\n\nMit freundlichen Grüßen\n".gszSetting($pdo,'owner_name')."\n".gszSetting($pdo,'company');
  $first=array_shift($chunk);$id=gszDocMailDraft($pdo,$to,'Leistungsnachweis '.$mn.' – '.gszSetting($pdo,'company'),$body,$first['name'],$first['data']);
  foreach($chunk as $f)gszMailDraftAttachment($pdo,$id,$f['name'],$f['data']);$ids[]=$id;}
 $pdo->prepare('INSERT INTO proof_sends(period,customer_id,draft_ids,properties,auto) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE draft_ids=VALUES(draft_ids),properties=VALUES(properties),auto=VALUES(auto),created_at=CURRENT_TIMESTAMP')
  ->execute([$month,$customer,implode(',',$ids),mb_substr(implode(', ',array_column($cand['properties'],'name')),0,500),$auto?1:0]);
 gszAudit($pdo,$admin,'proof_prepared',['month'=>$month,'customer'=>$customer,'drafts'=>$ids,'auto'=>$auto]);return $ids;
}
/** Wecker: am 1. bis 5. eines Monats (ab 07:00) für den Vormonat vorbereiten – höchstens 5 Kunden je Lauf. */
function gszProofAuto(PDO $pdo,?DateTimeImmutable $now=null):int {
 if(!gszProofReady($pdo)||gszSetting($pdo,'proof_auto')!=='1')return 0;$now=($now??new DateTimeImmutable('now'))->setTimezone(gszProofTz());if((int)$now->format('j')>5||(int)$now->format('G')<7)return 0;
 $month=$now->modify('first day of last month')->format('Y-m');$n=0;
 foreach(gszProofCandidates($pdo,$month) as $c){if($c['sent']||!filter_var((string)$c['email'],FILTER_VALIDATE_EMAIL))continue;try{gszProofPrepare($pdo,null,$month,$c['customer_id'],true);$n++;}catch(Throwable $e){error_log('GSZ proof auto: '.$e->getMessage());}if($n>=5)break;}
 return $n;
}
/** Status der vorbereiteten Entwürfe: offen (noch Entwurf) / gesendet. */
function gszProofDraftState(PDO $pdo,string $ids):string {$ids=array_filter(array_map('intval',explode(',',$ids)));if(!$ids)return 'none';$st=$pdo->query('SELECT status FROM mail_drafts WHERE id IN('.implode(',',$ids).')')->fetchAll(PDO::FETCH_COLUMN);if(!$st)return 'gone';return count(array_filter($st,fn($s)=>$s==='accepted'))===count($ids)?'sent':'draft';}
function gszProofAttention(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszProofReady($pdo))return [];$today??=new DateTimeImmutable('today',gszProofTz());if((int)$today->format('j')>10)return [];$month=$today->modify('first day of last month')->format('Y-m');
 try{$c=gszProofCandidates($pdo,$month);}catch(Throwable $e){return [];}if(!$c)return [];
 $draft=0;$todo=0;foreach($c as $x){if(!$x['sent'])$todo++;elseif(gszProofDraftState($pdo,(string)$x['sent']['draft_ids'])==='draft')$draft++;}
 $out=[];if($draft)$out[]=['leistungsnachweis.php?monat='.$month,'Leistungsnachweise '.gszMonthName($month).': '.($draft===1?'1 Mail':$draft.' Mails').' vorbereitet – prüfen und senden'];
 if($todo)$out[]=['leistungsnachweis.php?monat='.$month,'Leistungsnachweise '.gszMonthName($month).': '.($todo===1?'1 Kunde':$todo.' Kunden').' noch ohne Mail'];
 return $out;
}
