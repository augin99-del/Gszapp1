<?php
declare(strict_types=1);
// Akquise Schlüsseldienst: Startplan (Kontakte + Aufgaben, genau einmal), Trennung von Hausverwaltungen, Anschreiben, Brief, Hinweis. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/lock_outreach.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_outreach_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function lo(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function loBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}lo($ok,$s);}
gszInstallFresh($p);$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
$tz=new DateTimeZone('Europe/Berlin');$D=fn(string $x)=>new DateTimeImmutable($x,$tz);$cnt=fn(string $t)=>(int)$p->query("SELECT COUNT(*) FROM $t")->fetchColumn();
lo(gszOutreachDefaultStart($D('2026-12-29'))==='2027-01-04','next monday');lo(gszOutreachDefaultStart($D('2027-01-04'))==='2027-01-04','monday itself');
lo(gszOutreachDay($D('2026-12-24'),1)==='2026-12-28'&&gszOutreachDay($D('2027-01-01'),0)==='2027-01-04','skips holidays and weekend');
loBad(fn()=>gszOutreachStart($p,$a,'2026-12-01',$D('2026-12-29')),'past start');loBad(fn()=>gszOutreachStart($p,$a,'',$D('2026-12-29')),'empty start');lo($cnt('tasks')===0&&$cnt('prospects')===0,'nothing on error');
gszProspectSave($p,$a,['name'=>'HV Alpha','place'=>'Gütersloh','units'=>5]);
$r=gszOutreachStart($p,$a,'2027-01-04',$D('2026-12-29'));lo($r===['contacts'=>6,'tasks'=>7],'start: '.json_encode($r));
$t=$p->query('SELECT title,due_date,done,plan_locked,notes FROM tasks ORDER BY due_date')->fetchAll();
lo(array_column($t,'due_date')===['2027-01-04','2027-01-05','2027-01-06','2027-01-07','2027-01-11','2027-01-12','2027-01-14'],'dates: '.json_encode(array_column($t,'due_date')));lo(str_contains($t[0]['title'],'Amtsgerichte')&&(int)$t[0]['plan_locked']===1&&(int)$t[0]['done']===0,'first task fixed and open');
lo((int)$p->query("SELECT COUNT(*) FROM operations_events WHERE entity_type='task'")->fetchColumn()===7,'task history');
loBad(fn()=>gszOutreachStart($p,$a,'2027-01-11',$D('2026-12-29')),'only once');lo($cnt('tasks')===7&&$cnt('prospects')===7,'no duplicates');
// Trennung vom Bereich Hausverwaltungen
lo(array_column(gszProspects($p),'name')===['HV Alpha']&&gszProspectCounts($p)['neu']===1&&array_column(gszSalesWeek($p),'name')===['HV Alpha'],'hv list unaffected');lo(count(gszOutreachList($p))===6,'own list');
// Gerichtsvollzieher, Anschreiben, Brief
loBad(fn()=>gszOutreachAdd($p,$a,['group'=>'X','name'=>'Y']),'group checked');
$g=gszOutreachAdd($p,$a,['group'=>'Gerichtsvollzieher','name'=>'OGV Test','contact_name'=>'Frau Test','email'=>'gv@example.invalid','address'=>'Teststr. 1, 33330 Gütersloh','place'=>'Gütersloh']);
$G=gszProspect($p,$g);lo(gszOutreachIs($G)&&gszOutreachGroup($G)==='Gerichtsvollzieher','group stored');
[$s,$b]=gszProspectMailText($p,$G,'tueroeffnung');lo(str_contains($b,'Guten Tag Frau Test')&&str_contains($b,'Türöffnung: 80,00 €')&&str_contains($b,'pauschal 40,00 €')&&str_contains($b,'bis 15 km'),'letter text');
gszLockSettingsSave($p,$a,['callout'=>'45','price_day'=>'85']);$b=gszProspectMailText($p,$G,'tueroeffnung')[1];lo(str_contains($b,'pauschal 45,00 €')&&str_contains($b,'85,00 €'),'prices from settings');
$pdf=gszOutreachLetterPdf($p,[$G,$G]);lo(str_starts_with($pdf,'%PDF')&&preg_match_all('~/Type\s*/Page\b~',$pdf)===2,'one page per letter');if($o=getenv('GSZ_LETTER_OUT'))file_put_contents($o,$pdf);
lo(gszProspectMailDraft($p,$a,$g,'tueroeffnung')>0&&gszProspect($p,$g)['status']==='kontaktiert','mail draft');
$due=$D('+15 days');lo(str_contains(json_encode(gszSalesAttention($p,$due),JSON_UNESCAPED_UNICODE),'Schlüsseldienst nachfassen'),'follow-up on Heute');
echo "PASS test_lock_outreach :: $n checks\n";
