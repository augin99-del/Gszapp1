<?php
declare(strict_types=1);
// Geo-Grid → Aufgaben: Bereiche nach Himmelsrichtung, schwache Bereiche, Kunden für Bewertungs-Bitten (nur über eingetragene
// Stadtteil-Namen), Stadtteil-Seite vorhanden/fehlt, Abstand zum Ersten, „Erledigt“ für 4 Wochen, Hinweis auf „Heute“. Synthetisch.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/seo_actions.php';require_once dirname(__DIR__).'/tests/dev/seo_fake.php';require_once dirname(__DIR__).'/private/lock_jobs.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_seoact_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function sa(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
gszInstallFresh($p);$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
$gid=seoSetupDefaults($p,$a,'Gütersloh','51.90693, 8.37854');$G=seoGrid($p,$gid);
// Bereiche
sa(seoSector($G,51906930,8378540)[0]==='m','center is Mitte');sa(seoSector($G,51906930+27000,8378540)[0]==='n','3 km north');sa(seoSector($G,51906930-27000,8378540+40000)[0]==='so','south-east');sa(seoSector($G,51906930,8378540-44000)[0]==='w','west');
sa(seoActions($p,$gid)['reason']==='me','no own business yet → no actions');
// Messung: im Norden Platz 1, im Süden nicht gefunden
$fk=new FakeSeo();$now=strtotime('2026-11-30 10:00:00 UTC');seoMeasure($p,$fk,$gid,$a,null,$now);seoConfirmBusiness($p,$a,'ChIJ_OWN','999','Gebäudeservice Zentrum');
sa(seoActions($p,$gid)['reason']==='run','no finished run yet');
$fk->finishAll(fn($t)=>$t['lat']>=51.90693?1:0);seoCollect($p,$fk,60,$now+120);seoCollect($p,$fk,60,$now+180);seoCollect($p,$fk,60,$now+240);seoCollect($p,$fk,60,$now+300);
$p->exec("UPDATE seo_point_results SET rating_votes=80,rating_value=4.7 WHERE name='Mitbewerber A'");
$r=seoActions($p,$gid,'2026-11-30');sa($r['ready']&&$r['zones']['n']['share']===100&&$r['zones']['s']['share']===0,'north strong, south weak: '.json_encode(array_map(fn($z)=>$z['share'],$r['zones'])));
$weakKeys=array_column($r['actions'],'zone');sa(count($r['actions'])===3&&in_array('s',$weakKeys,true)&&!in_array('n',$weakKeys,true)&&!in_array('m',$weakKeys,true),'three weakest zones, north/mitte not among them: '.implode(',',$weakKeys));
$s=$r['actions'][0];sa(!$s['named']&&$s['steps'][0]['type']==='rev'&&str_contains($s['steps'][0]['title'],'Stadtteil für den Bereich'),'unnamed zone asks for district');
$gap=array_values(array_filter($s['steps'],fn($x)=>$x['type']==='gap'));sa($gap&&str_contains($gap[0]['title'],'Mitbewerber A mit 80 Bewertungen')&&str_contains($gap[0]['title'],'du hast 31, also 49 weniger'),'gap to leader from measured ratings');
sa(!array_filter($s['steps'],fn($x)=>$x['type']==='web'),'no website step without district name');
// Stadtteile eintragen + Kunden
seoZoneNamesSave($p,$a,['s'=>' Spexard,  Blankenhagen ','so'=>'Neuviertel','n'=>'Isselhorst','x'=>'ungültig']);$zn=seoZoneNames($p);ksort($zn);sa($zn===['n'=>'Isselhorst','s'=>'Spexard, Blankenhagen','so'=>'Neuviertel'],'zone names cleaned: '.json_encode($zn,JSON_UNESCAPED_UNICODE));
$today=(new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin')));$d=fn($x)=>$today->modify($x)->format('Y-m-d');
$ins=$p->prepare("INSERT INTO lock_jobs(job_date,place,kind,customer,phone,review_requested_at) VALUES(?,?,?,?,?,?)");
$ins->execute([$d('-3 days'),'Gütersloh-Spexard','zugefallen','Frau Beispiel','0171 2345678',null]);$want=(int)$p->lastInsertId();
$ins->execute([$d('-5 days'),'Spexard','zugefallen','Schon gefragt','0171 1111111','2026-11-01 10:00:00']);
$ins->execute([$d('-5 days'),'Spexard','zugefallen','Ohne Handy','',null]);
$ins->execute([$d('-300 days'),'Spexard','zugefallen','Zu alt','0171 2222222',null]);
$ins->execute([$d('-2 days'),'Isselhorst','abgebrochen','Abgebrochen','0171 3333333',null]);
$ins->execute([$d('-2 days'),'Avenwedde','zugefallen','Anderer Bereich','0171 4444444',null]);
$p->exec("INSERT INTO properties(name,address,contact_name,contact_phone) VALUES('Haus Blankenhagen','Musterweg 1, 33332 Gütersloh-Blankenhagen','Herr Test','0151 9999999')");$prop=(int)$p->lastInsertId();
$p->prepare("INSERT INTO property_contracts(property_id,status,client_name,object_name,starts_on) VALUES(?,'aktiv','HV Beispiel','Haus Blankenhagen',?)")->execute([$prop,$d('-60 days')]);$con=(int)$p->lastInsertId();
$c=seoReviewCandidates($p,['Spexard','Blankenhagen']);sa(count($c)===2&&$c[0]['type']==='lock'&&$c[0]['id']===$want&&$c[1]['type']==='contract'&&$c[1]['id']===$con&&$c[1]['name']==='Herr Test','candidates: recent unasked with phone + active contract by address: '.json_encode($c,JSON_UNESCAPED_UNICODE));
sa(seoReviewCandidates($p,['Spe%'])===[],'LIKE wildcards escaped');sa(seoReviewCandidates($p,[])===[],'no names → no candidates');
$r=seoActions($p,$gid,'2026-11-30');$s=null;foreach($r['actions'] as $x)if($x['zone']==='s')$s=$x;sa($s&&$s['label']==='Spexard, Blankenhagen (Süden)'&&count($s['steps'][0]['candidates'])===2,'named zone shows candidates');
$web=array_values(array_filter($s['steps'],fn($x)=>$x['type']==='web'));sa($web&&str_contains($web[0]['title'],'Stadtteil-Seite Spexard, Blankenhagen ergänzen'),'existing district pages → improve');
foreach($r['actions'] as $x)if($x['zone']==='so'){$w=array_values(array_filter($x['steps'],fn($y)=>$y['type']==='web'));sa($w&&str_contains($w[0]['title'],'für Neuviertel auf der Website anlegen'),'missing district page → create');}
gszLockReviewed($p,$want);sa(count(seoReviewCandidates($p,['Spexard','Blankenhagen']))===1,'asked customer disappears');
// Erledigt: 4 Wochen ausgeblendet
seoDoneMark($p,$a,'s:post','2026-11-30');$r=seoActions($p,$gid,'2026-12-10');foreach($r['actions'] as $x)if($x['zone']==='s')sa(!array_filter($x['steps'],fn($y)=>$y['key']==='s:post'),'done step hidden');
$r=seoActions($p,$gid,'2027-01-05');foreach($r['actions'] as $x)if($x['zone']==='s')sa((bool)array_filter($x['steps'],fn($y)=>$y['key']==='s:post'),'done step back after 4 weeks while still weak');
$bad=false;try{seoDoneMark($p,$a,'s:drop table');}catch(InvalidArgumentException $e){$bad=true;}sa($bad,'unknown action key rejected');
// Heute
$att=seoActionsAttention($p);sa(count($att)===1&&$att[0][0]==='seo.php#aufgaben'&&str_starts_with($att[0][1],'Google Maps diese Woche:'),'Heute line');
require_once dirname(__DIR__).'/private/setup_check.php';sa(gszAttentionGroups($att)['week']===$att,'grouped under „Diese Woche“');
// alles stark → keine Aufgaben
$p->exec('UPDATE seo_points SET rank_position=1');$r=seoActions($p,$gid,'2026-11-30');sa($r['ready']&&$r['actions']===[]&&seoActionsAttention($p)===[],'all strong → nothing to do');
echo "PASS test_seo_actions :: $n checks (synthetic measurement, no DataForSEO calls)\n";
