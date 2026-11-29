<?php
declare(strict_types=1);
// Paket 4 Steuerung: Monatskennzahlen, Rentabilität je Objekt, Reaktionszeit, Kapazität, Preis-Rechner. Synthetische Daten, keine Migration.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/control.php';require_once dirname(__DIR__).'/private/reports.php';require_once dirname(__DIR__).'/private/service_pdf.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_control_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function ct(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
$r=gszInstallFresh($p);ct($r['schema']==='520'&&$r['tables']===108,'fresh install 500');
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
$p->exec("INSERT INTO customers(name) VALUES('HV Alpha GmbH'),('HV Beta')");
$p->exec("INSERT INTO properties(customer_id,name,address) VALUES(1,'Haus A','A-Str. 1'),(1,'Haus B','B-Str. 2'),(2,'Haus C','C-Str. 3')");
$ins=$p->prepare("INSERT INTO property_contracts(property_id,customer_id,status,customer_kind,client_name,object_name,services,price_cents,price_period,vat_mode,starts_on,ends_on,signed_on,cancelled_on) VALUES(?,?,?,'business',?,?,'x',?,?,'zzgl',?,?,?,?)");
$ins->execute([1,1,'aktiv','HV Alpha GmbH','Haus A',20000,'month','2026-01-01',null,'2026-10-20',null]);
$ins->execute([2,1,'aktiv','HV Alpha GmbH','Haus B',120000,'year','2025-06-01',null,null,null]);
$ins->execute([3,2,'gekuendigt','HV Beta','Haus C',3000,'visit','2026-02-01','2026-12-31',null,'2026-11-05']);
$ins->execute([3,2,'entwurf','HV Beta','Haus C',99900,'month','2026-01-01',null,null,null]);
// Haus C: 2 erledigte Regeltermine im November
$p->exec("INSERT INTO recurring_jobs(property_id,title,frequency,duration_minutes) VALUES(3,'Treppenhaus','weekly',40),(1,'Treppenhaus','weekly',60)");
$p->exec("INSERT INTO tasks(property_id,title,due_date,done,recurring_job_id,completed_on) VALUES(3,'Treppenhaus','2026-11-03',1,1,'2026-11-03'),(3,'Treppenhaus','2026-11-10',1,1,'2026-11-10'),(3,'Treppenhaus','2026-11-17',0,1,NULL)");
$k=gszCtlMonth($p,'2026-11');ct($k['mrr']===20000+10000+6000,'mrr: month + year/12 + visit×2 (draft ignored)');ct($k['contracts']===3&&$k['customers']===2,'contracts/customers');
ct($k['cancellations']===1&&$k['new_contracts']===0,'cancellations');ct(gszCtlMonth($p,'2026-10')['new_contracts']===1,'new contract in october');
ct(gszCtlMonth($p,'2027-01')['mrr']===30000,'ended contract no longer counted');
// Angebote, Schlüsseldienst, Anfragen
$p->exec("INSERT INTO offers(status,client_name,items_json,sent_on,decided_on) VALUES('angenommen','X','[]','2026-11-02','2026-11-09'),('abgelehnt','Y','[]','2026-11-03','2026-11-20'),('versendet','Z','[]','2026-11-04',NULL)");
$p->exec("INSERT INTO lock_jobs(job_date,place,kind,amount_cents,status) VALUES('2026-11-05','Gütersloh','zugefallen',9000,'erledigt'),('2026-11-06','Verl','zugefallen',12000,'erledigt'),('2026-11-07','Rheda','zugefallen',8000,'offen'),('2025-11-07','Rheda','zugefallen',5000,'erledigt')");
$p->exec("INSERT INTO leads(source,name,created_at) VALUES('website','A','2026-11-02 10:00:00'),('website','B','2026-11-03 10:00:00')");
$p->exec("INSERT INTO leads(source,name,created_at,note) VALUES('website','C','2026-11-03 10:00:00','".GSZ_LEAD_DELETED."')");
$k=gszCtlMonth($p,'2026-11');ct($k['offers_sent']===3&&$k['offers_won']===1&&$k['offers_lost']===1,'offers');ct($k['lock_jobs']===2&&$k['lock_revenue']===21000,'lock: only finished');
ct($k['leads']===2,'leads without deleted');ct(gszCtlMonth($p,'2025-11')['lock_revenue']===5000,'previous year');
// Helfer-Zeiten: Haus A 2×90 Min. an 2 Tagen; Haus C nur geplante Dauer (40) aus Regelaufgabe
$p->exec("INSERT INTO work_logs(property_id,performed_on,duration_minutes,description) VALUES(1,'2026-11-04',90,'R'),(1,'2026-11-11',90,'R')");
ct(gszCtlMonth($p,'2026-11')['minutes']===180,'minutes');
gszCtlSettingsSave($p,$a,['min_rate'=>'38,00','travel_min'=>'15','default_min'=>'30','week_hours'=>'20']);$S=gszCtlSettings($p);ct($S['min_rate']===3800&&$S['week_hours']===20,'settings');
$P=gszCtlProfitability($p,'2026-11',1);$rows=array_column($P['rows'],null,'property_id');
ct($rows[1]['work_min']===180&&$rows[1]['travel_min']===30&&$rows[1]['rate']===5714&&$rows[1]['status']==='ok','Haus A: 200 € / 3,5 h = 57,14 €/h');
ct($rows[3]['work_min']===80&&$rows[3]['measured_min']===0&&$rows[3]['rate']===3273&&$rows[3]['status']==='bad','Haus C: planned duration, below floor');
ct($rows[2]['rate']===null&&$rows[2]['status']==='none','Haus B: no times');ct($P['rows'][0]['property_id']===3&&end($P['rows'])['property_id']===2,'sorted worst first, none last');
$p->exec("UPDATE work_logs SET duration_minutes=125");ct(array_column(gszCtlProfitability($p,'2026-11',1)['rows'],null,'property_id')[1]['status']==='part','knapp within 15 %');
ct(count(gszCtlProfitability($p,'2026-11',3)['months'])===3,'3-month window');
// Hinweis „Heute“ nur 1.–7.
ct(count(gszCtlAttention($p,new DateTimeImmutable('2026-12-02')))===1&&str_contains(gszCtlAttention($p,new DateTimeImmutable('2026-12-02'))[0][1],'Haus C'),'attention early month');ct(gszCtlAttention($p,new DateTimeImmutable('2026-12-15'))===[],'no attention mid-month');
// Reaktionszeit
$p->exec("INSERT INTO defect_reports(property_id,location,message,status,created_at,handled_at) VALUES(1,'TH','a','erledigt','2026-11-02 08:00:00','2026-11-02 10:00:00'),(1,'TH','b','uebernommen','2026-11-03 08:00:00','2026-11-03 12:00:00'),(3,'K','c','erledigt','2026-11-04 08:00:00','2026-11-06 08:00:00'),(3,'K','d','neu','2026-11-05 08:00:00',NULL)");
$R=gszCtlReaction($p,'2026-11-01','2026-11-30');ct($R['n']===3&&$R['median_h']===4.0&&$R['within24']===67,'reaction median 4h, 67 % within 24h');
ct(gszCtlReaction($p,'2026-11-01','2026-11-30',null,1)['median_h']===3.0&&gszCtlReaction($p,'2026-11-01','2026-11-30',3)['n']===1,'per HV / per object');
ct(gszReactionText(gszCtlReaction($p,'2026-11-01','2026-11-30',null,1))==='im Mittel 3,0 Std. · 100 % binnen 24 Std. (2 Meldungen)','reaction text');ct(gszReactionText(['n'=>0])==='noch keine bearbeiteten Meldungen','empty text');
$d=gszPortalData($p,1,'2026-11','2026-11-29');ct($d['reaction']['n']===2,'portal data has reaction');$prop=$p->query('SELECT * FROM properties WHERE id=1')->fetch();ct(str_starts_with(gszMonthReportPdf($p,$prop,$d),'%PDF'),'month report pdf with reaction');
// Kapazität: Woche ab Mo 30.11.2026
$p->exec("INSERT INTO tasks(property_id,title,due_date,done,duration_minutes) VALUES(1,'X','2026-12-01',0,600),(1,'Y','2026-12-01',0,300),(2,'Z','2026-12-02',0,NULL),(2,'W','2026-12-09',0,60)");
$C=gszCtlCapacity($p,4,new DateTimeImmutable('2026-12-02'));$w=$C['weeks'][0];ct($w['from']==='2026-11-30'&&$w['tasks']===3&&$w['minutes']===600+300+30+2*15,'week minutes incl. default + travel per stop');
ct($w['pct']===(int)round(100*960/1200)&&$w['status']==='ok','capacity pct');$p->exec("UPDATE tasks SET duration_minutes=900 WHERE title='X'");ct(gszCtlCapacity($p,4,new DateTimeImmutable('2026-12-02'))['weeks'][0]['status']==='bad','overbooked');
ct(count($C['weeks'])===4&&$C['weeks'][1]['minutes']===75,'next weeks');
// Preis-Rechner
$q=gszCtlPrice(45,4.33,15,3800);ct($q['minutes']===260&&$q['price']===16500,'price: 260 min × 38 €/h = 164,67 → 165 €');ct(gszCtlPrice(30,1,0,4000)['price']===2000,'round to 5 €');
// Untergrenze aus Kalkulation, wenn nicht gesetzt
gszSettingSet($p,'control_min_rate','');gszSettingSet($p,'calc_rate','35,50');ct(gszCtlSettings($p)['min_rate']===3550,'fallback calc_rate');
ct((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action='control_settings_saved'")->fetchColumn()===1,'audited');
echo "PASS test_control :: $n checks\n";
