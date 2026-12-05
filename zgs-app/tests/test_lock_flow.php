<?php
declare(strict_types=1);
// Schema 490: Türöffnung – Tarife (Uhrzeit, Wochenende, NRW-Feiertage), Anfahrt, Ablauf Anruf → Unterschrift → Quittung, Nachfassen mit Einwilligung. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/lock_flow.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_lockflow_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function lf(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function lfBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}lf($ok,$s);}
$r=gszInstallFresh($p);lf($r['schema']==='540'&&$r['tables']===115&&gszLockFlowReady($p)&&gszSchemaCurrent($p),'fresh install 490');
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();$tz=gszLockTz();$at=fn(string $s)=>new DateTimeImmutable($s,$tz);
// Feiertage NRW
$h=gszNrwHolidays(2026);lf(($h['2026-04-03']??'')==='Karfreitag'&&($h['2026-04-06']??'')==='Ostermontag'&&($h['2026-05-14']??'')==='Christi Himmelfahrt'&&($h['2026-05-25']??'')==='Pfingstmontag'&&($h['2026-06-04']??'')==='Fronleichnam'&&count($h)===11,'NRW holidays 2026');
lf(gszEaster(2027)->format('Y-m-d')==='2027-03-28'&&gszEaster(2025)->format('Y-m-d')==='2025-04-20','easter');
// Tarife (Mo 30.11.2026)
lf(gszLockTier($at('2026-11-30 10:00'))==='day'&&gszLockTier($at('2026-11-30 05:59'))==='night'&&gszLockTier($at('2026-11-30 18:00'))==='evening'&&gszLockTier($at('2026-11-30 22:00'))==='night'&&gszLockTier($at('2026-11-28 10:00'))==='weekend'&&gszLockTier($at('2026-12-25 10:00'))==='weekend','tiers incl. holiday');
// Anfahrt
lf(gszLockKmFor($p,'verl')===10&&gszLockKmFor($p,'Paderborn')===45&&gszLockKmFor($p,'Nirgendwo')===null,'distance list');
lf(gszLockTravel($p,15)===0&&gszLockTravel($p,16)===500&&gszLockTravel($p,22)===1000&&gszLockTravel($p,45)===3000&&gszLockTravel($p,null)===0,'travel: 1 €/km over 15, rounded up to 5 €');
$q=gszLockQuote($p,'Paderborn','zugefallen',null,$at('2026-11-30 20:00'));lf($q['tier']==='evening'&&$q['base']===12000&&$q['travel']===3000&&$q['total']===15000&&str_contains($q['say'],'ab 120 €')&&str_contains($q['say'],'= ab 150 €'),'quote evening Paderborn');
$q=gszLockQuote($p,'Verl','zugefallen',null,$at('2026-11-30 10:00'));lf($q['total']===8000&&str_contains($q['say'],'Anfahrt inklusive'),'quote day Verl');
$q=gszLockQuote($p,'Irgendwo','zugefallen',null,$at('2026-11-30 10:00'));lf(str_contains($q['say'],'Entfernung bitte prüfen'),'unknown distance flagged');
// Ablauf
$id=gszLockAccept($p,$a,['place'=>'Verl','kind'=>'zugefallen','customer'=>'Erika','phone'=>'0170 1234567','channel'=>'google'],$at('2026-11-28 23:10'));$j=gszLockJob($p,$id);
lf($j['status']==='angenommen'&&$j['tier']==='weekend'&&(int)$j['quoted_cents']===15000&&(int)$j['travel_km']===10&&(int)$j['amount_cents']===0,'accepted with quote');
lfBad(fn()=>gszLockFinish($p,$a,$id,['amount'=>'150','payment'=>'bar']),'cannot finish before signature');
$img=imagecreatetruecolor(300,120);$w=imagecolorallocate($img,255,255,255);imagefill($img,0,0,$w);$bl=imagecolorallocate($img,0,0,0);imageline($img,10,60,290,70,$bl);ob_start();imagepng($img);$png='data:image/png;base64,'.base64_encode((string)ob_get_clean());
$base=['customer'=>'Erika Probe','address'=>'Probeweg 1, Verl','authorized_by'=>'ausweis','agreed'=>'150','price_ok'=>'1','signature'=>$png,'customer_email'=>'erika@example.invalid'];
lfBad(fn()=>gszLockConfirm($p,$a,$id,array_merge($base,['authorized_by'=>''])),'authorization required');
lfBad(fn()=>gszLockConfirm($p,$a,$id,array_merge($base,['price_ok'=>''])),'price consent required');
lfBad(fn()=>gszLockConfirm($p,$a,$id,array_merge($base,['signature'=>'data:image/png;base64,AAAA'])),'invalid signature rejected');
lfBad(fn()=>gszLockConfirm($p,$a,$id,array_merge($base,['authorized_by'=>'sonstiges'])),'sonstiges needs note');
gszLockConfirm($p,$a,$id,$base);$j=gszLockJob($p,$id);lf($j['status']==='vor_ort'&&(int)$j['agreed_cents']===15000&&gszLockSignaturePath($j['signature_name'])!==null&&$j['signed_at'],'confirmed and signed');
lfBad(fn()=>gszLockConfirm($p,$a,$id,$base),'no second confirm');
lfBad(fn()=>gszLockFinish($p,$a,$id,['amount'=>'195','payment'=>'bar']),'higher amount needs extra note');
gszLockFinish($p,$a,$id,['amount'=>'195','payment'=>'rechnung','extra_note'=>'Zylinder 45 €','followup_consent'=>'1'],$at('2026-11-28 23:50'));$j=gszLockJob($p,$id);
lf($j['status']==='erledigt'&&(int)$j['amount_cents']===19500&&$j['payment']==='rechnung'&&$j['note_id']&&strlen((string)$j['receipt_token'])===32&&$j['followup_on']==='2026-12-05'&&str_contains($j['note'],'Zylinder 45 €'),'finished: invoice note, token, followup');
lf(gszLockByToken($p,(string)$j['receipt_token'])['id']==$id&&gszLockByToken($p,str_repeat('a',32))===null&&gszLockByToken($p,'../x')===null,'token lookup');
$pdf=gszLockReceiptPdf($p,$j);lf(str_starts_with($pdf,'%PDF')&&strlen($pdf)>3000,'receipt pdf with signature');
gszSettingSet($p,'zentrale_url','https://zentrale.example.invalid');gszSettingSet($p,'review_url','https://g.example.invalid/r');$wa=gszLockWhatsApp($p,$j);
lf(str_starts_with((string)$wa,'https://wa.me/49170')&&str_contains(rawurldecode((string)$wa),'quittung.php?t='.$j['receipt_token'])&&str_contains(rawurldecode((string)$wa),'Google-Bewertung'),'whatsapp with receipt + review');
// Nachfassen
lf(gszLockFollowups($p,$at('2026-12-04'))===[]&&count(gszLockFollowups($p,$at('2026-12-05')))===1,'followup after 7 days');
lf(str_contains(rawurldecode((string)gszLockFollowupText($p,$j)),'Sicherheitszylinder'),'followup text');gszLockFollowupDone($p,$a,$id);lf(gszLockFollowups($p,$at('2026-12-06'))===[],'followup done');
// Ohne Einwilligung kein Nachfassen; offene Einsätze als Hinweis
$id2=gszLockAccept($p,$a,['place'=>'Gütersloh','kind'=>'abgeschlossen'],$at('-8 hours'));lf(count(array_filter(gszLockAttention($p),fn($x)=>str_contains($x[1],'noch nicht abgeschlossen')))===1,'open job hint after 6h');
// Einstellungen
gszLockSettingsSave($p,$a,['price_day'=>'85','km_price'=>'1,50','free_km'=>'10','distances'=>"Verl:12\nmüll\nPaderborn:46"]);lf(gszLockPrice($p,'day')===8500&&gszLockTravel($p,12)===500&&gszLockKmFor($p,'Paderborn')===46&&count(gszLockDistances($p))===2,'settings saved, invalid lines dropped');
lf((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'lock_%'")->fetchColumn()>=5,'audited');
foreach($p->query('SELECT signature_name FROM lock_jobs WHERE signature_name IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $s)if($f=gszLockSignaturePath($s))@unlink($f);
echo "Lock flow PASS ($n checks; synthetic data).\n";
