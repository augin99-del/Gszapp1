<?php
declare(strict_types=1);
// Aufräum-Paket: Einrichtungs-Checkliste (Status je Punkt, Hinweis auf Heute, ausblendbar) und Ordnung der Hinweise. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/setup_check.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_setupcheck_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function sc(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
gszInstallFresh($p);
$s=gszSetupSummary($p);$it=array_column($s['items'],null,0);sc($s['total']>=12&&isset($it['wecker'],$it['firma'],$it['hv'],$it['av'],$it['team']),'items: '.implode(',',array_keys($it)));
sc(!$it['wecker'][3]&&!$it['firma'][3]&&$it['telefon'][3]&&$it['bewertung'][3],'initial state');sc(str_contains(gszSetupAttention($p)[0][1],'Einrichtung: '),'attention');
gszSettingSet($p,'tick_last',gmdate('Y-m-d H:i:s'));gszSettingSet($p,'company_address',"Weg 1\n33330 Gütersloh");gszSettingSet($p,'company_email','info@example.invalid');gszSettingSet($p,'control_min_rate','3800');
$it=array_column(gszSetupItems($p),null,0);sc($it['wecker'][3]&&$it['firma'][3]&&$it['untergrenze'][3],'done after settings');
$p->exec("INSERT INTO properties(name,address) VALUES('Haus A','A 1')");$it=array_column(gszSetupItems($p),null,0);sc(isset($it['helferinfo'])&&!$it['helferinfo'][3]&&str_contains($it['helferinfo'][4],'1 von 1'),'per-object info');
$p->exec("UPDATE properties SET worker_info='Schlüssel bei HV'");sc(array_column(gszSetupItems($p),null,0)['helferinfo'][3],'info done');
$p->exec("INSERT INTO company_deadlines(title,due_on,note) VALUES('Kfz','2027-01-01','Datum geschätzt – bitte prüfen')");sc(!array_column(gszSetupItems($p),null,0)['fristen'][3],'estimated deadline open');
$p->exec("UPDATE company_deadlines SET row_version=1");sc(array_column(gszSetupItems($p),null,0)['fristen'][3],'saved deadline done');
gszSettingSet($p,'setup_hidden','1');sc(gszSetupAttention($p)===[],'hidden');
$g=gszAttentionGroups([['a','Abgelaufen seit 20.11.2026: HU'],['b','3 neue Mails'],['c','Frist 01.01.2027: Kfz'],['d','1 neue Anfrage'],['e','Vertrieb diese Woche: A, B'],['f','Einrichtung: 3 von 15 erledigt'],['g','Angebot nachfassen: X']]);
sc(array_column($g['now'],0)===['a','d']&&array_column($g['info'],0)===['b','e','f']&&array_column($g['week'],0)===['c','g'],'groups: '.json_encode($g));
echo "PASS test_setup_check :: $n checks\n";
