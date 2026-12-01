<?php
declare(strict_types=1);
/**
 * Geo-Grid → Aufgaben: wertet die letzte Messung je Gebiet nach Himmelsrichtungen aus und macht daraus konkrete Schritte
 * (Bewertungen sammeln, Stadtteil-Seite, Beitrag im Unternehmensprofil, Abstand zum Ersten).
 * Keine Geodaten von außen: Bereiche ergeben sich nur aus dem Messraster. Stadtteil-Namen trägt der Inhaber selbst ein.
 * Keine neue Tabelle – Namen und „erledigt“ liegen in app_settings.
 */
require_once __DIR__.'/seo_grid.php';
require_once __DIR__.'/leads.php';require_once __DIR__.'/sales.php';

const GSZ_SEO_SECTORS=['m'=>'Mitte','n'=>'Norden','no'=>'Nordosten','o'=>'Osten','so'=>'Südosten','s'=>'Süden','sw'=>'Südwesten','w'=>'Westen','nw'=>'Nordwesten'];
/** Stadtteile, für die es auf der Website schon eine eigene Seite gibt (Paket G, /standorte/guetersloh/…). */
const GSZ_WEB_DISTRICT_PAGES=['Avenwedde','Spexard','Isselhorst','Friedrichsdorf','Kattenstroth','Blankenhagen','Pavenstädt'];
const GSZ_SEO_WEAK_SHARE=50;      // unter 50 % der Messungen in den Top 3 gilt ein Bereich als schwach
const GSZ_SEO_DONE_DAYS=28;       // erledigte Aufgaben bleiben 4 Wochen ausgeblendet

/** Bereich eines Messpunkts: Mitte (bis 1,5 Rasterabstände) oder eine von 8 Himmelsrichtungen; dazu Entfernung in km. */
function seoSector(array $grid,int $latE6,int $lonE6):array {
 $lat0=(int)$grid['center_lat_e6']/1e6;$dy=($latE6/1e6-$lat0)*111320;$dx=($lonE6/1e6-(int)$grid['center_lon_e6']/1e6)*111320*cos(deg2rad($lat0));
 $dist=sqrt($dx*$dx+$dy*$dy);if($dist<=1.5*max(100,(int)$grid['spacing_m']))return ['m',$dist];
 $deg=fmod(rad2deg(atan2($dx,$dy))+360,360);$keys=['n','no','o','so','s','sw','w','nw'];return [$keys[(int)floor(fmod($deg+22.5,360)/45)],$dist];
}
function seoZoneNames(PDO $pdo):array {$v=json_decode(gszSetting($pdo,'geogrid_zones'),true);return is_array($v)?array_intersect_key(array_map('strval',$v),GSZ_SEO_SECTORS):[];}
function seoZoneNamesSave(PDO $pdo,int $admin,array $in):void {
 $out=[];foreach(GSZ_SEO_SECTORS as $k=>$_){$v=trim(preg_replace('/\s+/u',' ',(string)($in[$k]??''))??'');$v=implode(', ',array_slice(array_filter(array_map('trim',explode(',',$v)),fn($x)=>$x!==''&&mb_strlen($x)<=40),0,4));if($v!=='')$out[$k]=$v;}
 gszSettingSet($pdo,'geogrid_zones',json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));gszAudit($pdo,$admin,'geogrid_zones',['count'=>count($out)]);
}
/** Anzeigename eines Bereichs: eingetragene Stadtteile, sonst Himmelsrichtung. */
function seoZoneLabel(string $key,array $names):string {return isset($names[$key])?$names[$key].' ('.GSZ_SEO_SECTORS[$key].')':GSZ_SEO_SECTORS[$key];}
function seoZoneTerms(string $key,array $names):array {return array_values(array_filter(array_map('trim',explode(',',$names[$key]??'')),fn($x)=>mb_strlen($x)>=3));}

function seoDoneMap(PDO $pdo):array {$v=json_decode(gszSetting($pdo,'geogrid_done'),true);return is_array($v)?$v:[];}
function seoDoneMark(PDO $pdo,int $admin,string $key,?string $today=null):void {
 if(!preg_match('/^[a-z]{1,2}:(rev|web|post|gap)$/D',$key))throw new InvalidArgumentException('Aufgabe unbekannt.');
 $today??=(new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin')))->format('Y-m-d');$m=seoDoneMap($pdo);$m[$key]=$today;
 $m=array_filter($m,fn($d)=>is_string($d)&&$d>=(new DateTimeImmutable($today))->modify('-'.(GSZ_SEO_DONE_DAYS*3).' days')->format('Y-m-d'));
 gszSettingSet($pdo,'geogrid_done',json_encode($m,JSON_THROW_ON_ERROR));gszAudit($pdo,$admin,'geogrid_action_done',['key'=>$key]);
}

/** Letzte auswertbare Messung (vollständig/teilweise) eines Gebiets: alle Suchbegriffe dieses Messdurchgangs. */
function seoLatestRuns(PDO $pdo,int $grid):array {
 foreach(seoBatches($pdo,$grid,12) as $b){$q=$pdo->prepare("SELECT r.id,r.keyword_id,r.measured_at,k.keyword FROM seo_runs r JOIN seo_keywords k ON k.id=r.keyword_id WHERE r.batch_key=? AND r.run_status IN('vollstaendig','teilweise') ORDER BY r.id");$q->execute([$b['batch_key']]);$r=$q->fetchAll(PDO::FETCH_ASSOC);if($r)return $r;}
 return [];
}

/** Auswertung je Bereich über alle Suchbegriffe der letzten Messung. */
function seoZoneStats(PDO $pdo,array $grid,array $runs):array {
 $s=seoSettings($pdo);$z=[];foreach(GSZ_SEO_SECTORS as $k=>$_)$z[$k]=['key'=>$k,'n'=>0,'top3'=>0,'none'=>0,'sum'=>0,'found'=>0,'points'=>[],'leaders'=>[],'km'=>0.0];
 $own=['votes'=>null,'rating'=>null];
 foreach($runs as $run){
  $pts=$pdo->prepare('SELECT point_key,latitude_e6,longitude_e6,rank_position FROM seo_points WHERE run_id=?');$pts->execute([(int)$run['id']]);$sec=[];
  foreach($pts->fetchAll(PDO::FETCH_ASSOC) as $p){[$k,$d]=seoSector($grid,(int)$p['latitude_e6'],(int)$p['longitude_e6']);$sec[$p['point_key']]=$k;$r=(int)$p['rank_position'];$x=&$z[$k];$x['n']++;$x['points'][$p['point_key']]=1;$x['km']=max($x['km'],$d/1000);
   if($r>=1&&$r<=3)$x['top3']++;if($r===0)$x['none']++;else{$x['sum']+=$r;$x['found']++;}unset($x);}
  $q=$pdo->prepare('SELECT point_key,rank_position,name,place_id,cid,rating_value,rating_votes FROM seo_point_results WHERE run_id=?');$q->execute([(int)$run['id']]);
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
   if(seoIsOwn($s,$r)){if($r['rating_votes']!==null&&($own['votes']===null||(int)$r['rating_votes']>$own['votes'])){$own=['votes'=>(int)$r['rating_votes'],'rating'=>$r['rating_value']!==null?(float)$r['rating_value']:null];}continue;}
   if((int)$r['rank_position']!==1||!isset($sec[$r['point_key']]))continue;
   $id=$r['place_id']!==''?$r['place_id']:($r['cid']!==''?$r['cid']:$r['name']);$L=&$z[$sec[$r['point_key']]]['leaders'];$L[$id]??=['name'=>$r['name'],'count'=>0,'votes'=>null,'rating'=>null];$L[$id]['count']++;
   if($r['rating_votes']!==null)$L[$id]['votes']=max((int)$L[$id]['votes'],(int)$r['rating_votes']);if($r['rating_value']!==null)$L[$id]['rating']=(float)$r['rating_value'];unset($L);
  }
 }
 foreach($z as &$x){$x['share']=$x['n']?(int)round(100*$x['top3']/$x['n']):0;$x['avg']=$x['found']?round($x['sum']/$x['found'],1):null;$x['points']=count($x['points']);
  $L=array_values($x['leaders']);usort($L,fn($a,$b)=>$b['count']<=>$a['count']?:strcmp($a['name'],$b['name']));$x['leader']=$L[0]??null;unset($x['leaders'],$x['sum'],$x['found']);}unset($x);
 return ['zones'=>array_filter($z,fn($x)=>$x['n']>0),'own'=>$own];
}

/** Kunden aus einem Bereich, die noch nicht um eine Bewertung gebeten wurden (Treffer über eingetragene Stadtteil-Namen). */
function seoReviewCandidates(PDO $pdo,array $terms,int $limit=5,?DateTimeImmutable $today=null):array {
 if(!$terms)return [];$today??=new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin'));$out=[];
 $like=fn(string $col)=>'('.implode(' OR ',array_fill(0,count($terms),$col.' LIKE ?')).')';$args=array_map(fn($t)=>'%'.addcslashes($t,'%_\\').'%',$terms);
 try{$q=$pdo->prepare("SELECT id,job_date,place,customer,phone FROM lock_jobs WHERE review_requested_at IS NULL AND phone<>'' AND kind<>'abgebrochen' AND job_date>=? AND ".$like('place')." ORDER BY job_date DESC LIMIT ".$limit);
  $q->execute(array_merge([$today->modify('-180 days')->format('Y-m-d')],$args));
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)if(gszWaNumber((string)$r['phone'])!=='')$out[]=['type'=>'lock','id'=>(int)$r['id'],'name'=>$r['customer']!==''?$r['customer']:'Kunde','sub'=>'Schlüsseldienst '.(new DateTimeImmutable($r['job_date']))->format('d.m.Y').' · '.$r['place'],'phone'=>(string)$r['phone']];}catch(PDOException $e){}
 try{$q=$pdo->prepare("SELECT c.id,c.client_name,c.object_name,c.starts_on,cu.email cust_email,cu.phone cust_phone,p.contact_name,p.contact_phone,p.contact_email,p.address FROM property_contracts c LEFT JOIN customers cu ON cu.id=c.customer_id LEFT JOIN properties p ON p.id=c.property_id
   WHERE c.status='aktiv' AND c.review_requested_at IS NULL AND c.review_skipped=0 AND (".$like('p.address')." OR ".$like('c.object_address').") ORDER BY c.starts_on LIMIT ".$limit);$q->execute(array_merge($args,$args));
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$k=gszReviewContact($r);if(gszWaNumber($k['phone'])==='')continue;$out[]=['type'=>'contract','id'=>(int)$r['id'],'name'=>$k['name'],'sub'=>'Vertrag · '.$r['object_name'],'phone'=>$k['phone']];}}catch(PDOException $e){}
 return array_slice($out,0,$limit);
}

/** Aufgaben für die schwächsten Bereiche (höchstens 3). Erledigte bleiben 4 Wochen ausgeblendet. */
function seoActions(PDO $pdo,int $gridId,?string $today=null):array {
 if(!seoGridReady($pdo))return ['ready'=>false,'reason'=>'schema','zones'=>[],'actions'=>[]];
 $s=seoSettings($pdo);if($s['place_id']===''&&$s['cid']==='')return ['ready'=>false,'reason'=>'me','zones'=>[],'actions'=>[]];
 $grid=seoGrid($pdo,$gridId);$runs=seoLatestRuns($pdo,$gridId);if(!$runs)return ['ready'=>false,'reason'=>'run','zones'=>[],'actions'=>[]];
 $today??=(new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin')))->format('Y-m-d');$cut=(new DateTimeImmutable($today))->modify('-'.GSZ_SEO_DONE_DAYS.' days')->format('Y-m-d');
 $st=seoZoneStats($pdo,$grid,$runs);$names=seoZoneNames($pdo);$done=seoDoneMap($pdo);$isDone=fn($k)=>isset($done[$k])&&$done[$k]>$cut;
 $weak=array_filter($st['zones'],fn($z)=>$z['share']<GSZ_SEO_WEAK_SHARE);uasort($weak,fn($a,$b)=>$a['share']<=>$b['share']?:$b['none']<=>$a['none']);
 $acts=[];
 foreach(array_slice($weak,0,3,true) as $k=>$z){
  $label=seoZoneLabel($k,$names);$terms=seoZoneTerms($k,$names);$a=['zone'=>$k,'label'=>$label,'share'=>$z['share'],'avg'=>$z['avg'],'none'=>$z['none'],'n'=>$z['n'],'named'=>(bool)$terms,'steps'=>[]];
  if(!$isDone($k.':rev'))$a['steps'][]=['key'=>$k.':rev','type'=>'rev','title'=>$terms?'Bewertungen von Kunden aus '.implode(', ',$terms).' sammeln':'Stadtteil für den Bereich '.GSZ_SEO_SECTORS[$k].' eintragen, dann passende Kunden um eine Bewertung bitten','candidates'=>seoReviewCandidates($pdo,$terms)];
  if($terms&&!$isDone($k.':web')){$has=array_values(array_filter($terms,fn($t)=>in_array(mb_strtolower($t),array_map('mb_strtolower',GSZ_WEB_DISTRICT_PAGES),true)));$miss=array_values(array_diff($terms,$has));
   $a['steps'][]=['key'=>$k.':web','type'=>'web','title'=>$miss?'Stadtteil-Seite für '.implode(', ',$miss).' auf der Website anlegen':'Stadtteil-Seite '.implode(', ',$has).' ergänzen: Foto und kurzer Bericht von einem echten Einsatz dort'];}
  if(!$isDone($k.':post'))$a['steps'][]=['key'=>$k.':post','type'=>'post','title'=>'Beitrag im Google-Unternehmensprofil mit Bezug zu '.($terms?implode(', ',$terms):'diesem Bereich').' (z. B. Foto von einem Einsatz dort)'];
  $L=$z['leader'];if($L&&$L['votes']!==null&&!$isDone($k.':gap')){$ov=$st['own']['votes'];$gap=$ov!==null?max(0,$L['votes']-$ov):null;
   $a['steps'][]=['key'=>$k.':gap','type'=>'gap','title'=>'Dort meist vorne: '.$L['name'].' mit '.$L['votes'].' Bewertungen'.($L['rating']!==null?' (⌀ '.number_format($L['rating'],1,',','').')':'').($ov!==null?' – du hast '.$ov.($gap>0?', also '.$gap.' weniger':', also mindestens gleich viele'):'')];}
  if($a['steps'])$acts[]=$a;
 }
 return ['ready'=>true,'reason'=>'','zones'=>$st['zones'],'own'=>$st['own'],'measured_at'=>$runs[0]['measured_at'],'actions'=>$acts,'names'=>$names,'weak'=>count($weak)];
}

/** Eine Zeile für „Heute“ (Gruppe „Diese Woche“), wenn es offene Aufgaben gibt. */
function seoActionsAttention(PDO $pdo):array {
 if(!seoGridReady($pdo))return [];$g=$pdo->query('SELECT id FROM seo_grids WHERE active=1 ORDER BY id LIMIT 1')->fetchColumn();if(!$g)return [];
 $r=seoActions($pdo,(int)$g);if(!$r['ready']||!$r['actions'])return [];$n=array_sum(array_map(fn($a)=>count($a['steps']),$r['actions']));
 return [['seo.php#aufgaben','Google Maps diese Woche: '.$n.' '.($n===1?'Aufgabe':'Aufgaben').' für '.$r['actions'][0]['label']]];
}
