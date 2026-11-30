<?php
declare(strict_types=1);
// Schema 510 Team: Bewerbungen (Website-Mail, Status, Probetag, Einstellung, Löschfrist), Einarbeitung, Unterweisungen, Stundenzettel,
// Abwesenheit mit Umverteilung, Bereitschaft. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/team.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_team_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function tm(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function tmBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}tm($ok,$s);}
$r=gszInstallFresh($p);tm($r['schema']==='530'&&$r['tables']===110&&gszTeamReady($p)&&gszSchemaCurrent($p),'fresh install 530, 110 tables: '.$r['tables']);
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
// Bewerbung per Website-Mail
$p->exec("INSERT INTO mail_folders(name) VALUES('INBOX')");$fid=(int)$p->lastInsertId();
$body="Neue Anfrage über gebaeudeservice-zentrum.de\n\nAnfrageart: Karriere\nBereich: Reinigungskraft\nName: Erika Probe\nTelefon: 0176 1234567\nE-Mail: erika@example.invalid\nPLZ / Ort: 33330 Gütersloh\nNachricht: Ich habe Erfahrung\nund Führerschein.\n\n---\nAutomatisch";
$ins=$p->prepare("INSERT INTO mail_messages(folder_id,uidvalidity,remote_uid,message_id,sender,recipients,subject,sent_at,body) VALUES(?,1,?,?,'web@example.invalid','x@example.invalid',?,NOW(),?)");
$ins->execute([$fid,1,'<a1@x>','Neue Website-Anfrage – Karriere',$body]);$ins->execute([$fid,2,'<a2@x>','Neue Website-Anfrage – Treppenhausreinigung',str_replace(["Anfrageart: Karriere\nBereich: Reinigungskraft"],["Anfrageart: Treppenhausreinigung"],$body)]);
tm(gszLeadsFromMail($p)===1,'one lead, one applicant');tm(gszLeadsFromMail($p)===0,'idempotent');
$ap=gszApplicants($p);tm(count($ap)===1&&$ap[0]['role']==='Reinigungskraft'&&$ap[0]['name']==='Erika Probe'&&str_contains($ap[0]['message'],'Führerschein')&&$ap[0]['source']==='website','applicant parsed');
tm((int)$p->query('SELECT COUNT(*) FROM leads')->fetchColumn()===1,'career not as lead');$id=(int)$ap[0]['id'];
tm(str_contains(json_encode(gszTeamAttention($p),JSON_UNESCAPED_UNICODE),'1 neue Bewerbung'),'attention new');
// manuell + Validierung
tmBad(fn()=>gszApplicantSave($p,$a,['name'=>'']),'name required');tmBad(fn()=>gszApplicantSave($p,$a,['name'=>'X','email'=>'kaputt']),'email checked');
$id2=gszApplicantSave($p,$a,['name'=>'Max Muster','role'=>'Subunternehmer / Partnerbetrieb','phone'=>'05241 1','source'=>'telefon']);
// Status: kontaktiert mit Wiedervorlage → fällig
gszApplicantStatus($p,$a,$id,'kontaktiert',['callback_on'=>'2026-11-28']);tm(str_contains(json_encode(gszTeamAttention($p,new DateTimeImmutable('2026-11-29')),JSON_UNESCAPED_UNICODE),'Erika Probe: Rückruf fällig'),'callback due');
tmBad(fn()=>gszApplicantStatus($p,$a,$id,'probetag',['trial_day'=>'2026-12-03','trial_time'=>'25:00']),'time checked');
$o=gszApplicantStatus($p,$a,$id,'probetag',['trial_day'=>'03.12.2026','trial_time'=>'08:30']);$ap1=gszApplicant($p,$id);
tm($o['appointment']&&$ap1['trial_at']==='2026-12-03 08:30:00'&&$p->query('SELECT title FROM planning_appointments WHERE id='.$o['appointment'])->fetchColumn()==='Probetag: Erika Probe','trial appointment');
$o2=gszApplicantStatus($p,$a,$id,'probetag',['trial_day'=>'2026-12-04','trial_time'=>'09:00']);tm($p->query('SELECT cancelled_at IS NOT NULL FROM planning_appointments WHERE id='.$o['appointment'])->fetchColumn()==1,'old appointment cancelled');
tm(str_contains(json_encode(gszTeamAttention($p,new DateTimeImmutable('2026-12-03')),JSON_UNESCAPED_UNICODE),'morgen um 09:00'),'trial tomorrow');tm(str_contains(json_encode(gszTeamAttention($p,new DateTimeImmutable('2026-12-05')),JSON_UNESCAPED_UNICODE),'war – einstellen'),'trial past');
[$s,$b]=gszApplicantMailText($p,gszApplicant($p,$id),'einladung');tm(str_contains($b,'04.12.2026 um 09:00'),'invite text');tm(str_contains(gszApplicantWhatsApp($p,gszApplicant($p,$id)),'wa.me/49176'),'whatsapp');
$d=gszApplicantMailDraft($p,$a,$id,'einladung');tm($d>0,'mail draft');tmBad(fn()=>gszApplicantMailDraft($p,$a,$id2,'absage'),'no email no draft');
$o=gszApplicantStatus($p,$a,$id,'eingestellt');$w1=$o['worker'];$W=gszTeamWorker($p,$w1);tm($W['name']==='Erika Probe'&&$W['kind']==='employee'&&gszApplicant($p,$id)['worker_id']==$w1,'hired → worker');
tm(gszApplicantStatus($p,$a,$id,'eingestellt')['worker']===$w1,'no duplicate worker');$w2=gszApplicantStatus($p,$a,$id2,'eingestellt')['worker'];tm(gszTeamWorker($p,$w2)['kind']==='subcontractor','subcontractor kind');
$id3=gszApplicantSave($p,$a,['name'=>'Alt Absage']);gszApplicantStatus($p,$a,$id3,'abgesagt');tm(gszApplicantPurge($p)===0,'not yet purged');$p->exec("UPDATE applicants SET decided_at=NOW()-INTERVAL 7 MONTH WHERE id=$id3");tm(gszApplicantPurge($p)===1,'purged after 6 months');
// Karriere-Anfragen aus Altbestand
$p->exec("INSERT INTO leads(source,service,name,phone,status) VALUES('website','Karriere','Alt Bewerber','0170 1','kontaktiert')");tm(gszTeamMoveCareerLeads($p)===1&&gszTeamMoveCareerLeads($p)===0,'old career leads moved once');
tm((int)$p->query("SELECT COUNT(*) FROM applicants WHERE name='Alt Bewerber' AND status='kontaktiert'")->fetchColumn()===1&&(int)$p->query("SELECT COUNT(*) FROM leads WHERE name='Alt Bewerber' AND note='".GSZ_LEAD_DELETED."'")->fetchColumn()===1,'moved and hidden');
// Einarbeitung
gszOnboardingSet($p,$a,$w1,'app',true);gszOnboardingSet($p,$a,$w1,'kleidung',true);gszOnboardingSet($p,$a,$w1,'kleidung',false);tm(array_keys(gszOnboarding($p,$w1))===['app'],'onboarding');tmBad(fn()=>gszOnboardingSet($p,$a,$w1,'xyz',true),'unknown item');
$p->exec("INSERT INTO properties(name,address) VALUES('Haus A','A-Str. 1'),('Haus B','B-Str. 2'),('Haus C','C-Str. 3')");
$w3=(int)$p->query("SELECT id FROM operations_workers WHERE id NOT IN($w1,$w2) LIMIT 1")->fetchColumn();if(!$w3){$p->exec("INSERT INTO operations_workers(name,kind) VALUES('Kurt Kollege','employee')");$w3=(int)$p->lastInsertId();}
$t=gszTeamToday();$d1=$t->modify('+2 days')->format('Y-m-d');$d2=$t->modify('+3 days')->format('Y-m-d');
$tk=$p->prepare('INSERT INTO tasks(property_id,title,due_date,done,assigned_worker_id,duration_minutes) VALUES(?,?,?,0,?,?)');
$tk->execute([1,'TH A',$d1,$w1,60]);$tA=(int)$p->lastInsertId();$tk->execute([2,'TH B',$d1,$w1,45]);$tB=(int)$p->lastInsertId();$tk->execute([3,'TH C',$d2,$w1,30]);$tC=(int)$p->lastInsertId();
$tk->execute([1,'other',$d1,$w3,300]);$tk->execute([2,'sub',$d2,$w2,30]);
$obj=array_column(gszWorkerObjects($p,$w1),null,'id');tm(count($obj)===3&&!$obj[1]['intro_on'],'objects to know');gszIntroSet($p,$a,$w1,1,true);tm((bool)array_column(gszWorkerObjects($p,$w1),null,'id')[1]['intro_on'],'intro set');
gszIntroSet($p,$a,$w2,2,true);gszWorkerInfoSave($p,$a,1,"Schlüssel im Büro der HV.\nKeller links.");tm(str_contains((string)$p->query('SELECT worker_info FROM properties WHERE id=1')->fetchColumn(),'Keller'),'worker info');
// Unterweisungen
$st=gszTrainingState($p,gszTeamWorker($p,$w1));tm($st['allgemein']['state']==='fehlt'&&$st['leiter']['state']==='none','missing required');tm(gszTrainingState($p,gszTeamWorker($p,$w2))['allgemein']['state']==='none','subcontractor not required');
tmBad(fn()=>gszTrainingAdd($p,$a,[$w1],'allgemein','2099-01-01'),'no future');tmBad(fn()=>gszTrainingAdd($p,$a,[],'allgemein','2026-01-10'),'workers required');
tm(gszTrainingAdd($p,$a,[$w1,$w3],'allgemein','2025-12-01','Inhaber')===2,'bulk training');tm(gszTrainingState($p,gszTeamWorker($p,$w1),new DateTimeImmutable('2026-11-15'))['allgemein']['state']==='bald','due soon');
tm(gszTrainingState($p,gszTeamWorker($p,$w1),new DateTimeImmutable('2026-12-02'))['allgemein']['state']==='faellig','overdue');gszTrainingAdd($p,$a,[$w1],'erstehilfe','2026-01-10');tm(gszTrainingState($p,gszTeamWorker($p,$w1),new DateTimeImmutable('2026-12-02'))['erstehilfe']['last']['next_on']==='2028-01-10','24 months');
tm(str_starts_with(gszTrainingSheetPdf($p,'allgemein','2026-11-29',[$w1,$w3],'Inhaber'),'%PDF'),'sign sheet pdf');
// Stundenzettel
$p->exec("INSERT INTO work_logs(property_id,performed_on,duration_minutes,description,worker_id,started_at,ended_at) VALUES(1,'2026-11-03',95,'Treppenhaus',$w1,'2026-11-03 07:00:00','2026-11-03 08:35:00'),(2,'2026-11-03',30,'Tonnen',$w1,'2026-11-03 09:00:00','2026-11-03 09:30:00'),(1,'2026-11-10',60,'Treppenhaus',$w1,'2026-11-10 07:00:00',NULL),(1,'2026-10-10',60,'alt',$w1,'2026-10-10 07:00:00','2026-10-10 08:00:00')");
$sh=gszTimesheet($p,$w1,'2026-11');tm(count($sh['rows'])===2&&$sh['minutes']===125&&count($sh['days'])===1&&$sh['rows'][0]['from']==='08:00'&&$sh['rows'][0]['to']==='09:35','timesheet local times, open log excluded');
tm(str_starts_with(gszTimesheetPdf($p,$sh),'%PDF'),'timesheet pdf');tmBad(fn()=>gszTimesheet($p,$w1,'2026-13'),'month checked');
// Abwesenheit + Umverteilung
tmBad(fn()=>gszAbsenceAdd($p,$a,$w1,'urlaub',$d2,$d1),'to before from');
gszIntroSet($p,$a,$w3,1,true);$ab=gszAbsenceAdd($p,$a,$w1,'krank',$t->format('Y-m-d'),$d2);$plan=gszAbsencePlan($p,$ab);$rows=array_column($plan['rows'],null,'id');
tm(count($rows)===3,'3 affected tasks');tm($rows[$tA]['proposal']===$w3&&str_contains($rows[$tA]['why'],'kennt'),'A → w3 knows object despite more load');
tm($rows[$tB]['proposal']===$w2&&str_contains($rows[$tB]['why'],'kennt das Objekt'),'B → w2 knows object');
tm(str_contains(json_encode(gszTeamAttention($p),JSON_UNESCAPED_UNICODE),'ist abwesend – 3 Termine umverteilen'),'attention absence');
gszAbsenceAdd($p,$a,$w3,'urlaub',$d1,$d1);$rows=array_column(gszAbsencePlan($p,$ab)['rows'],null,'id');tm($rows[$tA]['proposal']===$w2&&$rows[$tC]['proposal']!==null,'absent colleague skipped');
tm(gszAbsenceApply($p,$a,$ab,[$tA=>0,$tB=>$w2,$tC=>$w1,999=>$w2])===2,'applied 2 (self ignored)');tm($p->query("SELECT assigned_worker_id FROM tasks WHERE id=$tA")->fetchColumn()===null&&(int)$p->query("SELECT assigned_worker_id FROM tasks WHERE id=$tB")->fetchColumn()===$w2,'reassigned');
tm(gszAbsenceApply($p,$a,$ab,[$tB=>$w3])===0,'only tasks still with absent worker');tm(gszWorkerAbsent($p,$w1,$d1)!==null&&gszWorkerAbsent($p,$w2,$d1)===null,'absent check');
$sh=gszTimesheet($p,$w1,$t->format('Y-m'));tm(count($sh['absences'])>=1,'absence on timesheet');
// Bereitschaft
$p->exec("UPDATE operations_workers SET phone='0171 2223334' WHERE id=$w3");
tmBad(fn()=>gszOncallAdd($p,$a,$w3,'2026-12-04 18:00:00','2026-12-04 17:00:00'),'end after start');
$s1=gszOncallAdd($p,$a,$w3,gszOncallParse('2026-12-04','17:00','Beginn'),gszOncallParse('07.12.2026','08:00','Ende'));tmBad(fn()=>gszOncallAdd($p,$a,$w1,'2026-12-05 10:00:00','2026-12-05 12:00:00'),'overlap rejected');
$now=gszOncallNow($p,new DateTimeImmutable('2026-12-05 03:00',gszTeamTz()));tm($now&&(int)$now['worker_id']===$w3,'on duty');tm(gszOncallNow($p,new DateTimeImmutable('2026-12-07 08:00',gszTeamTz()))===null,'nobody → owner');
$wa=gszOncallForward($p,$now,['place'=>'Verl','address'=>'Weg 1','customer'=>'Frau Test','phone'=>'0170 9','quoted_cents'=>12000]);tm(str_starts_with($wa,'https://wa.me/49171')&&str_contains(urldecode($wa),'120,00 €'),'forward whatsapp');
$g=gszOncallGaps($p,new DateTimeImmutable('2026-12-04 12:00',gszTeamTz()),4);tm(count($g)===1&&$g[0][0]->format('Y-m-d H:i')==='2026-12-07 17:00','gaps after weekend: '.json_encode(array_map(fn($x)=>$x[0]->format('Y-m-d H:i'),$g)));
$g=gszOncallGaps($p,new DateTimeImmutable('2026-12-04 12:00',gszTeamTz()),3);tm($g===[],'weekend fully covered (Fr 17 – Mo 08, Sa-Bürozeit inklusive)');
tm((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'applicant%' OR action LIKE 'absence%' OR action LIKE 'oncall%' OR action LIKE 'training%'")->fetchColumn()>=12,'audited');
echo "PASS test_team :: $n checks\n";
