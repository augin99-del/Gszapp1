<?php
declare(strict_types=1);
/**
 * Paket 5 – Team (Schema 510): Bewerbungen, Einarbeitung, Objekt-Einweisungen, Unterweisungen mit Wiederholung,
 * Stundenzettel (PDF), Abwesenheit mit Umverteilungs-Vorschlag, Bereitschaftsplan.
 * Zeiten im Bereitschaftsplan sind Ortszeit (Europe/Berlin). Keine Lohn-/Bankdaten, keine Gesundheitsdaten (bei „krank“ nur Zeitraum).
 */
require_once __DIR__.'/leads.php';
const GSZ_APPLICANT_STATUS=['neu'=>'Neu','kontaktiert'=>'Kontaktiert','probetag'=>'Probetag','eingestellt'=>'Eingestellt','abgesagt'=>'Abgesagt'];
const GSZ_APPLICANT_SOURCE=['website'=>'Website','telefon'=>'Telefon','empfehlung'=>'Empfehlung','sonstiges'=>'Sonstiges'];
const GSZ_APPLICANT_ROLES=['Reinigungskraft','Objektservice / Hausmeister','Winterdienst / Aushilfe','Subunternehmer / Partnerbetrieb','Sonstiges'];
/** Einarbeitungsliste (für jeden neuen Mitarbeiter gleich). */
const GSZ_ONBOARDING=[
 'unterlagen'=>'Arbeitsvertrag/Unterlagen für das Lohnbüro vollständig',
 'verschwiegenheit'=>'Verschwiegenheit & Datenschutz (Mieter, Schlüssel) unterschrieben',
 'app'=>'Helfer-App auf dem Handy eingerichtet und erklärt (Start, Fotos, Checkliste, Fertig)',
 'kleidung'=>'Arbeitskleidung und Ausrüstung ausgegeben',
 'unterweisung'=>'Erst-Unterweisung Arbeitsschutz durchgeführt',
 'mittel'=>'Reinigungsmittel, Dosierung und Sicherheitsdatenblätter gezeigt',
 'meldung'=>'Ablauf bei Schäden/Mängeln und Notfallnummern erklärt',
 'schluessel'=>'Schlüssel gegen Quittung übergeben (Schlüsselverwaltung)',
 'begleitung'=>'Erste Einsätze mit Begleitung',
 'gespraech'=>'Gespräch nach 4 Wochen',
];
/** Unterweisungen: [Bezeichnung, Wiederholung in Monaten, Pflicht für alle Mitarbeiter]. Fristen: übliche Praxis (jährlich; Ersthelfer 2 Jahre) – vom Inhaber/Fachkraft für Arbeitssicherheit bestätigen lassen. */
const GSZ_TRAININGS=[
 'allgemein'=>['Arbeitsschutz allgemein',12,true],
 'gefahrstoffe'=>['Reinigungsmittel / Gefahrstoffe',12,true],
 'leiter'=>['Leitern und Tritte',12,false],
 'maschinen'=>['Maschinen (Scheuersaug-, Einscheibenmaschine, Laubbläser)',12,false],
 'winter'=>['Winterdienst (Streuen, Räumen, Glätte)',12,false],
 'erstehilfe'=>['Ersthelfer-Fortbildung',24,false],
];
const GSZ_ABSENCE_KIND=['urlaub'=>'Urlaub','krank'=>'Krank','sonstiges'=>'Sonstiges'];

function gszTeamReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='510_team'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszTeamTz():DateTimeZone {return new DateTimeZone('Europe/Berlin');}
function gszTeamToday():DateTimeImmutable {return new DateTimeImmutable('today',gszTeamTz());}
function gszTeamDate(string $v,string $what='Datum'):string {$v=trim($v);if(preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/',$v,$m))$v=sprintf('%04d-%02d-%02d',$m[3],$m[2],$m[1]);
 $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new InvalidArgumentException($what.' ungültig.');return $v;}
function gszTeamWorker(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT * FROM operations_workers WHERE id=?');$q->execute([$id]);$w=$q->fetch(PDO::FETCH_ASSOC);if(!$w)throw new RuntimeException('Mitarbeiter nicht gefunden.');return $w;}
function gszTeamWorkers(PDO $pdo,bool $activeOnly=true):array {return $pdo->query('SELECT * FROM operations_workers'.($activeOnly?' WHERE active=1':'').' ORDER BY active DESC,name,id LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);}
function gszTeamFirst(string $name):string {return trim(explode(' ',trim($name))[0]??'');}

/* ---------- Bewerbungen ---------- */
function gszApplicant(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT * FROM applicants WHERE id=?');$q->execute([$id]);$a=$q->fetch(PDO::FETCH_ASSOC);if(!$a)throw new RuntimeException('Bewerbung nicht gefunden.');return $a;}
function gszApplicants(PDO $pdo,?string $status=null):array {
 $sql='SELECT a.*,w.name worker_name FROM applicants a LEFT JOIN operations_workers w ON w.id=a.worker_id';$args=[];
 if($status!==null){$sql.=' WHERE a.status=?';$args[]=$status;}
 $sql.=" ORDER BY FIELD(a.status,'neu','kontaktiert','probetag','eingestellt','abgesagt'),COALESCE(a.callback_on,'9999-12-31'),a.created_at DESC LIMIT 300";$q=$pdo->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function gszApplicantCounts(PDO $pdo):array {$r=array_column($pdo->query('SELECT status,COUNT(*) n FROM applicants GROUP BY status')->fetchAll(PDO::FETCH_ASSOC),'n','status');return array_map('intval',array_merge(array_fill_keys(array_keys(GSZ_APPLICANT_STATUS),0),$r));}
function gszApplicantSave(PDO $pdo,int $admin,array $in,?int $id=null):int {
 $name=gszLText($in['name']??'',190);if($name==='')throw new InvalidArgumentException('Name fehlt.');
 $email=gszLText($in['email']??'',190);if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('E-Mail-Adresse ungültig.');
 $phone=gszLText($in['phone']??'',80);$src=(string)($in['source']??'telefon');if(!isset(GSZ_APPLICANT_SOURCE[$src]))$src='sonstiges';
 $cb=trim((string)($in['callback_on']??''));$cb=$cb===''?null:gszTeamDate($cb,'Rückruf-Datum');
 $v=[gszLText($in['role']??'',120),$name,$phone,$email,gszLText($in['place']??'',190),gszLText($in['message']??'',5000),$cb,gszLText($in['note']??'',5000)];
 if($id){gszApplicant($pdo,$id);$pdo->prepare('UPDATE applicants SET role=?,name=?,phone=?,email=?,place=?,message=?,callback_on=?,note=?,row_version=row_version+1 WHERE id=?')->execute([...$v,$id]);gszAudit($pdo,$admin,'applicant_saved',['id'=>$id]);return $id;}
 $pdo->prepare('INSERT INTO applicants(role,name,phone,email,place,message,callback_on,note,source) VALUES(?,?,?,?,?,?,?,?,?)')->execute([...$v,$src]);$id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'applicant_created',['id'=>$id]);return $id;
}
/** Statuswechsel. probetag: Termin (trial_day/trial_time) → Termin im Kalender. eingestellt: legt Mitarbeiter/Subunternehmer an. */
function gszApplicantStatus(PDO $pdo,int $admin,int $id,string $status,array $in=[]):array {
 if(!isset(GSZ_APPLICANT_STATUS[$status]))throw new InvalidArgumentException('Status unbekannt.');$a=gszApplicant($pdo,$id);$out=['appointment'=>null,'worker'=>null];
 $pdo->beginTransaction();try{
  if($status==='kontaktiert'){$cb=trim((string)($in['callback_on']??''));$pdo->prepare('UPDATE applicants SET callback_on=? WHERE id=?')->execute([$cb===''?null:gszTeamDate($cb,'Wiedervorlage'),$id]);}
  if($status==='probetag'){$day=gszTeamDate((string)($in['trial_day']??''),'Probetag-Datum');$time=trim((string)($in['trial_time']??'08:00'));if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))throw new InvalidArgumentException('Uhrzeit ungültig.');
   $end=(new DateTimeImmutable($day.' '.$time))->modify('+4 hours');$endT=$end->format('Y-m-d')===$day?$end->format('H:i'):'23:59';
   if($a['trial_appointment_id'])$pdo->prepare('UPDATE planning_appointments SET cancelled_at=NOW() WHERE id=?')->execute([$a['trial_appointment_id']]);
   $pdo->prepare('INSERT INTO planning_appointments(day,start_time,end_time,title,address,notes) VALUES(?,?,?,?,?,?)')->execute([$day,$time.':00',$endT.':00',mb_substr('Probetag: '.$a['name'],0,190),'',mb_substr(trim(($a['role']!==''?$a['role']."\n":'').($a['phone']!==''?'Tel. '.$a['phone']:'')),0,2000)]);
   $out['appointment']=(int)$pdo->lastInsertId();$pdo->prepare('UPDATE applicants SET trial_at=?,trial_appointment_id=?,callback_on=NULL WHERE id=?')->execute([$day.' '.$time.':00',$out['appointment'],$id]);}
  if($status==='eingestellt'){$wid=$a['worker_id']?(int)$a['worker_id']:0;if(!$wid){$kind=str_contains(mb_strtolower($a['role']),'subunternehmer')?'subcontractor':'employee';
    $pdo->prepare('INSERT INTO operations_workers(name,kind,email,phone,notes,active) VALUES(?,?,?,?,?,1)')->execute([$a['name'],$kind,$a['email'],$a['phone'],mb_substr('Aus Bewerbung vom '.(new DateTimeImmutable($a['created_at']))->format('d.m.Y').($a['role']!==''?' · '.$a['role']:''),0,5000)]);$wid=(int)$pdo->lastInsertId();}
   $out['worker']=$wid;$pdo->prepare('UPDATE applicants SET worker_id=?,decided_at=NOW(),callback_on=NULL WHERE id=?')->execute([$wid,$id]);}
  if($status==='abgesagt')$pdo->prepare('UPDATE applicants SET decided_at=NOW(),callback_on=NULL WHERE id=?')->execute([$id]);
  if(in_array($status,['neu','kontaktiert','probetag'],true))$pdo->prepare('UPDATE applicants SET decided_at=NULL WHERE id=?')->execute([$id]);
  $pdo->prepare('UPDATE applicants SET status=?,row_version=row_version+1 WHERE id=?')->execute([$status,$id]);gszAudit($pdo,$admin,'applicant_status',['id'=>$id,'status'=>$status]);$pdo->commit();
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 return $out;
}
function gszApplicantDelete(PDO $pdo,int $admin,int $id):void {gszApplicant($pdo,$id);$pdo->prepare('DELETE FROM applicants WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'applicant_deleted',['id'=>$id]);}
/** Mail-Entwurf an Bewerber: einladung (Probetag) oder absage. */
function gszApplicantMailText(PDO $pdo,array $a,string $kind):array {
 $hi='Hallo '.$a['name'].",\n\n";$co=gszSetting($pdo,'company');$ph=gszSetting($pdo,'company_phone');$bye="\n\nViele Grüße\n".$co.($ph!==''?"\nTel. ".$ph:'');
 if($kind==='einladung'){$t=$a['trial_at']?new DateTimeImmutable($a['trial_at']):null;
  return ['Ihr Probetag bei '.$co,$hi.'vielen Dank für Ihre Bewerbung'.($a['role']!==''?' als '.$a['role']:'').'. Gern lernen wir Sie bei einem Probetag kennen'.($t?': am '.$t->format('d.m.Y').' um '.$t->format('H:i').' Uhr':'').'. Den Treffpunkt schicken wir Ihnen vorher. Bitte bringen Sie feste Schuhe mit.'."\n\nFalls der Termin nicht passt, melden Sie sich bitte kurz.".$bye];}
 if($kind==='absage')return ['Ihre Bewerbung bei '.$co,$hi.'vielen Dank für Ihr Interesse und Ihre Bewerbung'.($a['role']!==''?' als '.$a['role']:'').'. Leider können wir Ihnen derzeit keine Stelle anbieten. Ihre Angaben löschen wir spätestens nach sechs Monaten.'."\n\nWir wünschen Ihnen alles Gute.".$bye];
 throw new InvalidArgumentException('Vorlage unbekannt.');
}
function gszApplicantMailDraft(PDO $pdo,int $admin,int $id,string $kind):int {
 $a=gszApplicant($pdo,$id);if($a['email']===''||!filter_var($a['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Keine E-Mail-Adresse hinterlegt.');[$s,$b]=gszApplicantMailText($pdo,$a,$kind);
 require_once __DIR__.'/mail_service.php';$sig='';try{require_once __DIR__.'/config_loader.php';$sig=(string)(gszLoadConfig()['mail_signature']??'');}catch(Throwable $e){}
 $d=gszMailSaveDraft($pdo,['to_address'=>$a['email'],'subject'=>$s,'body'=>$b.($sig!==''?"\n\n".$sig:'')]);gszAudit($pdo,$admin,'applicant_mail_draft',['id'=>$id,'kind'=>$kind]);return $d;
}
function gszApplicantWhatsApp(PDO $pdo,array $a):?string {$n=gszWaNumber((string)$a['phone']);if($n==='')return null;
 return 'https://wa.me/'.$n.'?text='.rawurlencode('Hallo '.gszTeamFirst($a['name']).', hier ist '.gszSetting($pdo,'company').'. Danke für Ihre Bewerbung'.($a['role']!==''?' als '.$a['role']:'').'! Wann passt Ihnen ein kurzes Telefonat?');}
/** Website-Formular „Anfrageart: Karriere“ → Bewerbung (aus der Mail, einmal je Mail). */
function gszApplicantFromForm(PDO $pdo,array $f,int $mailId):bool {
 $q=$pdo->prepare("INSERT IGNORE INTO applicants(source,role,name,phone,email,place,message,mail_message_id) VALUES('website',?,?,?,?,?,?,?)");
 $q->execute([mb_substr($f['area']??'',0,120),mb_substr(($f['name']??'')!==''?$f['name']:'(ohne Namen)',0,190),mb_substr($f['phone']??'',0,80),mb_substr(filter_var($f['email']??'',FILTER_VALIDATE_EMAIL)?$f['email']:'',0,190),mb_substr($f['place']??'',0,190),mb_substr($f['message']??'',0,5000),$mailId]);
 if(!$q->rowCount())return false;$id=(int)$pdo->lastInsertId();
 try{require_once __DIR__.'/push.php';gszPushNotify($pdo,'leads','applicant:'.$id,'👷 Neue Bewerbung'.(($f['area']??'')!==''?': '.$f['area']:''),trim(($f['name']??'').(($f['place']??'')!==''?' · '.$f['place']:'')),'bewerbung.php?id='.$id);}catch(Throwable $e){}
 return true;
}
/** Einmalig bei Migration 510: bisherige Karriere-Anfragen werden Bewerbungen (Anfrage wird ausgeblendet, Daten bleiben in der Bewerbung). */
function gszTeamMoveCareerLeads(PDO $pdo):int {
 $rows=$pdo->query("SELECT * FROM leads WHERE service='Karriere' AND COALESCE(note,'')<>'".GSZ_LEAD_DELETED."'")->fetchAll(PDO::FETCH_ASSOC);$n=0;
 $ins=$pdo->prepare('INSERT IGNORE INTO applicants(status,source,name,phone,email,place,message,note,lead_id,mail_message_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
 foreach($rows as $l){$st=match($l['status']){'kontaktiert','angebot'=>'kontaktiert','auftrag'=>'eingestellt','abgesagt'=>'abgesagt',default=>'neu'};$src=in_array($l['source'],['website','telefon','empfehlung'],true)?$l['source']:'sonstiges';
  $ins->execute([$st,$src,$l['name']!==''?$l['name']:'(ohne Namen)',$l['phone'],filter_var($l['email'],FILTER_VALIDATE_EMAIL)?$l['email']:'',$l['place'],$l['message'],$l['note'],$l['id'],$l['mail_message_id'],$l['created_at']]);
  if($ins->rowCount()){$n++;$pdo->prepare('UPDATE leads SET note=?,row_version=row_version+1 WHERE id=?')->execute([GSZ_LEAD_DELETED,$l['id']]);}}
 if($n)gszAudit($pdo,null,'applicants_moved_from_leads',['count'=>$n]);return $n;
}
/** Abgesagte Bewerbungen nach 6 Monaten löschen (Datensparsamkeit). Rückgabe: Anzahl gelöscht. */
function gszApplicantPurge(PDO $pdo,int $months=6):int {if(!gszTeamReady($pdo))return 0;$q=$pdo->prepare("DELETE FROM applicants WHERE status='abgesagt' AND decided_at IS NOT NULL AND decided_at<NOW()-INTERVAL ? MONTH");$q->execute([max(1,$months)]);$n=$q->rowCount();if($n)gszAudit($pdo,null,'applicants_purged',['count'=>$n]);return $n;}

/* ---------- Einarbeitung ---------- */
function gszOnboarding(PDO $pdo,int $worker):array {$q=$pdo->prepare('SELECT item_key,done_on FROM worker_onboarding WHERE worker_id=?');$q->execute([$worker]);return array_column($q->fetchAll(PDO::FETCH_ASSOC),'done_on','item_key');}
function gszOnboardingSet(PDO $pdo,int $admin,int $worker,string $key,bool $done):void {
 if(!isset(GSZ_ONBOARDING[$key]))throw new InvalidArgumentException('Punkt unbekannt.');gszTeamWorker($pdo,$worker);
 if($done)$pdo->prepare('INSERT IGNORE INTO worker_onboarding(worker_id,item_key,done_on) VALUES(?,?,?)')->execute([$worker,$key,gszTeamToday()->format('Y-m-d')]);
 else $pdo->prepare('DELETE FROM worker_onboarding WHERE worker_id=? AND item_key=?')->execute([$worker,$key]);gszAudit($pdo,$admin,'onboarding_set',['worker'=>$worker,'key'=>$key,'done'=>$done]);
}
/** Objekte, die der Mitarbeiter kennen sollte: zugeteilte Aufgaben ±60 Tage oder schon dort gearbeitet; mit Einweisungsdatum. */
function gszWorkerObjects(PDO $pdo,int $worker):array {
 $t=gszTeamToday();$q=$pdo->prepare('SELECT p.id,p.name,p.address,p.worker_info,i.done_on intro_on,
  (SELECT COUNT(*) FROM tasks t WHERE t.property_id=p.id AND t.assigned_worker_id=? AND t.done=0 AND t.due_date BETWEEN ? AND ?) upcoming,
  (SELECT COUNT(*) FROM work_logs w WHERE w.property_id=p.id AND w.worker_id=?) worked
  FROM properties p LEFT JOIN worker_property_intro i ON i.property_id=p.id AND i.worker_id=?
  WHERE i.worker_id IS NOT NULL OR EXISTS(SELECT 1 FROM tasks t WHERE t.property_id=p.id AND t.assigned_worker_id=? AND t.due_date BETWEEN ? AND ?) OR EXISTS(SELECT 1 FROM work_logs w WHERE w.property_id=p.id AND w.worker_id=?)
  ORDER BY i.done_on IS NOT NULL,p.name LIMIT 200');
 $f=$t->modify('-60 days')->format('Y-m-d');$to=$t->modify('+60 days')->format('Y-m-d');$q->execute([$worker,$t->format('Y-m-d'),$to,$worker,$worker,$worker,$f,$to,$worker]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function gszIntroSet(PDO $pdo,int $admin,int $worker,int $property,bool $done):void {
 gszTeamWorker($pdo,$worker);if($done)$pdo->prepare('INSERT IGNORE INTO worker_property_intro(worker_id,property_id,done_on) VALUES(?,?,?)')->execute([$worker,$property,gszTeamToday()->format('Y-m-d')]);
 else $pdo->prepare('DELETE FROM worker_property_intro WHERE worker_id=? AND property_id=?')->execute([$worker,$property]);gszAudit($pdo,$admin,'intro_set',['worker'=>$worker,'property'=>$property,'done'=>$done]);
}
function gszWorkerInfoSave(PDO $pdo,int $admin,int $property,string $text):void {$pdo->prepare('UPDATE properties SET worker_info=?,row_version=row_version+1 WHERE id=?')->execute([gszLText($text,5000)?:null,$property]);gszAudit($pdo,$admin,'worker_info_saved',['property'=>$property]);}

/* ---------- Unterweisungen ---------- */
function gszTrainingAdd(PDO $pdo,int $admin,array $workers,string $topic,string $day,string $trainer='',string $note=''):int {
 if(!isset(GSZ_TRAININGS[$topic]))throw new InvalidArgumentException('Thema unbekannt.');$day=gszTeamDate($day);if($day>gszTeamToday()->format('Y-m-d'))throw new InvalidArgumentException('Datum liegt in der Zukunft.');
 $workers=array_values(array_unique(array_filter(array_map('intval',$workers))));if(!$workers)throw new InvalidArgumentException('Bitte mindestens einen Mitarbeiter wählen.');
 $next=(new DateTimeImmutable($day))->modify('+'.GSZ_TRAININGS[$topic][1].' months')->format('Y-m-d');$ins=$pdo->prepare('INSERT INTO worker_trainings(worker_id,topic,done_on,next_on,trainer,note) VALUES(?,?,?,?,?,?)');$n=0;
 foreach($workers as $w){gszTeamWorker($pdo,$w);$ins->execute([$w,$topic,$day,$next,gszLText($trainer,120),gszLText($note,500)]);$n++;}
 gszAudit($pdo,$admin,'training_added',['topic'=>$topic,'workers'=>$workers,'day'=>$day]);return $n;
}
function gszTrainingDelete(PDO $pdo,int $admin,int $id):void {$pdo->prepare('DELETE FROM worker_trainings WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'training_deleted',['id'=>$id]);}
/** Stand je Thema: ok | bald (≤30 Tage) | faellig (überschritten) | fehlt (Pflicht, nie) | – (freiwillig, nie). */
function gszTrainingState(PDO $pdo,array $worker,?DateTimeImmutable $today=null):array {
 $today??=gszTeamToday();$q=$pdo->prepare('SELECT t.* FROM worker_trainings t WHERE t.worker_id=? AND t.id=(SELECT t2.id FROM worker_trainings t2 WHERE t2.worker_id=t.worker_id AND t2.topic=t.topic ORDER BY t2.done_on DESC,t2.id DESC LIMIT 1)');$q->execute([(int)$worker['id']]);
 $last=array_column($q->fetchAll(PDO::FETCH_ASSOC),null,'topic');$out=[];$required=$worker['kind']==='employee';
 foreach(GSZ_TRAININGS as $k=>[$label,$months,$must]){$l=$last[$k]??null;
  $state=$l?($l['next_on']<$today->format('Y-m-d')?'faellig':($l['next_on']<=$today->modify('+30 days')->format('Y-m-d')?'bald':'ok')):($must&&$required?'fehlt':'none');
  $out[$k]=['label'=>$label,'last'=>$l,'state'=>$state];}
 return $out;
}
function gszTrainingHistory(PDO $pdo,int $worker):array {$q=$pdo->prepare('SELECT * FROM worker_trainings WHERE worker_id=? ORDER BY done_on DESC,id DESC LIMIT 200');$q->execute([$worker]);return $q->fetchAll(PDO::FETCH_ASSOC);}
/** Unterschriftenliste für eine Unterweisung (zum Ausdrucken, vor Ort unterschreiben lassen). */
function gszTrainingSheetPdf(PDO $pdo,string $topic,string $day,array $workerIds,string $trainer=''):string {
 if(!isset(GSZ_TRAININGS[$topic]))throw new InvalidArgumentException('Thema unbekannt.');$day=gszTeamDate($day);require_once __DIR__.'/service_pdf.php';
 $co=gszSetting($pdo,'company');$p=gszPdfNew($co.' · Unterweisung');$p->AddPage();$p->SetFillColor(11,110,79);$p->Rect(0,0,210,10,'F');$p->SetY(16);
 $p->para(6,$co,10,'L',[11,110,79]);$p->para(10,'Nachweis Unterweisung',20);$p->para(6,'Thema: '.GSZ_TRAININGS[$topic][0],12);
 $p->para(6,'Datum: '.(new DateTimeImmutable($day))->format('d.m.Y').'   ·   Unterweisende Person: '.($trainer!==''?$trainer:'______________________'),10);$p->para(6,'Nächste Unterweisung spätestens: '.(new DateTimeImmutable($day))->modify('+'.GSZ_TRAININGS[$topic][1].' months')->format('m/Y'),10,'L',[91,107,120]);$p->Ln(3);
 $p->para(5.5,'Inhalte (Stichpunkte): ______________________________________________________________________________',10);$p->para(5.5,'______________________________________________________________________________________________',10);$p->Ln(4);
 $p->para(5.5,'Mit meiner Unterschrift bestätige ich, dass ich unterwiesen wurde und die Inhalte verstanden habe.',9,'L',[91,107,120]);$p->Ln(2);
 $ws=[];foreach(array_unique(array_map('intval',$workerIds)) as $w){try{$ws[]=gszTeamWorker($pdo,$w);}catch(Throwable $e){}}for($i=count($ws);$i<max(8,count($ws));$i++)$ws[]=['name'=>''];
 foreach($ws as $w){if($p->GetY()>265)$p->AddPage();$y=$p->GetY();$p->SetFont('DejaVu','',10);$p->SetXY(18,$y);$p->Cell(80,10,$p->safe((string)$w['name']));$p->SetDrawColor(150,160,170);$p->Line(100,$y+8,192,$y+8);$p->SetY($y+12);}
 $p->Ln(6);$p->para(5.5,'Unterschrift unterweisende Person: ______________________________',10);return $p->Output('S');
}

/* ---------- Stundenzettel ---------- */
function gszTimesheet(PDO $pdo,int $worker,string $month):array {
 if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$month))throw new InvalidArgumentException('Monat ungültig.');$f=$month.'-01';$t=(new DateTimeImmutable($f))->format('Y-m-t');$w=gszTeamWorker($pdo,$worker);
 $q=$pdo->prepare('SELECT l.performed_on,l.started_at,l.ended_at,l.duration_minutes,l.description,p.name property FROM work_logs l LEFT JOIN properties p ON p.id=l.property_id WHERE l.worker_id=? AND l.performed_on BETWEEN ? AND ? AND (l.ended_at IS NOT NULL OR l.started_at IS NULL) ORDER BY l.performed_on,l.started_at,l.id');$q->execute([$worker,$f,$t]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
 $loc=fn(?string $u)=>$u?(new DateTimeImmutable($u.' UTC'))->setTimezone(gszTeamTz())->format('H:i'):'';$days=[];
 foreach($rows as &$r){$r['from']=$loc($r['started_at']);$r['to']=$loc($r['ended_at']);$days[$r['performed_on']]=($days[$r['performed_on']]??0)+(int)$r['duration_minutes'];}unset($r);
 $a=$pdo->prepare('SELECT * FROM worker_absences WHERE worker_id=? AND from_date<=? AND to_date>=? ORDER BY from_date');$a->execute([$worker,$t,$f]);
 return ['worker'=>$w,'month'=>$month,'rows'=>$rows,'days'=>$days,'minutes'=>array_sum($days),'absences'=>$a->fetchAll(PDO::FETCH_ASSOC)];
}
function gszTimesheetPdf(PDO $pdo,array $s):string {
 require_once __DIR__.'/service_pdf.php';require_once __DIR__.'/reports.php';$co=gszSetting($pdo,'company');$hm=fn(int $m)=>intdiv($m,60).':'.str_pad((string)($m%60),2,'0',STR_PAD_LEFT);
 $p=gszPdfNew($co.' · Stundenzettel '.$s['worker']['name'].' '.gszMonthName($s['month']));$p->AddPage();$p->SetFillColor(11,110,79);$p->Rect(0,0,210,10,'F');$p->SetY(16);
 $p->para(6,$co,10,'L',[11,110,79]);$p->para(10,'Stundenzettel '.gszMonthName($s['month']),20);$p->para(6,$s['worker']['name'].' · '.($s['worker']['kind']==='employee'?'Mitarbeiter':'Subunternehmer'),11,'L',[91,107,120]);$p->Ln(3);
 $p->SetFont('DejaVu','',9);$p->SetTextColor(91,107,120);foreach([[18,22,'Datum'],[40,24,'von–bis'],[64,100,'Objekt / Tätigkeit'],[164,28,'Dauer (h:mm)']] as [$x,$w,$t]){$p->SetXY($x,$p->GetY());$p->Cell($w,6,$p->safe($t),0,0,$x===164?'R':'L');}$p->SetTextColor(0,0,0);$p->Ln(7);
 if(!$s['rows'])$p->para(6,'Keine erfassten Zeiten in diesem Monat.',10,'L',[91,107,120]);
 foreach($s['rows'] as $r){if($p->GetY()>262)$p->AddPage();$y=$p->GetY();$p->SetFont('DejaVu','',9.5);$p->SetXY(18,$y);$p->Cell(22,6,(new DateTimeImmutable($r['performed_on']))->format('d.m.'));$p->SetXY(40,$y);$p->Cell(24,6,$r['from']!==''?$r['from'].'–'.$r['to']:'');
  $p->SetXY(64,$y);$p->MultiCell(98,6,$p->safe(trim(($r['property']??'').($r['description']!==''?' · '.$r['description']:''),' ·')),0,'L');$y2=$p->GetY();$p->SetXY(164,$y);$p->Cell(28,6,$hm((int)$r['duration_minutes']),0,0,'R');$p->SetY(max($y2,$y+6));$p->SetDrawColor(230,235,239);$p->Line(18,$p->GetY(),192,$p->GetY());}
 $p->Ln(3);$p->para(7,'Summe: '.$hm($s['minutes']).' Stunden an '.count($s['days']).' Tagen',12);
 if($s['absences']){$p->Ln(2);$p->para(6,'Abwesenheiten',11);foreach($s['absences'] as $a)$p->para(5.5,GSZ_ABSENCE_KIND[$a['kind']].': '.(new DateTimeImmutable($a['from_date']))->format('d.m.').' – '.(new DateTimeImmutable($a['to_date']))->format('d.m.Y'),10);}
 $p->Ln(10);$y=$p->GetY();$p->SetDrawColor(150,160,170);$p->Line(18,$y,90,$y);$p->Line(120,$y,192,$y);$p->SetFont('DejaVu','',8);$p->SetTextColor(91,107,120);$p->SetXY(18,$y+1);$p->Cell(72,4,'Datum, Unterschrift Mitarbeiter');$p->SetXY(120,$y+1);$p->Cell(72,4,'Datum, Unterschrift Arbeitgeber');
 $p->SetXY(18,$y+10);$p->MultiCell(174,4,$p->safe('Zeiten aus der Helfer-App (Start/Fertig) bzw. von Hand erfasst. Grundlage für das Lohnbüro – Pausen, Zuschläge und Lohnarten trägt das Lohnbüro ein.'),0,'L');return $p->Output('S');
}

/* ---------- Abwesenheit ---------- */
function gszAbsenceAdd(PDO $pdo,int $admin,int $worker,string $kind,string $from,string $to,string $note=''):int {
 if(!isset(GSZ_ABSENCE_KIND[$kind]))throw new InvalidArgumentException('Art unbekannt.');gszTeamWorker($pdo,$worker);$from=gszTeamDate($from,'Von-Datum');$to=gszTeamDate($to!==''?$to:$from,'Bis-Datum');
 if($to<$from)throw new InvalidArgumentException('„Bis“ liegt vor „von“.');if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>366)throw new InvalidArgumentException('Höchstens ein Jahr am Stück.');
 $pdo->prepare('INSERT INTO worker_absences(worker_id,kind,from_date,to_date,note) VALUES(?,?,?,?,?)')->execute([$worker,$kind,$from,$to,gszLText($note,500)]);$id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'absence_added',['id'=>$id,'worker'=>$worker]);return $id;
}
function gszAbsence(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT a.*,w.name FROM worker_absences a JOIN operations_workers w ON w.id=a.worker_id WHERE a.id=?');$q->execute([$id]);$a=$q->fetch(PDO::FETCH_ASSOC);if(!$a)throw new RuntimeException('Abwesenheit nicht gefunden.');return $a;}
function gszAbsenceDelete(PDO $pdo,int $admin,int $id):void {gszAbsence($pdo,$id);$pdo->prepare('DELETE FROM worker_absences WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'absence_deleted',['id'=>$id]);}
function gszAbsences(PDO $pdo,?DateTimeImmutable $today=null):array {$today??=gszTeamToday();$q=$pdo->prepare('SELECT a.*,w.name FROM worker_absences a JOIN operations_workers w ON w.id=a.worker_id WHERE a.to_date>=? ORDER BY a.from_date,w.name LIMIT 200');$q->execute([$today->modify('-14 days')->format('Y-m-d')]);return $q->fetchAll(PDO::FETCH_ASSOC);}
function gszWorkerAbsent(PDO $pdo,int $worker,string $day):?array {$q=$pdo->prepare('SELECT * FROM worker_absences WHERE worker_id=? AND ? BETWEEN from_date AND to_date LIMIT 1');$q->execute([$worker,$day]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
/** Offene Aufgaben des Abwesenden im Zeitraum (ab heute) + Vorschlag: wer kennt das Objekt, wer hat am Tag am wenigsten verplant, wer ist nicht selbst abwesend. */
function gszAbsencePlan(PDO $pdo,int $absence,?DateTimeImmutable $today=null):array {
 $a=gszAbsence($pdo,$absence);$today??=gszTeamToday();$from=max($a['from_date'],$today->format('Y-m-d'));
 $q=$pdo->prepare('SELECT t.id,t.title,t.due_date,t.start_time,t.property_id,COALESCE(t.duration_minutes,r.duration_minutes,30) minutes,p.name property FROM tasks t LEFT JOIN recurring_jobs r ON r.id=t.recurring_job_id LEFT JOIN properties p ON p.id=t.property_id WHERE t.assigned_worker_id=? AND t.done=0 AND t.due_date BETWEEN ? AND ? ORDER BY t.due_date,t.start_time IS NULL,t.start_time,t.id LIMIT 300');
 $q->execute([$a['worker_id'],$from,$a['to_date']]);$tasks=$q->fetchAll(PDO::FETCH_ASSOC);if(!$tasks)return ['absence'=>$a,'rows'=>[],'workers'=>[]];
 $ws=array_values(array_filter(gszTeamWorkers($pdo),fn($w)=>(int)$w['id']!==(int)$a['worker_id']));
 $known=[];foreach($pdo->query('SELECT worker_id,property_id FROM worker_property_intro UNION SELECT DISTINCT worker_id,property_id FROM work_logs WHERE worker_id IS NOT NULL AND property_id IS NOT NULL')->fetchAll(PDO::FETCH_NUM) as [$w,$p])$known[(int)$w][(int)$p]=true;
 $load=[];$lq=$pdo->prepare('SELECT t.assigned_worker_id w,t.due_date d,SUM(COALESCE(t.duration_minutes,r.duration_minutes,30)) m FROM tasks t LEFT JOIN recurring_jobs r ON r.id=t.recurring_job_id WHERE t.done=0 AND t.assigned_worker_id IS NOT NULL AND t.due_date BETWEEN ? AND ? GROUP BY t.assigned_worker_id,t.due_date');
 $lq->execute([$from,$a['to_date']]);foreach($lq->fetchAll(PDO::FETCH_ASSOC) as $r)$load[(int)$r['w']][$r['d']]=(int)$r['m'];
 $absent=[];$aq=$pdo->prepare('SELECT worker_id,from_date,to_date FROM worker_absences WHERE from_date<=? AND to_date>=? AND id<>?');$aq->execute([$a['to_date'],$from,$absence]);$abs=$aq->fetchAll(PDO::FETCH_ASSOC);
 $rows=[];foreach($tasks as $t){$best=null;$bestScore=null;$why='';
  foreach($ws as $w){$wid=(int)$w['id'];foreach($abs as $x)if((int)$x['worker_id']===$wid&&$t['due_date']>=$x['from_date']&&$t['due_date']<=$x['to_date'])continue 2;
   $k=!empty($known[$wid][(int)$t['property_id']]);$m=$load[$wid][$t['due_date']]??0;$score=($k?0:100000)+$m;if($bestScore===null||$score<$bestScore){$bestScore=$score;$best=$wid;$why=($k?'kennt das Objekt':'Objekt neu für ihn/sie').' · '.intdiv($m,60).':'.str_pad((string)($m%60),2,'0',STR_PAD_LEFT).' h verplant';}}
  if($best!==null)$load[$best][$t['due_date']]=($load[$best][$t['due_date']]??0)+(int)$t['minutes'];
  $rows[]=$t+['proposal'=>$best,'why'=>$best===null?'niemand frei – bleibt bei dir':$why];}
 return ['absence'=>$a,'rows'=>$rows,'workers'=>$ws];
}
/** Umverteilen: $map task_id => worker_id (0 = nicht zugeteilt, macht der Inhaber). Nur Aufgaben, die noch beim Abwesenden liegen. */
function gszAbsenceApply(PDO $pdo,int $admin,int $absence,array $map):int {
 $a=gszAbsence($pdo,$absence);$valid=array_map('intval',array_column(gszTeamWorkers($pdo),'id'));$n=0;
 $up=$pdo->prepare('UPDATE tasks SET assigned_worker_id=?,row_version=row_version+1 WHERE id=? AND assigned_worker_id=? AND done=0 AND due_date BETWEEN ? AND ?');
 foreach($map as $task=>$w){$w=(int)$w;if($w!==0&&(!in_array($w,$valid,true)||$w===(int)$a['worker_id']))continue;$up->execute([$w?:null,(int)$task,$a['worker_id'],$a['from_date'],$a['to_date']]);$n+=$up->rowCount();}
 gszAudit($pdo,$admin,'absence_redistributed',['absence'=>$absence,'tasks'=>$n]);return $n;
}

/* ---------- Bereitschaft ---------- */
function gszOncallParse(string $day,string $time,string $what):string {$day=gszTeamDate($day,$what);$time=trim($time);if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))throw new InvalidArgumentException($what.': Uhrzeit ungültig.');return $day.' '.$time.':00';}
function gszOncallAdd(PDO $pdo,int $admin,?int $worker,string $start,string $end,string $note=''):int {
 if($worker)gszTeamWorker($pdo,$worker);if($end<=$start)throw new InvalidArgumentException('Ende muss nach dem Beginn liegen.');
 if((new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days>14)throw new InvalidArgumentException('Höchstens 14 Tage am Stück.');
 $q=$pdo->prepare('SELECT COUNT(*) FROM oncall_shifts WHERE starts_at<? AND ends_at>?');$q->execute([$end,$start]);if((int)$q->fetchColumn())throw new InvalidArgumentException('Überschneidet sich mit einem eingetragenen Dienst.');
 $pdo->prepare('INSERT INTO oncall_shifts(worker_id,starts_at,ends_at,note) VALUES(?,?,?,?)')->execute([$worker?:null,$start,$end,gszLText($note,500)]);$id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'oncall_added',['id'=>$id]);return $id;
}
function gszOncallDelete(PDO $pdo,int $admin,int $id):void {$pdo->prepare('DELETE FROM oncall_shifts WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'oncall_deleted',['id'=>$id]);}
function gszOncallList(PDO $pdo,?DateTimeImmutable $now=null,int $days=21):array {$now??=new DateTimeImmutable('now',gszTeamTz());$q=$pdo->prepare('SELECT s.*,w.name,w.phone FROM oncall_shifts s LEFT JOIN operations_workers w ON w.id=s.worker_id WHERE s.ends_at>? AND s.starts_at<? ORDER BY s.starts_at LIMIT 200');$q->execute([$now->format('Y-m-d H:i:s'),$now->modify("+$days days")->format('Y-m-d H:i:s')]);return $q->fetchAll(PDO::FETCH_ASSOC);}
/** Wer hat jetzt Bereitschaft? null = niemand eingetragen (dann der Inhaber). */
function gszOncallNow(PDO $pdo,?DateTimeImmutable $now=null):?array {$now??=new DateTimeImmutable('now',gszTeamTz());$q=$pdo->prepare('SELECT s.*,w.name,w.phone FROM oncall_shifts s LEFT JOIN operations_workers w ON w.id=s.worker_id WHERE s.starts_at<=? AND s.ends_at>? ORDER BY s.starts_at DESC LIMIT 1');$t=$now->format('Y-m-d H:i:s');$q->execute([$t,$t]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
/** WhatsApp-Text zum Weitergeben eines Türöffnungs-Einsatzes an den Diensthabenden. */
function gszOncallForward(PDO $pdo,array $shift,array $job):?string {
 if(!$shift['worker_id'])return null;$n=gszWaNumber((string)$shift['phone']);if($n==='')return null;
 $txt='Einsatz Schlüsseldienst: '.trim((string)$job['place']).(trim((string)($job['address']??''))!==''?', '.$job['address']:'').' · '.trim((string)($job['customer']??'')).(trim((string)($job['phone']??''))!==''?' · Tel. '.$job['phone']:'').' · Preis '.(($job['agreed_cents']??$job['quoted_cents']??null)!==null?number_format((int)($job['agreed_cents']??$job['quoted_cents'])/100,2,',','.').' €':'laut Telefon').'. Bitte kurz bestätigen.';
 return 'https://wa.me/'.$n.'?text='.rawurlencode($txt);
}
/** Lücken in der Bereitschaft der nächsten $days Tage (außerhalb der Bürozeit Mo–Fr und Sa, Sonntag ganztags). Nur wenn der Plan überhaupt genutzt wird. */
function gszOncallGaps(PDO $pdo,?DateTimeImmutable $now=null,int $days=7):array {
 if(!(int)$pdo->query('SELECT COUNT(*) FROM oncall_shifts')->fetchColumn())return [];$now??=new DateTimeImmutable('now',gszTeamTz());$s=gszSetting($pdo,'oncall_office_from')?:'08:00';$e=gszSetting($pdo,'oncall_office_to')?:'17:00';
 $shifts=gszOncallList($pdo,$now,$days+1);$gaps=[];$day=$now->setTime(0,0);
 for($i=0;$i<$days;$i++){$d=$day->modify("+$i days");$wd=(int)$d->format('N');
  [$bs,$be]=$wd===6?[gszSetting($pdo,'oncall_sat_from'),gszSetting($pdo,'oncall_sat_to')]:[$s,$e];
  $blocks=$wd===7||($wd===6&&($bs===''||$be===''))?[[$d,$d->modify('+1 day')]]:[[$d,new DateTimeImmutable($d->format('Y-m-d').' '.$bs,gszTeamTz())],[new DateTimeImmutable($d->format('Y-m-d').' '.$be,gszTeamTz()),$d->modify('+1 day')]];
  foreach($blocks as [$a,$b]){if($b<=$now)continue;$a=max($a,$now);$cov=0;foreach($shifts as $x){$xs=new DateTimeImmutable($x['starts_at'],gszTeamTz());$xe=new DateTimeImmutable($x['ends_at'],gszTeamTz());$o=min($b->getTimestamp(),$xe->getTimestamp())-max($a->getTimestamp(),$xs->getTimestamp());if($o>0)$cov+=$o;}
   if($cov<($b->getTimestamp()-$a->getTimestamp())-60)$gaps[]=[$a,$b];}}
 return $gaps;
}

/* ---------- Hinweise für „Heute“ ---------- */
function gszTeamAttention(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszTeamReady($pdo))return [];$today??=gszTeamToday();$d=$today->format('Y-m-d');$o=[];
 $c=gszApplicantCounts($pdo);if($c['neu'])$o[]=['team.php?tab=bewerbungen',$c['neu']===1?'1 neue Bewerbung – kurz melden':$c['neu'].' neue Bewerbungen – kurz melden'];
 $q=$pdo->prepare("SELECT id,name FROM applicants WHERE status='kontaktiert' AND callback_on IS NOT NULL AND callback_on<=? ORDER BY callback_on LIMIT 5");$q->execute([$d]);foreach($q->fetchAll(PDO::FETCH_ASSOC) as $a)$o[]=['bewerbung.php?id='.(int)$a['id'],'Bewerbung '.$a['name'].': Rückruf fällig'];
 $q=$pdo->prepare("SELECT id,name,trial_at FROM applicants WHERE status='probetag' AND DATE(trial_at) BETWEEN ? AND ? ORDER BY trial_at LIMIT 5");$q->execute([$d,$today->modify('+1 day')->format('Y-m-d')]);
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $a){$t=new DateTimeImmutable($a['trial_at']);$o[]=['bewerbung.php?id='.(int)$a['id'],'Probetag '.$a['name'].' '.($t->format('Y-m-d')===$d?'heute':'morgen').' um '.$t->format('H:i').' Uhr'];}
 $q=$pdo->prepare("SELECT id,name,trial_at FROM applicants WHERE status='probetag' AND DATE(trial_at)<? ORDER BY trial_at LIMIT 5");$q->execute([$d]);foreach($q->fetchAll(PDO::FETCH_ASSOC) as $a)$o[]=['bewerbung.php?id='.(int)$a['id'],'Probetag '.$a['name'].' war – einstellen oder absagen?'];
 // Abwesenheiten mit noch zugeteilten Terminen (ab heute, Beginn innerhalb 7 Tagen)
 $q=$pdo->prepare('SELECT a.id,w.name,a.from_date,(SELECT COUNT(*) FROM tasks t WHERE t.assigned_worker_id=a.worker_id AND t.done=0 AND t.due_date BETWEEN GREATEST(a.from_date,?) AND a.to_date) n FROM worker_absences a JOIN operations_workers w ON w.id=a.worker_id WHERE a.to_date>=? AND a.from_date<=? HAVING n>0');
 $q->execute([$d,$d,$today->modify('+7 days')->format('Y-m-d')]);foreach($q->fetchAll(PDO::FETCH_ASSOC) as $a)$o[]=['team.php?tab=abwesenheit&a='.(int)$a['id'].'#a'.(int)$a['id'],$a['name'].' '.($a['from_date']<=$d?'ist abwesend':'fehlt ab '.(new DateTimeImmutable($a['from_date']))->format('d.m.')).' – '.$a['n'].' Termin'.((int)$a['n']===1?'':'e').' umverteilen'];
 // Unterweisungen
 $due=0;$miss=0;foreach(gszTeamWorkers($pdo) as $w)foreach(gszTrainingState($pdo,$w,$today) as $s){if($s['state']==='faellig')$due++;if($s['state']==='fehlt')$miss++;}
 if($due||$miss)$o[]=['team.php',trim(($due?$due.' Unterweisung'.($due===1?'':'en').' fällig':'').($due&&$miss?' · ':'').($miss?$miss.' Pflicht-Unterweisung'.($miss===1?'':'en').' noch nie eingetragen':''))];
 $gaps=gszOncallGaps($pdo,new DateTimeImmutable('now',gszTeamTz()),4);if($gaps){$g=$gaps[0][0];$o[]=['team.php?tab=bereitschaft','Bereitschaft: ab '.GSZ_TEAM_WD[(int)$g->format('N')].' '.$g->format('d.m., H:i').' Uhr niemand eingetragen (dann du)'];}
 return $o;
}
const GSZ_TEAM_WD=['','Mo','Di','Mi','Do','Fr','Sa','So'];
