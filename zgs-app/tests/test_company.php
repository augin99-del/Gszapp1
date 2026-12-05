<?php
declare(strict_types=1);
// Schema 530 Firma & Risiko: Fristen (Vorlagen, Zustand, Erledigt → nächste, Dokument, Push), AV-Vertrag (PDF, Mail, Status), Statusseite + Überwachung. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
define('GSZ_TEST_UPLOADS',true);
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/company.php';require_once dirname(__DIR__).'/private/push.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_company_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function co(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function coBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}co($ok,$s);}
$r=gszInstallFresh($p);co($r['schema']==='540'&&$r['tables']===115&&gszCompanyReady($p)&&gszSchemaCurrent($p),'fresh install 530, 110 tables: '.$r['tables']);
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();gszSettingSet($p,'company','Muster Gebäudeservice');
$t=new DateTimeImmutable('2026-11-29');
// Fristen
coBad(fn()=>gszDeadlineSave($p,$a,['title'=>'','due_on'=>'2026-12-01']),'title required');coBad(fn()=>gszDeadlineSave($p,$a,['title'=>'X','due_on'=>'31.02.2026']),'date checked');
[$cat,$title,$rep,$rem]=GSZ_DL_PRESETS['haftpflicht'];
$h=gszDeadlineSave($p,$a,['category'=>$cat,'title'=>$title,'due_on'=>'01.01.2027','repeat_months'=>$rep,'remind_days'=>$rem,'provider'=>'Versicherer X','ref_no'=>'BH-123','amount'=>'480,00']);
$hu=gszDeadlineSave($p,$a,['category'=>'fahrzeug','title'=>'HU Transporter','due_on'=>'2026-11-20','repeat_months'=>24,'remind_days'=>30,'provider'=>'GT-XX 1']);
$le=gszDeadlineSave($p,$a,['category'=>'leasing','title'=>'Leasing-Ende Transporter','due_on'=>'2027-06-30','repeat_months'=>0,'remind_days'=>90]);
$D=gszDeadline($p,$h);co($D['amount_cents']===48000&&$D['ref_no']==='BH-123','saved with amount');
co(gszDeadlineState($D,$t)==='due'&&gszDeadlineState(gszDeadline($p,$hu),$t)==='over'&&gszDeadlineState(gszDeadline($p,$le),$t)==='ok','states');
$att=gszDeadlineAttention($p,$t);co(count($att)===2&&str_starts_with($att[0][1],'Abgelaufen seit 20.11.2026: HU Transporter'),'attention: '.json_encode($att,JSON_UNESCAPED_UNICODE));
// Push (mit Test-Sender)
co(gszDeadlinePush($p,$t)>=0&&(int)$p->query("SELECT COUNT(*) FROM push_events WHERE kind='deadlines'")->fetchColumn()===2,'push events once per stage');gszDeadlinePush($p,$t);co((int)$p->query("SELECT COUNT(*) FROM push_events WHERE kind='deadlines'")->fetchColumn()===2,'no duplicate push');
// Erledigt
co(gszDeadlineDone($p,$a,$hu)==='2028-11-20','HU done → +24 months');co(gszDeadlineDone($p,$a,$h,'2028-01-01')==='2028-01-01','explicit next date');
co(gszDeadlineDone($p,$a,$le)===null&&count(gszDeadlines($p))===2&&count(gszDeadlines($p,false))===1,'one-off archived');
$p->exec("UPDATE company_deadlines SET due_on='2024-03-01' WHERE id=$hu");co(gszDeadlineDone($p,$a,$hu)>=gszCoToday()->format('Y-m-d'),'catch-up into future');
// Dokument
$tmp=tempnam(sys_get_temp_dir(),'gszpdf');file_put_contents($tmp,"%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");gszDeadlineFile($p,$a,$h,['name'=>'Police 2027.pdf','tmp_name'=>$tmp,'size'=>filesize($tmp),'error'=>UPLOAD_ERR_OK]);
$D=gszDeadline($p,$h);co($D['file_mime']==='application/pdf'&&is_file(gszDlFileDir().'/'.$D['file_stored'])&&$D['file_name']==='Police 2027.pdf','file stored');
file_put_contents($tmp,'<?php echo 1;');coBad(fn()=>gszDeadlineFile($p,$a,$h,['name'=>'x.php','tmp_name'=>$tmp,'size'=>13,'error'=>UPLOAD_ERR_OK]),'only pdf/jpg/png');
$stored=gszDlFileDir().'/'.$D['file_stored'];gszDeadlineDelete($p,$a,$h);co(!is_file($stored),'file removed with deadline');@unlink($tmp);
// AV-Vertrag
$p->exec("INSERT INTO customers(name,email,billing_address) VALUES('HV Alpha GmbH','hv@example.invalid','Weg 1\n33330 Gütersloh'),('Privat ohne Mail','','')");
$c=array_column(gszDpaCustomers($p),null,'name');co(count($c)===2&&!$c['HV Alpha GmbH']['sent_on'],'dpa list');
$pdf=gszDpaPdf($p,$c['HV Alpha GmbH']+['billing_address'=>"Weg 1\n33330 Gütersloh"]);co(str_starts_with($pdf,'%PDF')&&strlen($pdf)>3000,'dpa pdf');co(count(gszDpaTom($p))===7&&str_contains(implode(' ',gszDpaTom($p)),'HTTPS'),'default TOM');
gszSettingSet($p,'dpa_tom',"Eigene Maßnahme 1\nEigene Maßnahme 2");co(gszDpaTom($p)===['Eigene Maßnahme 1','Eigene Maßnahme 2'],'own TOM');
$d=gszDpaMailDraft($p,$a,(int)$c['HV Alpha GmbH']['id']);co($d>0&&(int)$p->query('SELECT COUNT(*) FROM mail_draft_attachments')->fetchColumn()===1,'dpa mail with pdf');coBad(fn()=>gszDpaMailDraft($p,$a,(int)$c['Privat ohne Mail']['id']),'no email');
gszDpaMark($p,$a,(int)$c['HV Alpha GmbH']['id'],'signed');$c=array_column(gszDpaCustomers($p),null,'name');co($c['HV Alpha GmbH']['sent_on']&&$c['HV Alpha GmbH']['signed_on'],'sent + signed');coBad(fn()=>gszDpaMark($p,$a,99999,'sent'),'unknown customer');
// Status
$now=strtotime('2026-11-29 12:00:00 UTC');$st=array_column(array_map(fn($x)=>['k'=>$x[0],'s'=>$x[2],'t'=>$x[3]],gszStatusChecks($p,$now)),null,'k');
co($st['wecker']['s']==='bad'&&str_contains($st['wecker']['t'],'Noch nie'),'wecker never');gszSettingSet($p,'tick_last','2026-11-29 11:50:00');co(array_column(gszStatusChecks($p,$now,false),2,0)['wecker']==='ok','wecker ok');
gszSettingSet($p,'tick_last','2026-11-29 11:00:00');co(array_column(gszStatusChecks($p,$now,false),2,0)['wecker']==='warn','wecker late');
co(isset($st['push'],$st['backup'],$st['disk'],$st['db'],$st['weather'],$st['mail'])&&$st['db']['s']==='ok'&&str_contains($st['db']['t'],'540'),'all checks, db 530');
$p->exec("INSERT INTO mail_folders(name,last_sync,last_error) VALUES('INBOX','2026-11-29 11:55:00','AUTHENTICATIONFAILED')");$x=array_column(gszStatusChecks($p,$now,false),null,0)['mail'];co($x[2]==='bad'&&str_contains($x[3],'AUTHENTICATIONFAILED'),'mail error');
co(gszStatusWatch($p,$now)>=0&&(int)$p->query("SELECT COUNT(*) FROM push_events WHERE kind='system' AND event_key LIKE 'status:mail:%'")->fetchColumn()===1,'system push for mail');gszStatusWatch($p,$now);co((int)$p->query("SELECT COUNT(*) FROM push_events WHERE kind='system' AND event_key LIKE 'status:mail:%'")->fetchColumn()===1,'once a day');
co(str_contains(json_encode(gszStatusAttention($p),JSON_UNESCAPED_UNICODE),'Mail-Abruf'),'attention mail problem');
co(gszHumanBytes(1536)==='1,5 KB'&&gszHumanBytes(5*1048576)==='5,0 MB','bytes');
co((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'deadline%' OR action LIKE 'dpa%'")->fetchColumn()>=10,'audited');
echo "PASS test_company :: $n checks\n";
