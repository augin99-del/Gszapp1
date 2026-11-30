<?php
declare(strict_types=1);
// 390 Geo-Grid: Raster-Berechnung, Zuordnung über Kennung, Statusverläufe, Drosselung, Kostenbremse, Doppel-Schutz, abgelehnte Anmeldung,
// DataForSEO-Format über nachgestellten Transport. Nur synthetische Antworten – kein Aufruf an DataForSEO.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/seo_grid.php';require_once dirname(__DIR__).'/private/automation.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_seogrid_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function sg(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function sgBad(callable $f,string $cls,string $s):void{$ok=false;try{$f();}catch(Throwable $e){$ok=$e instanceof $cls;}sg($ok,$s);}
/** Nachgestellter Anbieter: merkt sich Aufträge, liefert synthetische Ergebnisse. */
final class FakeSeo implements GszSeoQueueProvider {
 public array $posted=[];public array $readyIds=[];public array $results=[];public int $posts=0;public ?Throwable $fail=null;private int $seq=0;
 public function collect(array $k):array{return [];}
 public function post(array $tasks):array{if($this->fail)throw $this->fail;$this->posts++;$o=[];foreach($tasks as $t){$id='11111111-0000-0000-0000-'.str_pad((string)++$this->seq,12,'0',STR_PAD_LEFT);$this->posted[$id]=$t;$o[$t['tag']]=$id;}return $o;}
 public function ready():array{return $this->readyIds;}
 public function get(array $ids):array{$o=[];foreach($ids as $id)if(isset($this->results[$id]))$o[$id]=$this->results[$id];return $o;}
 public function test():array{return ['balance'=>1.0];}
 /** Alle offenen Aufträge fertig melden; $own = Position des eigenen Betriebs (0 = nicht gefunden). */
 public function finishAll(callable $ownRank):void{foreach($this->posted as $id=>$t){$r=$ownRank($t);$items=[];for($i=1;$i<=20;$i++){$items[]=$i===$r?['type'=>'maps_search','rank_group'=>$i,'title'=>'Gebäudeservice Zentrum','place_id'=>'ChIJ_OWN','cid'=>'999','rating'=>['value'=>4.9,'votes_count'=>31]]
   :['type'=>'maps_search','rank_group'=>$i,'title'=>'Mitbewerber '.chr(64+($i>3?4:$i)).($i>3?$i:''),'place_id'=>'ChIJ_C'.$i,'cid'=>(string)(100+$i),'rating'=>null];}$this->results[$id]=['status'=>20000,'message'=>'Ok.','items'=>$items];$this->readyIds[]=$id;}}
}
$r=gszInstallFresh($p);sg($r['schema']==='390'&&$r['tables']===67&&seoGridReady($p)&&gszSchemaCurrent($p),'fresh install 390, 67 tables: '.$r['tables']);
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
// Raster
[$la,$lo]=seoParseLatLon('51.90693, 8.37854');sg($la===51906930&&$lo===8378540,'parse coordinates');
sgBad(fn()=>seoParseLatLon('Gütersloh'),InvalidArgumentException::class,'address text rejected');
$g=seoGridPoints($la,$lo,7,1000);sg(count($g)===49&&$g[24]['latitude_e6']===$la&&$g[24]['longitude_e6']===$lo&&$g[0]['point_key']==='r1c1','7x7 centered');
$dLat=($g[0]['latitude_e6']-$g[7]['latitude_e6'])/1e6*111320;$dLon=($g[1]['longitude_e6']-$g[0]['longitude_e6'])/1e6*111320*cos(deg2rad(51.90693));sg(abs($dLat-1000)<1&&abs($dLon-1000)<1,'1000 m both directions (lon corrected): '.round($dLat).'/'.round($dLon));
sg($g[0]['latitude_e6']>$la&&$g[0]['longitude_e6']<$lo,'r1c1 is north-west');sg(count(seoGridPoints($la,$lo,11,500))===121,'121 max');
sgBad(fn()=>seoGridPoints($la,$lo,13,500),InvalidArgumentException::class,'>121 rejected');sgBad(fn()=>seoGridPoints($la,$lo,6,500),InvalidArgumentException::class,'even rejected');sgBad(fn()=>seoGridPoints($la,$lo,7,50),InvalidArgumentException::class,'spacing min');
// Einrichtung + Kosten
$gid=seoSetupDefaults($p,$a,'Gütersloh','51.90693, 8.37854');$G=seoGrid($p,$gid);sg((int)$G['points_per_side']===7&&(int)$G['spacing_m']===1000&&$G['rhythm']==='weekly'&&(int)$G['zoom']===14,'default grid');
$c=seoCostPreview($p,$G);sg($c['queries']===196&&abs($c['usd']-0.1176)<1e-9&&$c['fits']&&seoUsd($c['usd'])==='0,12 $','196 queries ≈ 0,12 USD');
// Messung anlegen
$fk=new FakeSeo();$now=strtotime('2026-11-30 10:00:00 UTC');$m=seoMeasure($p,$fk,$gid,$a,null,$now);sg($m['queries']===196&&$fk->posts===1&&count($fk->posted)===196,'measure posted 196');
$t0=reset($fk->posted);sg($t0['zoom']===14&&$t0['depth']===20&&$t0['keyword']==='Schlüsseldienst'&&str_starts_with($t0['tag'],'gsz'),'task fields');
sg((int)$p->query("SELECT COUNT(*) FROM seo_runs WHERE run_status='wartet' AND provider='dataforseo'")->fetchColumn()===4&&seoUsage($p,'2026-11')['queries']===196,'4 runs waiting, usage counted');
sg(isset(seoMeasure($p,$fk,$gid,$a,null,$now+60)['skipped'])&&$fk->posts===1,'second measure while waiting skipped (double protection)');
// Abholen: nichts fertig
$res=seoCollect($p,$fk,60,$now+120);sg($res['collected']===0&&$res['closed']===0,'nothing ready');
// eigener Betrieb noch unbekannt: Positionen 0, dann „Das bin ich“
$fk->finishAll(fn($t)=>abs($t['lat']-51.90693)<0.001&&abs($t['lon']-8.37854)<0.001?1:(abs($t['lat']-51.90693)<0.01?5:0));
$tot=0;for($i=0;$i<5;$i++)$tot+=seoCollect($p,$fk,60,$now+300)['collected'];sg($tot===196,'all collected in batches of 60');
sg((int)$p->query("SELECT COUNT(*) FROM seo_runs WHERE run_status='vollstaendig'")->fetchColumn()===4,'runs complete');
sg((int)$p->query("SELECT COUNT(*) FROM seo_points WHERE rank_position>0")->fetchColumn()===0,'unknown own business → rank 0');
$cand=seoCandidates($p);sg(count($cand)>=5&&in_array('ChIJ_OWN',array_column($cand,'place_id'),true),'candidates listed');
seoConfirmBusiness($p,$a,'ChIJ_OWN','999','Gebäudeservice Zentrum');
$run=(int)$p->query("SELECT r.id FROM seo_runs r JOIN seo_keywords k ON k.id=r.keyword_id WHERE k.keyword='Schlüsseldienst' AND r.provider='dataforseo'")->fetchColumn();
$pts=array_column(seoRunPoints($p,$run),null,'point_key');sg((int)$pts['r4c4']['rank_position']===1&&$pts['r4c4']['ahead']===[],'center rank 1 via id, none ahead');
sg((int)$pts['r4c1']['rank_position']===5&&count($pts['r4c1']['ahead'])===3&&$pts['r4c1']['ahead'][0]['name']==='Mitbewerber A','row 4 rank 5, three ahead');
sg((int)$pts['r1c1']['rank_position']===0&&count($pts['r1c1']['ahead'])===3,'not found → 0, top 3 shown');
// Name gleich, Kennung anders → nicht eigener Betrieb
$p->exec("UPDATE seo_point_results SET place_id='ChIJ_FAKE',cid='1' WHERE run_id=$run AND point_key='r4c4' AND rank_position=1");seoRecompute($p);
sg((int)$p->query("SELECT rank_position FROM seo_points WHERE run_id=$run AND point_key='r4c4'")->fetchColumn()===0,'same name, other id → not own (never by name)');
$p->exec("UPDATE seo_point_results SET place_id='',cid='999' WHERE run_id=$run AND point_key='r4c4' AND rank_position=1");seoRecompute($p);
sg((int)$p->query("SELECT rank_position FROM seo_points WHERE run_id=$run AND point_key='r4c4'")->fetchColumn()===1,'cid alone matches');
$tc=seoTopCompetitors($p,$run);sg($tc[0]['count']>=40&&!in_array('Gebäudeservice Zentrum',array_column($tc,'name'),true),'top competitors exclude own');
$st=seoStats(seoPoints($p,$run));sg($st['points']===49&&$st['top3']===1,'stats: top3 share');
// Rhythmus + Doppel-Schutz über Planungsschlüssel
sg(seoDueGrids($p,$now+86400)===[],'not due next day');$due=seoDueGrids($p,$now+6*86400+60);sg(count($due)===1,'due after 6 days');
$k1=seoScheduleKey($due[0],$now+6*86400+60);$r1=seoMeasure($p,$fk,$gid,null,$k1,$now+6*86400+60);sg(isset($r1['batch']),'scheduled measure');
$p->exec("UPDATE seo_runs SET run_status='vollstaendig' WHERE batch_key='".$r1['batch']."'");$r2=seoMeasure($p,$fk,$gid,null,$k1,$now+6*86400+120);sg(isset($r2['skipped'])&&str_contains($r2['skipped'],'schon angelegt'),'same schedule key twice → skipped');
// 24 h: unvollständig → teilweise
$p->exec("DELETE FROM seo_runs WHERE batch_key='".$r1['batch']."'");$r3=seoMeasure($p,$fk,$gid,$a,null,$now+8*86400);$b3=$r3['batch'];
$ids=$p->query("SELECT t.provider_task_id FROM seo_tasks t JOIN seo_runs r ON r.id=t.run_id WHERE r.batch_key='$b3' LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
$fk->readyIds=$ids;foreach($ids as $id)$fk->results[$id]=['status'=>20000,'message'=>'Ok.','items'=>[['type'=>'maps_search','rank_group'=>1,'title'=>'X','place_id'=>'ChIJ_OWN','cid'=>'999']]];
seoCollect($p,$fk,60,$now+8*86400+600);sg((int)$p->query("SELECT COUNT(*) FROM seo_runs WHERE batch_key='$b3' AND run_status='wartet'")->fetchColumn()===4,'still waiting within 24h');
$fk->readyIds=[];seoCollect($p,$fk,0,$now+9*86400+60);$sts=$p->query("SELECT run_status FROM seo_runs WHERE batch_key='$b3'")->fetchAll(PDO::FETCH_COLUMN);sg(in_array('teilweise',$sts,true)&&!in_array('wartet',$sts,true),'after 24h: teilweise/fehlgeschlagen: '.implode(',',$sts));
// Anbieter-Fehlercode je Aufgabe
// Kostenbremse
seoSetCap($p,$a,300);sg(!seoCostPreview($p,$G)['fits'],'preview: does not fit');sgBad(fn()=>seoMeasure($p,$fk,$gid,$a,null,$now+10*86400),GszSeoCapReached::class,'cap reached → nothing created');
sg((int)$p->query("SELECT COUNT(*) FROM seo_runs WHERE created_at>='".gmdate('Y-m-d H:i:s',$now+10*86400-5)."'")->fetchColumn()===0,'no runs after cap');
sg(seoMeasure($p,$fk,$gid,$a,null,strtotime('2027-01-05 10:00:00 UTC'))['queries']===196,'new month: allowed again');seoSetCap($p,$a,2000);
// Abgelehnte Anmeldung: Schutzschaltung
seoAuthReset();$p->exec("UPDATE seo_runs SET run_status='vollstaendig'");$fk2=new FakeSeo();$fk2->fail=new GszSeoProviderError('DataForSEO hat die Anmeldung abgelehnt.',40100,true);
sgBad(fn()=>seoMeasure($p,$fk2,$gid,$a,null,strtotime('2027-01-06 10:00:00 UTC')),GszSeoProviderError::class,'auth error thrown');sg(seoAuthBlocked(),'auth blocked state');
sg((int)$p->query("SELECT COUNT(*) FROM seo_runs WHERE run_status='fehlgeschlagen'")->fetchColumn()>=4,'runs failed');sgBad(fn()=>GszDataForSeoMaps::fromVault(),GszSeoAuthBlocked::class,'no further calls while blocked');
sg(seoAutoTick($p,$fk)['status']==='auth_blocked','auto tick stops');seoAuthReset();
// Drosselung (automation_state): zweiter Aufruf innerhalb 10 Minuten → null
$cfgP=seoCredPaths();@mkdir($cfgP['dir'],0700,true);$hadVault=is_file($cfgP['vault']);if(!$hadVault){seoCredSave('test-login@example.invalid','synthetic-not-a-real-password');}
$first=gszAutomationOnOpen($p,['automation_on_open'=>true],'seo');$second=gszAutomationOnOpen($p,['automation_on_open'=>true],'seo');
sg($first!==null&&$second===null,'throttled to once per 10 minutes');
if(!$hadVault)seoCredDelete();sg(!seoCredExists(),'test credential removed');
// DataForSEO-Format über nachgestellten Transport (synthetische Antworten)
$calls=[];$tr=function(array $req)use(&$calls){$out=[];foreach($req as $k=>[$m,$u,$b]){$calls[]=[$m,$u,$b];
  if(str_ends_with($u,'/task_post')){$tasks=[];foreach(json_decode($b,true) as $i=>$t)$tasks[]=['id'=>'22222222-0000-0000-0000-00000000000'.$i,'status_code'=>20100,'data'=>['tag'=>$t['tag']]];$out[$k]=[200,json_encode(['status_code'=>20000,'tasks'=>$tasks])];}
  elseif(str_ends_with($u,'/tasks_ready'))$out[$k]=[200,json_encode(['status_code'=>20000,'tasks'=>[['result'=>[['id'=>'22222222-0000-0000-0000-000000000000']]]]])];
  elseif(str_contains($u,'/task_get/advanced/'))$out[$k]=[200,json_encode(['status_code'=>20000,'tasks'=>[['id'=>basename($u),'status_code'=>20000,'status_message'=>'Ok.','result'=>[['items'=>[['type'=>'maps_search','rank_group'=>1,'title'=>'A','place_id'=>'P1','cid'=>'1','rating'=>['value'=>4.5,'votes_count'=>10]],['type'=>'maps_paid_item','rank_group'=>1,'title'=>'Anzeige']]]]]]])];
  elseif(str_ends_with($u,'/user_data'))$out[$k]=[200,json_encode(['status_code'=>20000,'tasks'=>[['result'=>[['money'=>['balance'=>0.99]]]]]])];}return $out;};
$d=new GszDataForSeoMaps($tr);$ids=$d->post([['tag'=>'gsz1','keyword'=>'Türöffnung','lat'=>51.906930,'lon'=>8.378540,'zoom'=>14,'depth'=>20],['tag'=>'gsz2','keyword'=>'Türöffnung','lat'=>51.9,'lon'=>8.3,'zoom'=>14,'depth'=>20]]);
$body=json_decode($calls[0][2],true);sg($calls[0][0]==='POST'&&$body[0]['location_coordinate']==='51.9069300,8.3785400,14z'&&$body[0]['language_code']==='de'&&$body[0]['depth']===20&&$body[0]['keyword']==='Türöffnung','post body format');
sg(count($ids)===2&&$ids['gsz1']==='22222222-0000-0000-0000-000000000000','task ids by tag');sg($d->ready()===['22222222-0000-0000-0000-000000000000'],'ready ids');
$got=$d->get(['22222222-0000-0000-0000-000000000000','../../etc']);$items=seoParseItems($got['22222222-0000-0000-0000-000000000000']['items'],20);sg(count($got)===1&&count($items)===1&&$items[0]['place_id']==='P1'&&$items[0]['rating']===4.5,'get + parse (ads ignored, bad id ignored)');
sg($d->test()['balance']===0.99,'free test call: balance');
$many=[];for($i=0;$i<230;$i++)$many[]=['tag'=>'gsz'.(1000+$i),'keyword'=>'X','lat'=>51.9,'lon'=>8.3,'zoom'=>14,'depth'=>20];$calls=[];$d->post($many);sg(count($calls)===3&&count(json_decode($calls[0][2],true))===100,'max 100 tasks per POST');
$bad=new GszDataForSeoMaps(fn($r)=>array_map(fn()=>[401,'{"status_code":40100,"status_message":"You are not authorized"}'],$r));sgBad(fn()=>$bad->test(),GszSeoProviderError::class,'401 → provider error');
try{$bad->test();}catch(GszSeoProviderError $e){sg($e->auth&&!str_contains($e->getMessage(),'login')&&!str_contains($e->getMessage(),'synthetic'),'auth flag, no credentials in message');}
$funds=new GszDataForSeoMaps(fn($r)=>array_map(fn()=>[200,'{"status_code":40210,"status_message":"Insufficient funds"}'],$r));try{$funds->test();sg(false,'funds');}catch(GszSeoProviderError $e){sg(str_contains($e->getMessage(),'Guthaben')&&!$e->auth,'insufficient funds message');}
$down=new GszDataForSeoMaps(fn($r)=>array_map(fn()=>[0,''],$r));sgBad(fn()=>$down->ready(),GszSeoProviderError::class,'timeout handled');
// Importierte Altmessungen bleiben lesbar
$kid=seoKeyword($p,'Gebäudeservice','Gütersloh');$tok=seoPreview($p,$a,$kid,"punkt;breitengrad;laengengrad;position;wettbewerber;wettbewerber_position\np1;51.9;8.3;2;X;1\n",gmdate('Y-m-d\TH:i',$now),'Handmessung',20);$rid=seoApply($p,$a,$tok);
sg((int)$p->query("SELECT COUNT(*) FROM seo_runs WHERE id=$rid AND provider='import' AND run_status IS NULL")->fetchColumn()===1&&count(seoPoints($p,$rid))===1,'csv import still works');
sg((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'seo_%'")->fetchColumn()>=6,'audited');
echo "PASS test_seo_grid :: $n checks (synthetic provider, no DataForSEO calls)\n";
