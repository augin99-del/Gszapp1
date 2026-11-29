<?php
declare(strict_types=1);
// Schema 480: Einsatz-Nachweis – Checklisten, Helfer-Häkchen, Mängel durch Helfer, Streuprotokoll (Frist 06:00), Monatsbericht, Mail-Entwürfe. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/worker_app.php';require_once dirname(__DIR__).'/private/proof.php';require_once dirname(__DIR__).'/private/service_pdf.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_proof_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function pf(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function pfBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}pf($ok,$s);}
$r=gszInstallFresh($p);pf($r['schema']==='520'&&$r['tables']===108&&gszProofReady($p)&&gszSchemaCurrent($p),'fresh install 480, 92 tables');
pf(gszSetting($p,'winter_deadline')==='06:00'&&gszSetting($p,'weather_task_time')==='04:30','defaults: deadline 06:00, tasks 04:30');
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
$p->exec("INSERT INTO customers(name,email) VALUES('HV Alpha GmbH','hv@example.invalid'),('Ohne Mail','')");
$p->exec("INSERT INTO properties(customer_id,name,address) VALUES(1,'Haus A','A-Str. 1'),(1,'Haus B','B-Str. 2'),(2,'Haus C','C-Str. 3')");
$p->exec("INSERT INTO recurring_jobs(property_id,title,frequency) VALUES(1,'Treppenhausreinigung','weekly'),(1,'Winterdienst','seasonal')");$rTh=1;$rWd=2;
$p->exec("INSERT INTO operations_workers(name,kind,active) VALUES('Mitarbeiter A','employee',1)");$w=(int)$p->lastInsertId();
// Checklisten
pf(gszChecklistSave($p,$a,1,null,"Licht im Keller prüfen\n- Haustür schließt?\n\nLicht im Keller prüfen")===2,'general list, duplicates/empty dropped');
pf(gszChecklistSave($p,$a,1,$rTh,"Geländer feucht wischen\nFußmatten ausklopfen\nFenster Treppenhaus")===3,'list per rule');
pfBad(fn()=>gszChecklistSave($p,$a,2,$rTh,'x'),'rule of other property rejected');
pf(count(gszChecklist($p,1,$rTh))===5&&count(gszChecklist($p,1,$rWd))===2&&count(gszChecklist($p,1))===2,'checklist = general + rule');
// Einsatz mit Häkchen
$today=(new DateTimeImmutable('today',gszProofTz()))->format('Y-m-d');
$p->prepare("INSERT INTO tasks(property_id,title,due_date,recurring_job_id,assigned_worker_id) VALUES(1,'Treppenhausreinigung',?,?,?)")->execute([$today,$rTh,$w]);$t1=(int)$p->lastInsertId();
$log=gszWorkerStart($p,$w,$t1);$cl=gszWorkerChecklist($p,$w,$log);pf(count($cl)===5&&!$cl[0]['done'],'worker sees 5 points');
gszWorkerCheck($p,$w,$log,(int)$cl[0]['id'],true);gszWorkerCheck($p,$w,$log,(int)$cl[2]['id'],true);gszWorkerCheck($p,$w,$log,(int)$cl[2]['id'],false);gszWorkerCheck($p,$w,$log,(int)$cl[3]['id'],true);
pf(count(array_filter(gszWorkerChecklist($p,$w,$log),fn($i)=>$i['done']))===2,'toggle works');
pfBad(fn()=>gszWorkerCheck($p,$w,$log,99999,true),'foreign item rejected');pfBad(fn()=>gszWorkerCheck($p,$w+1,$log,(int)$cl[0]['id'],true),'foreign worker rejected');
$seal=gszChecklistSeal($p,$w,$log);gszWorkerFinish($p,$w,$log,'');pf($seal===['total'=>5,'done'=>2]&&(int)$p->query("SELECT COUNT(*) FROM work_log_checks WHERE work_log_id=$log")->fetchColumn()===5,'sealed: all 5 points stored');
pfBad(fn()=>gszWorkerCheck($p,$w,$log,(int)$cl[1]['id'],true),'no changes after finish');
gszChecklistSave($p,$a,1,$rTh,"Neu");pf((int)$p->query("SELECT COUNT(*) FROM work_log_checks WHERE work_log_id=$log AND label='Geländer feucht wischen'")->fetchColumn()===1,'old proof keeps labels after list change');
// Mangel durch Helfer
$p->prepare("INSERT INTO tasks(property_id,title,due_date,assigned_worker_id) VALUES(2,'Hausmeister',?,?)")->execute([$today,$w]);$t2=(int)$p->lastInsertId();
$d=gszWorkerDefect($p,$w,$t2,['location'=>'2. OG','message'=>'Licht defekt']);$row=$p->query("SELECT * FROM defect_reports WHERE id=$d")->fetch();
pf($row['source']==='helfer'&&(int)$row['worker_id']===$w&&(int)$row['property_id']===2&&$row['contact']==='Helfer: Mitarbeiter A'&&$row['status']==='neu','defect by worker');
pfBad(fn()=>gszWorkerDefect($p,$w,$t2,['message'=>'x']),'too short');pfBad(fn()=>gszWorkerDefect($p,$w,$t1+100,['message'=>'Licht defekt']),'not own task');
// Streuprotokoll aus der Helfer-App: früh = rechtzeitig, simuliert spät
$p->prepare("INSERT INTO tasks(property_id,title,due_date,recurring_job_id,assigned_worker_id) VALUES(1,'Winterdienst – Glätte',?,?,?)")->execute([$today,$rWd,$w]);$t3=(int)$p->lastInsertId();
$l3=gszWorkerStart($p,$w,$t3);pfBad(fn()=>gszWinterInput([]),'cleared or gritted required');pfBad(fn()=>gszWinterInput(['gritted'=>'1','material'=>'ohne']),'material required when gritted');
$p->prepare('UPDATE work_logs SET started_at=?,ended_at=? WHERE id=?')->execute([(new DateTimeImmutable($today.' 04:40',gszProofTz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),(new DateTimeImmutable($today.' 05:30',gszProofTz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),$l3]);
$wl=gszWinterFromWorker($p,$w,$l3,['gritted'=>'1','cleared'=>'1','material'=>'salz','areas'=>'Gehweg vorne']);$x=$p->query("SELECT * FROM winter_logs WHERE id=$wl")->fetch();
pf((int)$x['late']===0&&$x['day']===$today&&$x['person']==='Mitarbeiter A'&&$x['material']==='salz'&&substr((string)$x['deadline'],0,5)==='06:00','worker log on time');
pf(gszWinterIsLate('2026-12-01',new DateTimeImmutable('2026-12-01 06:20'),'06:00')&&!gszWinterIsLate('2026-12-01',new DateTimeImmutable('2026-12-01 05:59'),'06:00')&&gszWinterIsLate('2026-12-01',new DateTimeImmutable('2026-12-02 01:00'),'06:00'),'late rule');
// Von Hand
$y=(new DateTimeImmutable('yesterday',gszProofTz()))->format('Y-m-d');
$m1=gszWinterAdd($p,$a,['property_id'=>'1','day'=>$y,'from'=>'05:50','to'=>'06:25','gritted'=>'1','material'=>'splitt','person'=>'']);$mx=$p->query("SELECT * FROM winter_logs WHERE id=$m1")->fetch();
pf((int)$mx['late']===1&&$mx['person']===gszSetting($p,'owner_name'),'manual entry late, person = owner');
pfBad(fn()=>gszWinterAdd($p,$a,['property_id'=>'1','day'=>(new DateTimeImmutable('+2 days'))->format('Y-m-d'),'to'=>'05:00','gritted'=>'1','material'=>'salz']),'no future entries');
pfBad(fn()=>gszWinterDelete($p,$a,$wl),'worker log cannot be deleted');gszWinterDelete($p,$a,$m1);pf((int)$p->query("SELECT COUNT(*) FROM winter_logs")->fetchColumn()===1,'manual log deletable');
gszWinterAdd($p,$a,['property_id'=>'1','day'=>$y,'to'=>'05:10','cleared'=>'1','material'=>'ohne']);
$s=gszWinterSeason('2026-11-29');pf($s['from']==='2026-10-01'&&$s['to']==='2027-04-30'&&$s['label']==='2026/27','season');pf(gszWinterSeason('2027-02-10')['key']==='2026','season in february');
$pdf=gszWinterPdf($p,['id'=>1,'name'=>'Haus A','address'=>'A-Str. 1'],$s['from'],$s['to'],'Saison');pf(str_starts_with($pdf,'%PDF'),'winter pdf');
// Monatsbericht enthält Checklisten + Streuprotokoll
$month=substr($today,0,7);$d=gszPortalData($p,1,$month);pf(isset($d['checks'][$log])&&count($d['checks'][$log])===5&&count($d['winter'])>=1,'portal data has checks and winter');
$mp=gszMonthReportPdf($p,['id'=>1,'name'=>'Haus A','address'=>'A-Str. 1'],$d);pf(str_starts_with($mp,'%PDF')&&strlen($mp)>3000,'month report pdf');
// Leistungsnachweise je Kunde
$c=gszProofCandidates($p,$month);$alpha=array_values(array_filter($c,fn($x)=>$x['customer_id']===1))[0]??null;pf($alpha&&count($alpha['properties'])===2&&$alpha['sent']===null,'candidate HV with 2 objects');
$ids=gszProofPrepare($p,$a,$month,1);pf(count($ids)===1&&(int)$p->query('SELECT COUNT(*) FROM mail_draft_attachments WHERE draft_id='.$ids[0])->fetchColumn()===2,'one draft, two pdfs');
pf((string)$p->query('SELECT to_address FROM mail_drafts WHERE id='.$ids[0])->fetchColumn()==='hv@example.invalid'&&str_contains((string)$p->query('SELECT body FROM mail_drafts WHERE id='.$ids[0])->fetchColumn(),'Haus A'),'draft addressed with object list');
pf(gszProofDraftState($p,implode(',',$ids))==='draft','state draft');
$att=gszProofAttention($p,(new DateTimeImmutable($month.'-01'))->modify('+1 month')->modify('+2 days'));pf(count($att)===1&&str_contains($att[0][1],'1 Mail vorbereitet'),'attention: prepared mail');
// Automatik: am 2. des Folgemonats 08:00 – HV schon vorbereitet, Kunde ohne Mail wird übersprungen
$p->prepare("INSERT INTO tasks(property_id,title,due_date,done,completed_on) VALUES(3,'Reinigung',?,1,?)")->execute([$today,$today]);
$next=(new DateTimeImmutable($month.'-02 08:00',gszProofTz()))->modify('+1 month');pf(gszProofAuto($p,$next)===0,'auto: nothing new (already prepared, other without mail)');
pf(gszProofAuto($p,$next->setTime(6,0))===0&&gszProofAuto($p,$next->modify('+10 days'))===0,'auto only day 1-5 from 07:00');
$att=gszProofAttention($p,$next);pf(str_contains(json_encode($att,JSON_UNESCAPED_UNICODE),'1 Kunde noch ohne Mail'),'attention: customer without mail');
gszSettingSet($p,'proof_auto','0');pf(gszProofAuto($p,$next)===0,'auto off');
pf((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action IN('checklist_saved','defect_by_worker','winter_logged','proof_prepared')")->fetchColumn()>=5,'audited');
echo "Proof PASS ($n checks; synthetic data).\n";
