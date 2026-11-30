<?php
declare(strict_types=1);
// Einmal-Übernahme der Inhaber-Angaben (30.11.2026): nur leere/alte Standardwerte, eigene Werte bleiben, Fristen einmalig, Samstags-Bürozeit. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/owner_setup.php';require_once dirname(__DIR__).'/private/company.php';require_once dirname(__DIR__).'/private/team.php';require_once dirname(__DIR__).'/private/sales.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_ownersetup_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function os(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
gszInstallFresh($p);
// Bestand wie in der echten Zentrale: alter Name gespeichert, eigene Kalkulations-USt, alte Bürozeit
$set=$p->prepare('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?)');foreach([['company','Zentrum Gebäudeservice'],['calc_vat','inkl'],['oncall_office_from','07:00'],['lock_km_cents','120']] as $r)$set->execute($r);
$today=new DateTimeImmutable('2026-11-30');$ch=gszOwnerSetupApply($p,$today);
os(gszSetting($p,'company')==='Gebäudeservice Zentrum','old default name replaced');os(gszSetting($p,'calc_vat')==='inkl'&&!in_array('calc_vat',$ch,true),'own value kept');os(gszSetting($p,'lock_km_cents')==='120','own km price kept');
os(gszSetting($p,'oncall_office_from')==='08:00'&&gszSetting($p,'oncall_office_to')==='17:00'&&gszSetting($p,'oncall_sat_from')==='09:00'&&gszSetting($p,'oncall_sat_to')==='12:00','office hours');
os(gszSetting($p,'mw_price_cleaning')==='24900'&&gszSetting($p,'mw_price_cylinder')==='11900'&&gszSetting($p,'mw_price_handover')==='5900'&&gszSetting($p,'lock_dealer')==='BKS direkt (Hersteller)','fixed prices + BKS');
os(gszSetting($p,'contract_vat')==='zzgl'&&str_starts_with(gszSetting($p,'google_profile_url'),'https://maps.app.goo.gl/'),'vat + google profile');
$dl=gszDeadlines($p);os(count($dl)===10&&in_array('fristen',$ch,true),'10 deadlines seeded');$t=array_column($dl,null,'title');
os($t['Betriebshaftpflicht (inkl. Schlüsselverlust)']['due_on']==='2027-01-01'&&$t['Berufsgenossenschaft: digitaler Lohnnachweis']['due_on']==='2027-02-16'&&$t['Gewerbesteuer-Vorauszahlung']['due_on']==='2027-02-15','plausible dates');
os(str_contains($t['Kfz-Versicherung']['note'],'geschätzt'),'marked as estimate');
os(gszOwnerSetupApply($p,$today)===[]&&count(gszDeadlines($p))===10,'runs only once');
// Samstag: Bürozeit 9–12 braucht keine Bereitschaft, Sonntag ganztags
$p->exec("INSERT INTO oncall_shifts(worker_id,starts_at,ends_at) VALUES(NULL,'2026-12-04 17:00:00','2026-12-05 09:00:00'),(NULL,'2026-12-05 12:00:00','2026-12-07 08:00:00')");
os(gszOncallGaps($p,new DateTimeImmutable('2026-12-04 12:00',gszTeamTz()),3)===[],'weekend covered with Saturday office hours');
$p->exec("DELETE FROM oncall_shifts WHERE starts_at='2026-12-05 12:00:00'");$g=gszOncallGaps($p,new DateTimeImmutable('2026-12-04 12:00',gszTeamTz()),3);os($g&&$g[0][0]->format('Y-m-d H:i')==='2026-12-05 12:00','gap after Saturday office');
// Vorstellungs-Mail enthält Google-Profil
$pid=gszProspectSave($p,1,['name'=>'HV Test','email'=>'hv@example.invalid']);[$s,$b]=gszProspectMailText($p,gszProspect($p,$pid),'vorstellung');os(str_contains($b,'maps.app.goo.gl')&&str_contains($b,'Gebäudeservice Zentrum'),'intro mail with profile');
echo "PASS test_owner_setup :: $n checks\n";
