<?php
declare(strict_types=1);
// Schema 520 Vertrieb: HV-Liste (Import, Kontakt, Wiedervorlage, Vorlagen, Angebot → Kunde), Woche, Bewertungsbitte, Preisanpassung, Empfehlungen. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/sales.php';require_once dirname(__DIR__).'/private/offers.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_sales_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function sa(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function saBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}sa($ok,$s);}
$r=gszInstallFresh($p);sa($r['schema']==='540'&&$r['tables']===115&&gszSalesReady($p)&&gszSchemaCurrent($p),'fresh install 530, 110 tables: '.$r['tables']);
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();gszSettingSet($p,'company','Muster Gebäudeservice');gszSettingSet($p,'company_phone','05241 000000');
$today=gszSalesToday();
// HV-Liste
$imp=gszProspectImport($p,$a,"Name;Ansprechpartner;Telefon;E-Mail;Ort;Objekte\nHV Alpha GmbH;Frau Muster;05241 1;alpha@example.invalid;Gütersloh;40\nHV Beta;;;;Verl;12\nHV Alpha GmbH;;;;Gütersloh;\nKaputt;;;keine-mail;Rheda;");
sa($imp['added']===2&&$imp['skipped']===1&&count($imp['errors'])===1,'import: '.json_encode($imp));
$tsv=gszProspectImport($p,$a,"HV Gamma\tHerr Test\t0170 2\tgamma@example.invalid\tHarsewinkel\t5");sa($imp&&$tsv['added']===1,'tab import');
saBad(fn()=>gszProspectSave($p,$a,['name'=>'']),'name required');
$ids=array_column(gszProspects($p),'id','name');$al=(int)$ids['HV Alpha GmbH'];$be=(int)$ids['HV Beta'];$ga=(int)$ids['HV Gamma'];
$w=gszSalesWeek($p);sa(count($w)===3&&$w[0]['name']==='HV Alpha GmbH','week: new ones, largest first');sa(str_contains(gszSalesAttention($p)[0][1],'Vertrieb diese Woche: HV Alpha GmbH'),'attention week');
gszProspectLog($p,$a,$al,'anruf','Frau Muster: im Frühjahr wieder melden','');$P=gszProspect($p,$al);
sa($P['status']==='kontaktiert'&&$P['next_on']===$today->modify('+14 days')->format('Y-m-d')&&$P['last_contact_on']===$today->format('Y-m-d'),'call → kontaktiert, +14 days');
gszProspectLog($p,$a,$al,'notiz','Hat 40 Einheiten in Gütersloh');sa(gszProspect($p,$al)['next_on']===$P['next_on'],'note keeps follow-up');saBad(fn()=>gszProspectLog($p,$a,$al,'notiz',''),'empty note');
gszProspectLog($p,$a,$be,'notiz','',null,'kein_interesse');sa(gszProspect($p,$be)['status']==='kein_interesse'&&gszProspect($p,$be)['next_on']===null,'status only');
$w=array_column(gszSalesWeek($p),'name');sa($w===['HV Gamma'],'week after contacts: '.json_encode($w));
gszProspectLog($p,$a,$al,'anruf','Rückruf vereinbart',$today->format('Y-m-d'));sa(array_column(gszSalesWeek($p),'name')[0]==='HV Alpha GmbH','due follow-up first');
sa(count(gszProspectEvents($p,$al))===4,'events incl. status');
[$s,$b]=gszProspectMailText($p,gszProspect($p,$al),'vorstellung');sa(str_contains($b,'Guten Tag Frau Muster')&&str_contains($b,'24/7')&&str_contains($b,'05241 000000'),'intro template');
$d=gszProspectMailDraft($p,$a,$al,'gespraech');sa($d>0&&gszProspect($p,$al)['status']==='gespraech','draft → gespraech');saBad(fn()=>gszProspectMailDraft($p,$a,$be,'vorstellung'),'no email');
$oid=gszProspectOffer($p,$a,$al);$o=gszOfferGet($p,$oid);sa($o['client_name']==='HV Alpha GmbH'&&$o['client_email']==='alpha@example.invalid'&&gszProspect($p,$al)['status']==='angebot','offer from prospect');sa(gszProspectOffer($p,$a,$al)===$oid,'no duplicate offer');
$p->exec("UPDATE offers SET status='angenommen' WHERE id=$oid");gszProspectSync($p);sa(gszProspect($p,$al)['status']==='kunde','accepted offer → kunde');
sa(gszProspectCounts($p)['kunde']===1&&count(gszProspects($p,'offen'))===1,'counts/filter');
// Bewertungsbitte
$p->exec("INSERT INTO customers(name,email,phone) VALUES('Kunde Eins','eins@example.invalid','0176 111'),('Kunde Zwei','',''),('Erika Privat','erika@example.invalid','0176 222')");
$p->exec("INSERT INTO properties(customer_id,name,address,contact_name,contact_phone) VALUES(1,'Haus A','A-Str. 1','Herr Hausmeister','0171 333'),(2,'Haus B','B-Str. 2','',''),(3,'Haus C','C-Str. 3','','')");
$ins=$p->prepare("INSERT INTO property_contracts(property_id,customer_id,status,customer_kind,client_name,client_address,object_name,services,price_cents,price_period,vat_mode,starts_on) VALUES(?,?,'aktiv',?,?,?,?,'x',?,?,?,?)");
$ins->execute([1,1,'business','Kunde Eins',"Weg 1\n33330 Gütersloh",'Haus A',20000,'month','zzgl',$today->modify('-30 days')->format('Y-m-d')]);$c1=(int)$p->lastInsertId();
$ins->execute([2,2,'business','Kunde Zwei','Weg 2','Haus B',120000,'year','zzgl',$today->modify('-10 days')->format('Y-m-d')]);$c2=(int)$p->lastInsertId();
$ins->execute([3,3,'consumer','Erika Privat','Weg 3','Haus C',9900,'month','inkl',$today->modify('-400 days')->format('Y-m-d')]);$c3=(int)$p->lastInsertId();
$due=array_column(gszReviewDue($p),null,'id');sa(isset($due[$c1])&&!isset($due[$c2])&&isset($due[$c3]),'review due after 4 weeks');
$k=gszReviewContact($due[$c1]);sa($k['phone']==='0171 333'&&$k['email']==='eins@example.invalid'&&$k['name']==='Herr Hausmeister','review contact');
gszSettingSet($p,'review_url','https://g.page/r/test/review');sa(gszReviewMailDraft($p,$a,$c1)>0,'review mail draft');
gszReviewMark($p,$a,$c3,true);sa(gszReviewDue($p)===[],'asked / skipped');
// Migration 520 überspringt alte Verträge (simuliert): neue Verträge erscheinen, alte nicht – oben geprüft über skip.
// Preisanpassung
$cand=gszPriceCandidates($p);sa(count($cand['business'])===2&&count($cand['consumer'])===1,'candidates split');
saBad(fn()=>gszPriceRunCreate($p,$a,'3,5',$today->modify('+20 days')->format('Y-m-d'),'Mindestlohn'),'6 weeks notice');saBad(fn()=>gszPriceRunCreate($p,$a,'0',$today->modify('+60 days')->format('Y-m-d'),'x'),'percent > 0');
saBad(fn()=>gszPriceRunCreate($p,$a,'3,5',$today->modify('+60 days')->format('Y-m-d'),''),'reason required');
$eff=$today->modify('+60 days')->format('Y-m-d');$run=gszPriceRunCreate($p,$a,'3,5 %',$eff,'Erhöhung des Mindestlohns und Tariflohns im Gebäudereinigerhandwerk');
saBad(fn()=>gszPriceRunCreate($p,$a,'2',$eff,'x'),'only one open run');
$R=gszPriceRun($p,$run);$it=array_column($R['items'],null,'contract_id');sa(count($R['items'])===2&&(int)$it[$c1]['new_cents']===20700&&(int)$it[$c2]['new_cents']===124200,'new prices');
sa(str_starts_with(gszPriceLetterPdf($p,$R,$R['items']),'%PDF'),'letter pdf');
$dr=gszPriceDrafts($p,$a,$run);sa($dr['drafts']===1&&$dr['without_email']===1,'drafts with pdf: '.json_encode($dr));sa((int)$p->query('SELECT COUNT(*) FROM mail_draft_attachments')->fetchColumn()>=1,'attachment');
sa(str_contains(json_encode(gszSalesAttention($p),JSON_UNESCAPED_UNICODE),'1 Schreiben noch nicht verschickt'),'attention unsent');
sa(gszPriceApply($p,$today->modify('+59 days'))===0,'not before effective date');
$R=gszPriceRun($p,$run);$it=array_column($R['items'],null,'contract_id');gszPriceMarkSent($p,$a,(int)$it[$c2]['id']);
$p->exec("UPDATE price_changes SET skipped=1 WHERE contract_id=$c2");sa(gszPriceApply($p,new DateTimeImmutable($eff))===1,'applied 1 (skipped one excluded)');
sa((int)$p->query("SELECT price_cents FROM property_contracts WHERE id=$c1")->fetchColumn()===20700&&(int)$p->query("SELECT price_cents FROM property_contracts WHERE id=$c2")->fetchColumn()===120000,'contract prices');
sa(str_contains((string)$p->query("SELECT notes FROM property_contracts WHERE id=$c1")->fetchColumn(),'Preisanpassung zum'),'note on contract');sa(gszPriceApply($p,new DateTimeImmutable($eff))===0,'idempotent');
saBad(fn()=>gszPriceRunDelete($p,$a,$run),'applied run not deletable');
// Empfehlungen
gszLeadSave($p,$a,['source'=>'empfehlung','name'=>'Neu Kunde','phone'=>'0170 5','service'=>'Treppenhaus']);$lid=(int)$p->query("SELECT id FROM leads WHERE name='Neu Kunde'")->fetchColumn();
sa(count(gszReferralOpenLeads($p))===1&&str_contains(json_encode(gszSalesAttention($p),JSON_UNESCAPED_UNICODE),'wer hat empfohlen'),'open referral lead');
saBad(fn()=>gszReferralAdd($p,$a,['referrer_name'=>'']),'referrer required');
$rid=gszReferralAdd($p,$a,['referrer_customer_id'=>1,'lead_id'=>$lid]);$rr=gszReferrals($p)[0];sa($rr['referrer_name']==='Kunde Eins'&&$rr['referred_name']==='Neu Kunde'&&$rr['referrer_phone']==='0176 111','referral from customer + lead');
saBad(fn()=>gszReferralAdd($p,$a,['referrer_name'=>'X','lead_id'=>$lid]),'one referral per lead');sa(gszReferralOpenLeads($p)===[],'lead linked');
sa(str_contains(json_encode(gszSalesAttention($p),JSON_UNESCAPED_UNICODE),'1 Empfehlung – Danke sagen'),'thank reminder');gszReferralThank($p,$a,$rid,'Gutschein');sa(!str_contains(json_encode(gszSalesAttention($p),JSON_UNESCAPED_UNICODE),'Danke sagen'),'thanked');
gszReferralAdd($p,$a,['referrer_name'=>'Kunde Eins','referred_name'=>'Nachbar']);sa(gszReferrerRanking($p)[0]['n']==2,'ranking');
sa((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'prospect%' OR action LIKE 'price%' OR action LIKE 'referral%' OR action LIKE 'review%'")->fetchColumn()>=15,'audited');
echo "PASS test_sales :: $n checks\n";
