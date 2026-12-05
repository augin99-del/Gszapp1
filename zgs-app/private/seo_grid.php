<?php
declare(strict_types=1);
/**
 * 390 Geo-Grid: automatische Messung der Google-Maps-Positionen auf einem Raster über DataForSEO
 * (Google Maps SERP API, Standard-Warteschlange: task_post → tasks_ready → task_get).
 *
 * - Zugangsdaten nur im Tresor (private/secrets/seo.vault + seo.key, gszVaultSeal). Nie in Code, Logs, Tests, Fehlern.
 * - Abgelehnte Anmeldung sperrt alle weiteren Aufrufe, bis die Daten neu eingetragen sind (wie beim Postfach).
 * - Positionen werden ausschließlich über place_id/cid des eigenen Eintrags bestimmt, nie über den Namen.
 * - Kostenbremse: Monatsobergrenze für Abfragen; Doppel-Schutz über GET_LOCK, „ein aktiver Lauf je Raster“ und
 *   eindeutigen Planungsschlüssel. Offene Läufe werden nach 24 Stunden als „teilweise“ abgeschlossen.
 * Annahmen (Zoom, Messtiefe, Feldnamen) stehen in docs/ANNAHMEN-390.md.
 */
require_once __DIR__.'/seo.php';require_once __DIR__.'/secret_vault.php';require_once __DIR__.'/managed_config.php';require_once __DIR__.'/platform.php';
const GSZ_SEO_PRICE_MICRO_USD=600;            // 0,0006 USD je Abfrage (Standard-Warteschlange, bis 100 Ergebnisse)
const GSZ_SEO_SOURCE='DataForSEO Google Maps';
const GSZ_SEO_DEFAULT_KEYWORDS=['Schlüsseldienst','Schlüsselnotdienst','Türöffnung','Hausmeisterservice'];
const GSZ_SEO_KEYWORD_LOCATION='Geo-Grid';     // seo_keywords.location ist Pflicht; der Messpunkt gibt den Ort vor
const GSZ_SEO_RHYTHM=['weekly'=>['wöchentlich',7],'biweekly'=>['alle 2 Wochen',14],'monthly'=>['monatlich',30],'off'=>['aus',0]];
const GSZ_SEO_RUN_STATUS=['angelegt'=>'angelegt','wartet'=>'wartet auf Ergebnisse','vollstaendig'=>'vollständig','teilweise'=>'teilweise','fehlgeschlagen'=>'fehlgeschlagen'];
final class GszSeoAuthBlocked extends RuntimeException {}
final class GszSeoCapReached extends RuntimeException {}
final class GszSeoProviderError extends RuntimeException {public function __construct(string $m,public readonly int $statusCode=0,public readonly bool $auth=false){parent::__construct($m);}}

function seoGridReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='540_geogrid'")->fetchColumn();}catch(Throwable $e){return false;}}

/* ---------------- Raster ---------------- */
/** Koordinaten aus Mittelpunkt, Punkten je Seite (ungerade, 3–11) und Abstand in Metern. Längengrad-Abstand mit cos(Breite) korrigiert. */
function seoGridPoints(int $latE6,int $lonE6,int $perSide,int $spacingM):array {
 if($perSide<3||$perSide>11||$perSide%2===0)throw new InvalidArgumentException('Punkte je Seite: ungerade Zahl von 3 bis 11.');if($perSide*$perSide>121)throw new InvalidArgumentException('Höchstens 121 Punkte.');
 if($spacingM<100||$spacingM>10000)throw new InvalidArgumentException('Abstand zwischen 100 und 10.000 Metern.');
 if(abs($latE6)>85000000||abs($lonE6)>180000000)throw new InvalidArgumentException('Mittelpunkt außerhalb des gültigen Bereichs.');
 $lat=$latE6/1e6;$dLat=$spacingM/111320.0;$dLon=$spacingM/(111320.0*max(0.01,cos(deg2rad($lat))));$h=intdiv($perSide,2);$out=[];
 for($r=0;$r<$perSide;$r++)for($c=0;$c<$perSide;$c++){$la=(int)round(($lat+($h-$r)*$dLat)*1e6);$lo=(int)round(($lonE6/1e6+($c-$h)*$dLon)*1e6);
  $out[]=['point_key'=>'r'.($r+1).'c'.($c+1),'row'=>$r+1,'col'=>$c+1,'latitude_e6'=>$la,'longitude_e6'=>$lo];}
 return $out;
}
/** Koordinate aus Eingabe wie „51.90693, 8.37854“ (Google Maps: lange tippen → Koordinaten kopieren). */
function seoParseLatLon(string $s):array {
 $s=trim(str_replace(['°',';'],['',','],$s));if(!preg_match('/^(-?\d{1,2}(?:[.,]\d{1,8})?)\s*,\s*(-?\d{1,3}(?:[.,]\d{1,8})?)$/',$s,$m)&&!preg_match('/^(-?\d{1,2}\.\d{1,8})\s+(-?\d{1,3}\.\d{1,8})$/',$s,$m))throw new InvalidArgumentException('Bitte Koordinaten wie „51.90693, 8.37854“ eintragen.');
 $la=(float)str_replace(',','.',$m[1]);$lo=(float)str_replace(',','.',$m[2]);if(abs($la)>85||abs($lo)>180)throw new InvalidArgumentException('Koordinaten außerhalb des gültigen Bereichs.');return [(int)round($la*1e6),(int)round($lo*1e6)];
}
function seoGrid(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT * FROM seo_grids WHERE id=?');$q->execute([$id]);$g=$q->fetch(PDO::FETCH_ASSOC);if(!$g)throw new RuntimeException('Raster nicht gefunden.');return $g;}
function seoGrids(PDO $pdo):array {return $pdo->query('SELECT * FROM seo_grids ORDER BY active DESC,id LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);}
function seoGridSave(PDO $pdo,int $admin,array $in,?int $id=null):int {
 $name=trim((string)($in['name']??''));if($name===''||mb_strlen($name)>120)throw new InvalidArgumentException('Bitte einen Namen für das Gebiet eintragen.');
 [$la,$lo]=seoParseLatLon((string)($in['center']??''));$n=(int)($in['points_per_side']??7);$sp=(int)($in['spacing_m']??1000);seoGridPoints($la,$lo,$n,$sp);
 $rh=(string)($in['rhythm']??'weekly');if(!isset(GSZ_SEO_RHYTHM[$rh]))$rh='weekly';$zoom=max(3,min(21,(int)($in['zoom']??14)));
 if($id){seoGrid($pdo,$id);$pdo->prepare('UPDATE seo_grids SET name=?,center_lat_e6=?,center_lon_e6=?,points_per_side=?,spacing_m=?,zoom=?,rhythm=? WHERE id=?')->execute([$name,$la,$lo,$n,$sp,$zoom,$rh,$id]);}
 else{$pdo->prepare('INSERT INTO seo_grids(name,center_lat_e6,center_lon_e6,points_per_side,spacing_m,zoom,rhythm) VALUES(?,?,?,?,?,?,?)')->execute([$name,$la,$lo,$n,$sp,$zoom,$rh]);$id=(int)$pdo->lastInsertId();}
 gszAudit($pdo,$admin,'seo_grid_saved',['grid'=>$id,'points'=>$n*$n,'spacing_m'=>$sp,'rhythm'=>$rh]);return $id;
}
/** Erste Einrichtung: Raster 7×7 / 1000 m und die vier Standard-Suchbegriffe (Annahmen, änderbar). */
function seoSetupDefaults(PDO $pdo,int $admin,string $name,string $center):int {
 $id=seoGridSave($pdo,$admin,['name'=>$name,'center'=>$center,'points_per_side'=>7,'spacing_m'=>1000,'rhythm'=>'weekly','zoom'=>14]);
 foreach(GSZ_SEO_DEFAULT_KEYWORDS as $k)seoKeyword($pdo,$k,GSZ_SEO_KEYWORD_LOCATION);return $id;
}
function seoActiveKeywords(PDO $pdo):array {$q=$pdo->prepare('SELECT * FROM seo_keywords WHERE active=1 AND location=? ORDER BY id');$q->execute([GSZ_SEO_KEYWORD_LOCATION]);return $q->fetchAll(PDO::FETCH_ASSOC);}

/* ---------------- Einstellungen, Verbrauch, Kosten ---------------- */
function seoSettings(PDO $pdo):array {$r=$pdo->query('SELECT * FROM seo_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);return $r?:['display_name'=>'','place_id'=>'','cid'=>'','monthly_cap'=>2000,'search_depth'=>20,'confirmed_at'=>null];}
function seoSetCap(PDO $pdo,int $admin,int $cap):void {$cap=max(0,min(100000,$cap));$pdo->prepare('UPDATE seo_settings SET monthly_cap=? WHERE id=1')->execute([$cap]);gszAudit($pdo,$admin,'seo_cap_set',['cap'=>$cap]);}
function seoMonth(?int $now=null):string {return (new DateTimeImmutable('@'.($now??time())))->setTimezone(new DateTimeZone('Europe/Berlin'))->format('Y-m');}
function seoUsage(PDO $pdo,?string $month=null):array {$q=$pdo->prepare('SELECT queries,cost_micro_usd FROM seo_usage WHERE month=?');$q->execute([$month??seoMonth()]);$r=$q->fetch(PDO::FETCH_ASSOC);return ['queries'=>(int)($r['queries']??0),'cost_micro_usd'=>(int)($r['cost_micro_usd']??0)];}
function seoUsageAdd(PDO $pdo,int $queries,?string $month=null):void {$pdo->prepare('INSERT INTO seo_usage(month,queries,cost_micro_usd) VALUES(?,?,?) ON DUPLICATE KEY UPDATE queries=queries+VALUES(queries),cost_micro_usd=cost_micro_usd+VALUES(cost_micro_usd)')->execute([$month??seoMonth(),$queries,$queries*GSZ_SEO_PRICE_MICRO_USD]);}
/** Was eine Messung kostet: Punkte × aktive Suchbegriffe; Preis in USD (Standard-Warteschlange). */
function seoCostPreview(PDO $pdo,array $grid):array {$p=(int)$grid['points_per_side']**2;$k=count(seoActiveKeywords($pdo));$q=$p*$k;$u=seoUsage($pdo);$cap=(int)seoSettings($pdo)['monthly_cap'];
 return ['points'=>$p,'keywords'=>$k,'queries'=>$q,'usd'=>$q*GSZ_SEO_PRICE_MICRO_USD/1e6,'month_used'=>$u['queries'],'cap'=>$cap,'fits'=>$q>0&&$u['queries']+$q<=$cap];}
function seoUsd(float $usd):string {return number_format($usd,2,',','.').' $';}

/* ---------------- Zugangsdaten (Tresor) und Schutzschaltung ---------------- */
function seoCredPaths():array {$d=__DIR__.'/secrets';return ['dir'=>$d,'vault'=>$d.'/seo.vault','key'=>$d.'/seo.key','state'=>$d.'/seo-auth.json'];}
function seoCredExists():bool {$p=seoCredPaths();return is_file($p['vault'])&&is_file($p['key']);}
function seoCredSave(string $login,string $password):void {
 $login=trim($login);if($login===''||strlen($login)>190||preg_match('/[\x00-\x1f\x7f]/',$login))throw new InvalidArgumentException('Bitte den API-Login von DataForSEO eintragen.');
 if($password===''||strlen($password)>512||preg_match('/[\x00-\x1f\x7f]/',$password))throw new InvalidArgumentException('Bitte das API-Passwort von DataForSEO eintragen.');
 gszVaultCrypto();$p=seoCredPaths();gszPrivateDirectory($p['dir']);if(!is_file($p['key'])){$k=random_bytes(32);try{gszPrivateWrite($p['key'],$k);}finally{sodium_memzero($k);}}
 $k=gszVaultRead($p['key'],32);try{gszPrivateWrite($p['vault'],gszVaultSeal(['seo_login'=>$login,'seo_pass'=>$password],$k));}finally{sodium_memzero($k);}
 clearstatcache();foreach([$p['dir']=>0700,$p['key']=>0600,$p['vault']=>0600] as $f=>$m)@chmod($f,$m);seoAuthReset();
}
function seoCredLoad():?array {if(!seoCredExists())return null;$p=seoCredPaths();$v=gszVaultLoad($p['vault'],$p['key']);return isset($v['seo_login'],$v['seo_pass'])?['login'=>(string)$v['seo_login'],'password'=>(string)$v['seo_pass']]:null;}
function seoCredDelete():void {$p=seoCredPaths();foreach([$p['vault'],$p['key'],$p['state']] as $f)if(is_file($f)&&!is_link($f))@unlink($f);}
function seoAuthState():array {$p=seoCredPaths();if(!is_file($p['state']))return ['status'=>'unknown'];$s=json_decode((string)@file_get_contents($p['state']),true);return is_array($s)?$s:['status'=>'unknown'];}
function seoAuthWrite(array $s):void {$p=seoCredPaths();gszPrivateDirectory($p['dir']);gszPrivateWrite($p['state'],json_encode($s+['at'=>gmdate('c')],JSON_THROW_ON_ERROR));}
function seoAuthReset():void {$p=seoCredPaths();if(is_file($p['state']))@unlink($p['state']);}
function seoAuthBlocked():bool {return (seoAuthState()['status']??'')==='failed';}
function seoAuthGuard():void {if(seoAuthBlocked())throw new GszSeoAuthBlocked('DataForSEO hat die Anmeldung abgelehnt. Bitte unter Einstellungen → Verbindungen die Zugangsdaten neu eintragen.');}

/* ---------------- Anbieter ---------------- */
/** Warteschlangen-Anbieter: Aufgaben anlegen, fertige auflisten, Ergebnisse abholen, kostenlos testen. */
interface GszSeoQueueProvider extends GszSeoProvider {
 /** @param list<array{tag:string,keyword:string,lat:float,lon:float,zoom:int,depth:int}> $tasks @return array<string,string> tag => provider_task_id */
 public function post(array $tasks):array;
 /** @return list<string> ids fertiger, noch nicht abgeholter Aufgaben */
 public function ready():array;
 /** @param list<string> $ids @return array<string,array{status:int,message:string,items:list<array>}> */
 public function get(array $ids):array;
 /** Kostenloser Aufruf (Kontostand). @return array{balance:?float} */
 public function test():array;
}
/** HTTP-Transport: nimmt Anfragen [method,url,body|null] und gibt [httpCode,body] je Anfrage zurück (gleiche Schlüssel). */
function seoCurlTransport(string $login,string $password):callable {
 return function(array $requests)use($login,$password):array{
  if(!function_exists('curl_multi_init'))throw new GszSeoProviderError('Auf dem Server fehlt PHP-cURL – ausgehende Abfragen sind nicht möglich.');
  $mh=curl_multi_init();$hs=[];foreach($requests as $k=>[$m,$u,$b]){$h=curl_init($u);curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,CURLOPT_USERPWD=>$login.':'.$password,
   CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],CURLOPT_USERAGENT=>'GSZ-Zentrale/390',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'']);
   if($m==='POST'){curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,(string)$b);}curl_multi_add_handle($mh,$h);$hs[$k]=$h;}
  do{$st=curl_multi_exec($mh,$run);if($run)curl_multi_select($mh,1.0);}while($run&&$st===CURLM_OK);
  $out=[];foreach($hs as $k=>$h){$err=curl_errno($h);$out[$k]=$err?[0,'']:[(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE),(string)curl_multi_getcontent($h)];curl_multi_remove_handle($mh,$h);curl_close($h);}curl_multi_close($mh);return $out;};
}
final class GszDataForSeoMaps implements GszSeoQueueProvider {
 private const BASE='https://api.dataforseo.com/v3';
 /** @param callable $transport siehe seoCurlTransport (Tests: nachgestellte Antworten) */
 public function __construct(private $transport){}
 public static function fromVault():self {seoAuthGuard();$c=seoCredLoad();if(!$c)throw new GszSeoProviderError('Noch keine DataForSEO-Zugangsdaten eingetragen (Einstellungen → Verbindungen).');return new self(seoCurlTransport($c['login'],$c['password']));}
 public function collect(array $keyword):array {throw new RuntimeException('Direktabruf nicht unterstützt – Messungen laufen über die Warteschlange.');}
 private function call(array $requests):array {
  $res=($this->transport)($requests);$out=[];
  foreach($requests as $k=>$r){[$code,$body]=$res[$k]??[0,''];if($code===0)throw new GszSeoProviderError('DataForSEO nicht erreichbar (Zeitüberschreitung oder Verbindung blockiert).');
   $j=json_decode($body,true);if($code===401||(is_array($j)&&(int)($j['status_code']??0)===40100))throw new GszSeoProviderError('DataForSEO hat die Anmeldung abgelehnt.',40100,true);
   if(!is_array($j))throw new GszSeoProviderError('Unerwartete Antwort von DataForSEO (HTTP '.$code.').',0);$sc=(int)($j['status_code']??0);
   if(in_array($sc,[40200,40210],true))throw new GszSeoProviderError('DataForSEO: Guthaben aufgebraucht – bitte im DataForSEO-Konto aufladen.',$sc);
   if($sc!==20000)throw new GszSeoProviderError('DataForSEO meldet einen Fehler (Code '.$sc.').',$sc);$out[$k]=$j;}
  return $out;
 }
 public function post(array $tasks):array {
  $ids=[];foreach(array_chunk($tasks,100) as $chunk){$body=[];foreach($chunk as $t)$body[]=['keyword'=>$t['keyword'],'location_coordinate'=>sprintf('%.7F,%.7F,%dz',$t['lat'],$t['lon'],$t['zoom']),'language_code'=>'de','depth'=>$t['depth'],'tag'=>$t['tag']];
   $j=$this->call(['p'=>['POST',self::BASE.'/serp/google/maps/task_post',json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]])['p'];
   foreach((array)($j['tasks']??[]) as $t){$tag=(string)($t['data']['tag']??'');if($tag!==''&&(int)($t['status_code']??0)===20100&&!empty($t['id']))$ids[$tag]=(string)$t['id'];}}
  return $ids;
 }
 public function ready():array {$j=$this->call(['r'=>['GET',self::BASE.'/serp/google/maps/tasks_ready',null]])['r'];$ids=[];foreach((array)($j['tasks']??[]) as $t)foreach((array)($t['result']??[]) as $r)if(!empty($r['id']))$ids[]=(string)$r['id'];return $ids;}
 public function get(array $ids):array {
  $req=[];foreach(array_values(array_unique($ids)) as $i=>$id){if(!preg_match('/^[A-Za-z0-9-]{8,64}$/',$id))continue;$req['g'.$i]=['GET',self::BASE.'/serp/google/maps/task_get/advanced/'.$id,null];}if(!$req)return [];
  $res=$this->call($req);$out=[];foreach($res as $j)foreach((array)($j['tasks']??[]) as $t){$id=(string)($t['id']??'');if($id==='')continue;$items=[];foreach((array)($t['result']??[]) as $r)foreach((array)($r['items']??[]) as $it)if(is_array($it))$items[]=$it;
   $out[$id]=['status'=>(int)($t['status_code']??0),'message'=>mb_substr((string)($t['status_message']??''),0,200),'items'=>$items];}
  return $out;
 }
 public function test():array {$j=$this->call(['u'=>['GET',self::BASE.'/appendix/user_data',null]])['u'];$b=$j['tasks'][0]['result'][0]['money']['balance']??null;return ['balance'=>is_numeric($b)?(float)$b:null];}
}
/** Ergebnis-Einträge auf das Nötige: Position, Name, place_id, cid, Bewertung. */
function seoParseItems(array $items,int $depth):array {
 $out=[];foreach($items as $it){if(($it['type']??'maps_search')!=='maps_search')continue;$r=(int)($it['rank_group']??$it['rank_absolute']??0);if($r<1||$r>$depth||isset($out[$r]))continue;
  $rt=is_array($it['rating']??null)?$it['rating']:[];$out[$r]=['rank'=>$r,'name'=>mb_substr(trim((string)($it['title']??'')),0,190),'place_id'=>mb_substr((string)($it['place_id']??''),0,190),'cid'=>mb_substr((string)($it['cid']??''),0,64),
   'rating'=>is_numeric($rt['value']??null)?round((float)$rt['value'],1):null,'votes'=>is_numeric($rt['votes_count']??null)?(int)$rt['votes_count']:null];}
 ksort($out);return array_values($out);
}
/** Ist dieser Eintrag der eigene Betrieb? Nur über place_id oder cid. */
function seoIsOwn(array $s,array $item):bool {return ($s['place_id']!==''&&$item['place_id']===$s['place_id'])||($s['cid']!==''&&$item['cid']===$s['cid']);}

/* ---------------- Messläufe ---------------- */
function seoLock(PDO $pdo):bool {$k='gsz_seo_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,32);$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$k]);return (bool)(int)$q->fetchColumn();}
function seoUnlock(PDO $pdo):void {$k='gsz_seo_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,32);$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$k]);}
function seoActiveRun(PDO $pdo,int $grid):?array {$q=$pdo->prepare("SELECT * FROM seo_runs WHERE grid_id=? AND run_status IN('angelegt','wartet') ORDER BY id DESC LIMIT 1");$q->execute([$grid]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
/**
 * Messung anlegen: je aktivem Suchbegriff ein Lauf, je Rasterpunkt eine Anbieter-Aufgabe. $schedule = eindeutiger Planungsschlüssel
 * (null = „Jetzt messen“). Rückgabe: ['batch'=>…, 'queries'=>…] oder ['skipped'=>Grund].
 */
function seoMeasure(PDO $pdo,GszSeoQueueProvider $provider,int $gridId,?int $admin,?string $schedule=null,?int $now=null):array {
 $now??=time();if(!seoLock($pdo))return ['skipped'=>'läuft bereits'];
 try{
  $g=seoGrid($pdo,$gridId);if(seoActiveRun($pdo,$gridId))return ['skipped'=>'Für dieses Gebiet läuft schon eine Messung.'];
  $kw=seoActiveKeywords($pdo);if(!$kw)throw new InvalidArgumentException('Keine aktiven Suchbegriffe.');$pts=seoGridPoints((int)$g['center_lat_e6'],(int)$g['center_lon_e6'],(int)$g['points_per_side'],(int)$g['spacing_m']);
  $queries=count($pts)*count($kw);$s=seoSettings($pdo);$u=seoUsage($pdo,seoMonth($now));
  if($u['queries']+$queries>(int)$s['monthly_cap'])throw new GszSeoCapReached('Monatsgrenze erreicht: '.$u['queries'].' von '.(int)$s['monthly_cap'].' Abfragen verbraucht, diese Messung bräuchte '.$queries.'. Nichts angelegt. Die Grenze kannst du unter „Erweitert“ ändern.');
  $batch=bin2hex(random_bytes(16));$depth=(int)$s['search_depth'];$sched=$schedule??('m'.$gridId.':'.gmdate('YmdHi',$now));$at=gmdate('Y-m-d H:i:s',$now);$owner=$admin??(int)$pdo->query('SELECT COALESCE(MIN(id),0) FROM admins')->fetchColumn();
  $pdo->beginTransaction();$tasks=[];$taskIds=[];
  try{
   $insRun=$pdo->prepare("INSERT INTO seo_runs(keyword_id,measured_at,source,search_depth,run_hash,file_hash,created_by,grid_id,run_status,provider,query_count,batch_key,schedule_key) VALUES(?,?,?,?,?,?,?,?,'angelegt','dataforseo',?,?,?)");
   $insTask=$pdo->prepare('INSERT INTO seo_tasks(run_id,point_key,latitude_e6,longitude_e6) VALUES(?,?,?,?)');
   foreach($kw as $k){try{$insRun->execute([$k['id'],$at,GSZ_SEO_SOURCE,$depth,hash('sha256','auto:'.$batch.':'.$k['id']),hash('sha256','auto'),$owner,$gridId,count($pts),$batch,$sched]);}
    catch(PDOException $e){if($e->getCode()==='23000'){$pdo->rollBack();return ['skipped'=>'Diese Messung wurde schon angelegt.'];}throw $e;}
    $run=(int)$pdo->lastInsertId();foreach($pts as $p){$insTask->execute([$run,$p['point_key'],$p['latitude_e6'],$p['longitude_e6']]);$tid=(int)$pdo->lastInsertId();$taskIds[]=$tid;
     $tasks[]=['tag'=>'gsz'.$tid,'keyword'=>$k['keyword'],'lat'=>$p['latitude_e6']/1e6,'lon'=>$p['longitude_e6']/1e6,'zoom'=>(int)$g['zoom'],'depth'=>$depth];}}
   $pdo->prepare('UPDATE seo_grids SET last_scheduled_at=? WHERE id=?')->execute([$at,$gridId]);$pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  try{$ids=$provider->post($tasks);}catch(GszSeoProviderError $e){
   if($e->auth)seoAuthWrite(['status'=>'failed']);$msg=$e->getMessage();
   $pdo->prepare("UPDATE seo_tasks t JOIN seo_runs r ON r.id=t.run_id SET t.status='fehler',t.error_text=? WHERE r.batch_key=?")->execute([mb_substr($msg,0,255),$batch]);
   $pdo->prepare("UPDATE seo_runs SET run_status='fehlgeschlagen',finished_at=UTC_TIMESTAMP() WHERE batch_key=?")->execute([$batch]);gszAudit($pdo,$admin,'seo_measure_failed',['grid'=>$gridId,'code'=>$e->statusCode]);throw $e;}
  $up=$pdo->prepare("UPDATE seo_tasks SET provider_task_id=?,status='gesendet' WHERE id=?");$sent=0;foreach($ids as $tag=>$pid){$up->execute([$pid,(int)substr($tag,3)]);$sent++;}
  $pdo->prepare("UPDATE seo_tasks t JOIN seo_runs r ON r.id=t.run_id SET t.status='fehler',t.error_text='vom Anbieter nicht angenommen' WHERE r.batch_key=? AND t.status='neu'")->execute([$batch]);
  if($sent)seoUsageAdd($pdo,$sent,seoMonth($now));if((seoAuthState()['status']??'')!=='ok')seoAuthWrite(['status'=>'ok','outbound'=>'ok']);
  $pdo->prepare("UPDATE seo_runs SET run_status=? WHERE batch_key=?")->execute([$sent?'wartet':'fehlgeschlagen',$batch]);
  gszAudit($pdo,$admin,'seo_measure_created',['grid'=>$gridId,'batch'=>$batch,'queries'=>$sent,'schedule'=>$schedule!==null]);return ['batch'=>$batch,'queries'=>$sent];
 }finally{seoUnlock($pdo);}
}
/** Fertige Ergebnisse abholen (höchstens $limit Aufgaben je Aufruf), Positionen bestimmen, Läufe abschließen. */
function seoCollect(PDO $pdo,GszSeoQueueProvider $provider,int $limit=60,?int $now=null):array {
 $now??=time();$open=$pdo->query("SELECT t.*,r.search_depth,r.measured_at FROM seo_tasks t JOIN seo_runs r ON r.id=t.run_id WHERE t.status='gesendet' AND r.run_status='wartet' ORDER BY t.id LIMIT 2000")->fetchAll(PDO::FETCH_ASSOC);$got=0;
 if($open){$byPid=array_column($open,null,'provider_task_id');$ready=array_values(array_intersect($provider->ready(),array_keys($byPid)));
  // Fallback: länger als 30 Minuten offene Aufgaben auch direkt abfragen (falls sie nicht in tasks_ready auftauchen)
  foreach($open as $t)if(strtotime($t['measured_at'].' UTC')<$now-1800&&!in_array($t['provider_task_id'],$ready,true))$ready[]=$t['provider_task_id'];
  $ready=array_slice($ready,0,max(1,$limit));if($ready){$res=$provider->get($ready);$s=seoSettings($pdo);
   foreach($res as $pid=>$r){$t=$byPid[$pid]??null;if(!$t)continue;
    if(in_array($r['status'],[40601,40602,20100],true))continue;
    if($r['status']!==20000){$pdo->prepare("UPDATE seo_tasks SET status='fehler',error_text=? WHERE id=?")->execute([mb_substr('Anbieter-Code '.$r['status'],0,255),$t['id']]);continue;}
    seoStorePoint($pdo,$t,seoParseItems($r['items'],(int)$t['search_depth']),$s);$got++;}}}
 $closed=seoFinalize($pdo,$now);return ['collected'=>$got,'closed'=>$closed];
}
function seoStorePoint(PDO $pdo,array $task,array $items,array $settings):void {
 $pdo->beginTransaction();try{$run=(int)$task['run_id'];$pk=$task['point_key'];$pdo->prepare('DELETE FROM seo_point_results WHERE run_id=? AND point_key=?')->execute([$run,$pk]);
  $ins=$pdo->prepare('INSERT INTO seo_point_results(run_id,point_key,rank_position,name,place_id,cid,rating_value,rating_votes) VALUES(?,?,?,?,?,?,?,?)');$own=0;$comp=null;
  foreach($items as $it){$ins->execute([$run,$pk,$it['rank'],$it['name'],$it['place_id'],$it['cid'],$it['rating'],$it['votes']]);if(seoIsOwn($settings,$it)){if(!$own)$own=$it['rank'];}elseif(!$comp)$comp=$it;}
  $pdo->prepare('INSERT INTO seo_points(run_id,point_key,latitude_e6,longitude_e6,rank_position,competitor,competitor_rank) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE rank_position=VALUES(rank_position),competitor=VALUES(competitor),competitor_rank=VALUES(competitor_rank)')
   ->execute([$run,$pk,$task['latitude_e6'],$task['longitude_e6'],$own,$comp?$comp['name']:'',$comp?$comp['rank']:null]);
  $pdo->prepare("UPDATE seo_tasks SET status='fertig',error_text='' WHERE id=?")->execute([$task['id']]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Läufe abschließen: alle Aufgaben fertig → vollständig; älter als 24 h → teilweise (oder fehlgeschlagen ohne Ergebnis). */
function seoFinalize(PDO $pdo,?int $now=null):int {
 $now??=time();$n=0;$runs=$pdo->query("SELECT r.id,r.measured_at,SUM(t.status='fertig') done,SUM(t.status IN('neu','gesendet')) open,COUNT(t.id) total FROM seo_runs r LEFT JOIN seo_tasks t ON t.run_id=r.id WHERE r.run_status IN('angelegt','wartet') GROUP BY r.id")->fetchAll(PDO::FETCH_ASSOC);
 $up=$pdo->prepare('UPDATE seo_runs SET run_status=?,finished_at=UTC_TIMESTAMP() WHERE id=?');
 foreach($runs as $r){$old=strtotime($r['measured_at'].' UTC')<$now-86400;$st=null;
  if((int)$r['total']>0&&(int)$r['open']===0)$st=(int)$r['done']===(int)$r['total']?'vollstaendig':((int)$r['done']>0?'teilweise':'fehlgeschlagen');elseif($old)$st=(int)$r['done']>0?'teilweise':'fehlgeschlagen';
  if($st){$up->execute([$st,$r['id']]);$n++;}}
 return $n;
}
/** „Das bin ich“: eigene Kennung speichern und alle automatischen Messungen neu auswerten. */
function seoConfirmBusiness(PDO $pdo,int $admin,string $placeId,string $cid,string $name):int {
 $placeId=mb_substr(trim($placeId),0,190);$cid=mb_substr(trim($cid),0,64);if($placeId===''&&$cid==='')throw new InvalidArgumentException('Dieser Eintrag hat keine Kennung.');
 $pdo->prepare('UPDATE seo_settings SET place_id=?,cid=?,display_name=?,confirmed_at=UTC_TIMESTAMP() WHERE id=1')->execute([$placeId,$cid,mb_substr(trim($name),0,190)]);gszAudit($pdo,$admin,'seo_business_confirmed',[]);return seoRecompute($pdo);
}
function seoRecompute(PDO $pdo):int {
 $s=seoSettings($pdo);$pts=$pdo->query("SELECT p.run_id,p.point_key FROM seo_points p JOIN seo_runs r ON r.id=p.run_id WHERE r.provider='dataforseo'")->fetchAll(PDO::FETCH_ASSOC);$q=$pdo->prepare('SELECT rank_position rank,name,place_id,cid FROM seo_point_results WHERE run_id=? AND point_key=? ORDER BY rank_position');
 $up=$pdo->prepare('UPDATE seo_points SET rank_position=?,competitor=?,competitor_rank=? WHERE run_id=? AND point_key=?');$n=0;
 foreach($pts as $p){$q->execute([$p['run_id'],$p['point_key']]);$own=0;$comp=null;foreach($q->fetchAll(PDO::FETCH_ASSOC) as $it){if(seoIsOwn($s,$it)){if(!$own)$own=(int)$it['rank'];}elseif(!$comp)$comp=$it;}$up->execute([$own,$comp?$comp['name']:'',$comp?(int)$comp['rank']:null,$p['run_id'],$p['point_key']]);$n++;}
 return $n;
}
/** Kandidaten für „Das bin ich“: Betriebe der letzten Messung, nach Häufigkeit. */
function seoCandidates(PDO $pdo,int $limit=30):array {
 $b=$pdo->query("SELECT batch_key FROM seo_runs WHERE provider='dataforseo' AND run_status IN('vollstaendig','teilweise') ORDER BY id DESC LIMIT 1")->fetchColumn();if(!$b)return [];
 $q=$pdo->prepare("SELECT x.place_id,x.cid,MAX(x.name) name,COUNT(*) hits,MIN(x.rank_position) best FROM seo_point_results x JOIN seo_runs r ON r.id=x.run_id WHERE r.batch_key=? AND (x.place_id<>'' OR x.cid<>'') GROUP BY x.place_id,x.cid ORDER BY hits DESC,best LIMIT ".max(1,min(50,$limit)));$q->execute([$b]);return $q->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------- Automatik ---------------- */
/** Planungsschlüssel für den Rhythmus (verhindert doppeltes Anlegen auf zwei Geräten). */
function seoScheduleKey(array $g,int $now):?string {
 $d=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Berlin'));return match($g['rhythm']){'weekly'=>'w'.$g['id'].':'.$d->format('o-W'),'biweekly'=>'b'.$g['id'].':'.$d->format('o').'-'.intdiv((int)$d->format('W')-1,2),'monthly'=>'mo'.$g['id'].':'.$d->format('Y-m'),default=>null};
}
/** Fällige Raster: Rhythmus nicht „aus“, letzte Messung älter als das Intervall (für wöchentlich 6 Tage, damit der Wochentag nicht wandert). */
function seoDueGrids(PDO $pdo,int $now):array {
 $out=[];foreach(seoGrids($pdo) as $g){if(!(int)$g['active']||$g['rhythm']==='off')continue;$days=GSZ_SEO_RHYTHM[$g['rhythm']][1];
  $last=$pdo->prepare("SELECT MAX(measured_at) FROM seo_runs WHERE grid_id=? AND provider='dataforseo'");$last->execute([$g['id']]);$l=$last->fetchColumn();
  if(!$l||strtotime($l.' UTC')<=$now-($days-1)*86400)$out[]=$g;}
 return $out;
}
/** Ein Durchlauf beim Öffnen von „Heute“/SEO: abholen, abschließen, fällige Messungen anlegen. Wirft nie bis zur Seite durch. */
function seoAutoTick(PDO $pdo,?GszSeoQueueProvider $provider=null,?int $now=null):array {
 $now??=time();if(!seoGridReady($pdo))return ['status'=>'not_ready'];if(seoAuthBlocked())return ['status'=>'auth_blocked'];
 try{$provider??=GszDataForSeoMaps::fromVault();}catch(Throwable $e){return ['status'=>'not_configured'];}
 $out=['status'=>'ok','created'=>[],'skipped'=>[]];
 try{$out+=seoCollect($pdo,$provider,60,$now);}catch(GszSeoProviderError $e){if($e->auth)seoAuthWrite(['status'=>'failed']);return ['status'=>'error','code'=>$e->statusCode];}
 foreach(seoDueGrids($pdo,$now) as $g){$key=seoScheduleKey($g,$now);if(!$key)continue;
  try{$r=seoMeasure($pdo,$provider,(int)$g['id'],null,$key,$now);isset($r['batch'])?$out['created'][]=(int)$g['id']:$out['skipped'][]=$r['skipped'];}
  catch(GszSeoCapReached $e){$out['skipped'][]='cap';}catch(GszSeoProviderError $e){$out['skipped'][]='error';if($e->auth)break;}catch(InvalidArgumentException $e){$out['skipped'][]='no_keywords';}}
 return $out;
}

/* ---------------- Auswertung für die Oberfläche ---------------- */
function seoBatches(PDO $pdo,int $grid,int $limit=20):array {
 $q=$pdo->prepare("SELECT batch_key,MIN(measured_at) measured_at,MAX(finished_at) finished_at,GROUP_CONCAT(DISTINCT run_status) statuses FROM seo_runs WHERE grid_id=? AND provider='dataforseo' GROUP BY batch_key ORDER BY MIN(id) DESC LIMIT ".max(1,min(100,$limit)));$q->execute([$grid]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
/** Lauf eines Suchbegriffs: Punkte mit eigener Position und „die 3 davor“. */
function seoRunPoints(PDO $pdo,int $run):array {
 $pts=$pdo->prepare('SELECT point_key,latitude_e6,longitude_e6,rank_position FROM seo_points WHERE run_id=?');$pts->execute([$run]);$rows=$pts->fetchAll(PDO::FETCH_ASSOC);
 $q=$pdo->prepare('SELECT point_key,rank_position,name FROM seo_point_results WHERE run_id=? ORDER BY point_key,rank_position');$q->execute([$run]);$res=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$res[$r['point_key']][]=$r;
 foreach($rows as &$p){$own=(int)$p['rank_position'];$ahead=array_values(array_filter($res[$p['point_key']]??[],fn($r)=>$own===0||(int)$r['rank_position']<$own));$p['ahead']=array_map(fn($r)=>['rank'=>(int)$r['rank_position'],'name'=>$r['name']],array_slice($ahead,0,3));}unset($p);
 return $rows;
}
/** Wer steht am häufigsten in den Top 3 vor mir (eigener Eintrag ausgenommen). */
function seoTopCompetitors(PDO $pdo,int $run,int $limit=5):array {
 $s=seoSettings($pdo);$q=$pdo->prepare('SELECT name,place_id,cid FROM seo_point_results WHERE run_id=? AND rank_position<=3');$q->execute([$run]);$c=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){if(seoIsOwn($s,$r))continue;$k=$r['place_id']!==''?$r['place_id']:($r['cid']!==''?$r['cid']:$r['name']);$c[$k]??=['name'=>$r['name'],'count'=>0];$c[$k]['count']++;}
 usort($c,fn($a,$b)=>$b['count']<=>$a['count']?:strcmp($a['name'],$b['name']));return array_slice($c,0,$limit);
}
