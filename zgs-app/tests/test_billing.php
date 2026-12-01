<?php
declare(strict_types=1);
// Schema 470: Abrechnungsliste – Verträge (monatlich, jährlich, je Einsatz), einmalige Angebotsposten, Merkliste; Abhaken, CSV, Hinweise. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/billing.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_billing_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function bi(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
$r=gszInstallFresh($p);bi($r['schema']==='540'&&$r['tables']===115&&gszBillingReady($p)&&gszSchemaCurrent($p),'fresh install 470, 88 tables');
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
$p->exec("INSERT INTO customers(name,billing_address) VALUES('HV Alpha GmbH','Weg 1\n33330 Gütersloh'),('Erika Probe','Probeweg 2')");
$p->exec("INSERT INTO properties(customer_id,name,address) VALUES(1,'Haus A','A-Str. 1'),(1,'Haus B','B-Str. 2'),(2,'Haus C','C-Str. 3'),(1,'Haus D','D-Str. 4'),(2,'Haus E','E-Str. 5')");
$p->exec("INSERT INTO recurring_jobs(property_id,title,frequency) VALUES(1,'Treppenhaus','weekly'),(2,'Winterdienst','seasonal'),(5,'Garten','monthly')");$rjB=(int)$p->query("SELECT id FROM recurring_jobs WHERE property_id=2")->fetchColumn();
$ins=$p->prepare("INSERT INTO property_contracts(property_id,customer_id,status,customer_kind,client_name,client_address,object_name,services,price_cents,price_period,vat_mode,starts_on,ends_on) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
$ins->execute([1,1,'aktiv','business','HV Alpha GmbH',"Weg 1\n33330 Gütersloh",'Haus A',"Treppenhausreinigung – wöchentlich\nFenster",18900,'month','zzgl','2026-01-01',null]);$cA=(int)$p->lastInsertId();
$ins->execute([2,1,'aktiv','business','HV Alpha GmbH',"Weg 1\n33330 Gütersloh",'Haus B','Winterdienst – saisonal',3500,'visit','zzgl','2026-11-01',null]);$cB=(int)$p->lastInsertId();
$ins->execute([3,2,'aktiv','consumer','Erika Probe','Probeweg 2','Haus C','Gartenpflege – jährlich',60000,'year','inkl','2025-11-15',null]);$cC=(int)$p->lastInsertId();
$ins->execute([4,1,'gekuendigt','business','HV Alpha GmbH','Weg 1','Haus D','Treppenhaus',9900,'month','zzgl','2025-01-01','2026-11-15']);$cD=(int)$p->lastInsertId();
$ins->execute([4,1,'entwurf','business','HV Alpha GmbH','Weg 1','Haus D','Entwurf',5000,'month','zzgl','2026-01-01',null]);
$ins->execute([5,2,'aktiv','consumer','Erika Probe','Probeweg 2','Haus E','Garten',null,'month','inkl','2026-01-01',null]);
// 3 erledigte Winterdienst-Einsätze im November, 1 offen, 1 im Oktober
foreach([['2026-11-03',1],['2026-11-10',1],['2026-11-20',1],['2026-11-25',0],['2026-10-30',1]] as [$d,$done])$p->prepare("INSERT INTO tasks(property_id,title,due_date,done,recurring_job_id,completed_on) VALUES(2,'Winterdienst',?,?,?,?)")->execute([$d,$done,$rjB,$done?$d:null]);
// Angebot mit einmaliger Position, angenommen im Oktober
$p->prepare("INSERT INTO offers(status,client_name,object_name,items_json,vat_mode,decided_on) VALUES('angenommen','HV Alpha GmbH','Haus A',?,'zzgl','2026-10-20')")->execute([json_encode([['t'=>'Treppenhausreinigung','p'=>18900,'per'=>'month'],['t'=>'Grundreinigung','p'=>24000,'per'=>'once']])]);$oid=(int)$p->lastInsertId();
// Schlüsseldienst auf Rechnung + freie „Rechnung offen“
$p->exec("INSERT INTO quick_notes(kind,title,note) VALUES('invoice','Türöffnung Müller','Tür zugefallen')");$nid=(int)$p->lastInsertId();$p->exec("INSERT INTO lock_jobs(job_date,place,kind,amount_cents,payment,customer,note_id) VALUES('2026-11-12','Gütersloh','zugefallen',12900,'rechnung','Müller',$nid)");
$p->exec("INSERT INTO quick_notes(kind,title,property_id) VALUES('invoice','Sperrmüll Haus A',1)");$nid2=(int)$p->lastInsertId();
$p->exec("UPDATE quick_notes SET created_at='2026-11-12 10:00:00'"); // feste Daten: Test darf nicht vom heutigen Monat abhängen
$d=gszBillingItems($p,'2026-11');$by=[];foreach($d['items'] as $i)$by[$i['key']]=$i;
bi(isset($by['contract:'.$cA])&&$by['contract:'.$cA]['amount']===18900&&str_contains($by['contract:'.$cA]['text'],'Treppenhausreinigung – wöchentlich u. a.'),'monthly contract');
bi($by['visits:'.$cB]['qty']===3&&$by['visits:'.$cB]['amount']===10500&&in_array('neu',$by['visits:'.$cB]['badges'],true),'per visit: 3 done tasks × 35 €, new');
bi($by['contract:'.$cC]['amount']===60000&&str_contains($by['contract:'.$cC]['text'],'Jahrespauschale')&&$by['contract:'.$cC]['vat']==='inkl','yearly in start month');
bi(in_array('letzter Monat',$by['contract:'.$cD]['badges'],true)&&in_array('anteilig prüfen',$by['contract:'.$cD]['badges'],true),'cancelled: last month, partial');
bi(!array_filter($d['items'],fn($i)=>str_contains($i['text'],'Entwurf')),'drafts not billed');
bi(isset($by['offer:'.$oid])&&$by['offer:'.$oid]['amount']===24000&&in_array('aus Vormonat',$by['offer:'.$oid]['badges'],true),'one-time offer item carried over until billed');
bi($by['note:'.$nid]['amount']===12900&&$by['note:'.$nid]['group']==='Müller'&&in_array('Schlüsseldienst',$by['note:'.$nid]['badges'],true),'lock job on invoice with amount');
bi($by['note:'.$nid2]['amount']===null&&$by['note:'.$nid2]['group']==='HV Alpha GmbH','free invoice note grouped under customer of the object');
$w=json_encode($d['warnings'],JSON_UNESCAPED_UNICODE);bi(str_contains($w,'Haus E')&&str_contains($w,'keinen Preis'),'warning: contract without price');
$p->exec("INSERT INTO properties(name) VALUES('Haus F')");$pf=(int)$p->lastInsertId();$p->exec("INSERT INTO recurring_jobs(property_id,title,frequency) VALUES($pf,'Reinigung','weekly')");
bi(str_contains(json_encode(gszBillingItems($p,'2026-11')['warnings'],JSON_UNESCAPED_UNICODE),'Haus F'),'warning: object with regular work but no contract');
$g=gszBillingGroups($d['items']);$alpha=array_values(array_filter($g,fn($x)=>$x['name']==='HV Alpha GmbH'))[0];bi($alpha['sum']===18900+10500+9900+24000&&$alpha['unknown'],'group sum per customer, unknown amount flagged');
$s=gszBillingSummary($d['items']);bi($s['customers']===3&&$s['open']===3,'3 customers open');
// Oktober: Jahresvertrag nicht, Einsätze 1, Angebot (entschieden 20.10.)
$o=gszBillingItems($p,'2026-10');$ok=[];foreach($o['items'] as $i)$ok[$i['key']]=$i;bi(!isset($ok['contract:'.$cC])&&!isset($ok['visits:'.$cB])&&isset($ok['offer:'.$oid])&&!isset($ok['offer:'.$oid]['badges'][0]),'october: no yearly, contract B not started, offer in its month');
// Abhaken
bi(gszBillingMark($p,$a,'2026-11',$alpha['keys'],true)===count($alpha['keys']),'mark group');$d2=gszBillingItems($p,'2026-11');bi(count(array_filter($d2['items'],fn($i)=>$i['group']==='HV Alpha GmbH'&&!$i['done']))===0,'all lines of group done');
bi($p->query("SELECT done_at FROM quick_notes WHERE id=$nid2")->fetchColumn()!==null,'invoice note done in Merkliste too');
bi(!array_filter(gszBillingItems($p,'2026-12')['items'],fn($i)=>$i['key']==='offer:'.$oid)&&!array_filter(gszBillingItems($p,'2026-12')['items'],fn($i)=>$i['key']==='note:'.$nid2),'billed one-time items gone next month');
$nov=[];foreach(gszBillingItems($p,'2026-11')['items'] as $i)$nov[$i['key']]=$i;bi(isset($nov['note:'.$nid2])&&$nov['note:'.$nid2]['done'],'note billed for November stays visible as done in November even when ticked off later');
bi(isset(array_column(gszBillingItems($p,'2026-12')['items'],null,'key')['contract:'.$cA]),'monthly contract again in december');
bi(gszBillingMark($p,$a,'2026-11',['contract:99999','evil'],true)===0,'unknown keys ignored');
gszBillingMark($p,$a,'2026-11',['contract:'.$cA,'note:'.$nid2],false);$d3=array_column(gszBillingItems($p,'2026-11')['items'],null,'key');bi(!$d3['contract:'.$cA]['done']&&!$d3['note:'.$nid2]['done'],'undo');
// Hinweis vom 1. bis 15.
$att=gszBillingAttention($p,new DateTimeImmutable('2026-12-03'));bi(count($att)===1&&str_contains($att[0][1],'Abrechnung November 2026')&&str_contains($att[0][0],'monat=2026-11'),'attention in early december');
bi(gszBillingAttention($p,new DateTimeImmutable('2026-12-20'))===[],'no attention after 15th');
// CSV
$csv=gszBillingCsv(gszBillingItems($p,'2026-11'));bi(str_contains($csv,'"HV Alpha GmbH"')&&str_contains($csv,'"105,00"')&&str_contains($csv,'"netto zzgl. USt"')&&str_contains($csv,'"Einzelpreis EUR"'),'csv');
bi((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'billing_%'")->fetchColumn()>=2,'audited');
echo "Billing PASS ($n checks; synthetic data, no invoices created).\n";
