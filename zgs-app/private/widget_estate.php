<?php
declare(strict_types=1);
/**
 * Nebenkosten über Claude (Recht zentrale:nebenkosten): Grundlagen lesen, Beleg ablegen, Kostenposition als Entwurf, Abrechnung als Vorschau.
 * Entwürfe sind immer ungeprüft; prüfen, festschreiben und abschließen kann nur der Inhaber in der Zentrale.
 * An Claude gehen Mietername, Wohnung, Fläche, Mietzeit, Vorauszahlungen und Kosten. Nie Anschrift, Telefon, E-Mail, IBAN oder Belegdateien.
 */
require_once __DIR__.'/widget_write.php';require_once __DIR__.'/estate_settlement_store.php';require_once __DIR__.'/estate_rent_match.php';
const GSZ_CLAUDE_DOC_BYTES=3145728;   // 3 MB
const GSZ_CLAUDE_DOC_PARTS=90;
const GSZ_CLAUDE_COST_KINDS=['betriebskosten'=>'operating','heizung'=>'heating','instandhaltung'=>'maintenance','verwaltung'=>'administration','sonstiges'=>'other_non_apportionable'];

function gszClaudeEstateTools():array {
 $house=gszClaudeStr('Name des Hauses wie in der Zentrale.',120);$from=gszClaudeDateField('Beginn des Abrechnungszeitraums');$to=gszClaudeDateField('Ende des Abrechnungszeitraums');
 return [
  gszClaudeDefine('nebenkosten_lesen','Nebenkosten-Grundlagen lesen','Liest für ein Haus und einen Zeitraum, was für die Nebenkostenabrechnung da ist: Wohnungen mit Fläche, Mietverhältnisse, vereinbarte und tatsächlich zugeordnete Vorauszahlungen, bestätigte Bankausgaben, erfasste Kostenpositionen, Belege und was noch fehlt. Beträge in Cent.',['haus'=>$house,'von'=>$from,'bis'=>$to],['haus','von','bis']),
  gszClaudeDefine('beleg_ablegen','Beleg ablegen','Legt eine Rechnung oder einen Bescheid (PDF, JPG, PNG; höchstens 3 MB) als Originalbeleg bei einem Haus ab. Nur die Originaldatei, die der Nutzer geschickt hat. text ist die Datei Base64-kodiert ohne Zeilenumbrüche. Mehr als 64 KB Text: in Teile von je höchstens 60000 Zeichen schneiden und je Teil ein Aufruf mit teil und teile, sonst gleichen Angaben. sha256 gilt für die ganze Originaldatei. Die Antwort auf den letzten Teil nennt die beleg_id.',
   ['haus'=>$house,'dateiname'=>gszClaudeStr('Dateiname mit Endung.',150),'text'=>['type'=>'string','minLength'=>1,'maxLength'=>262144,'description'=>'Base64 der Datei oder eines Teils.'],'sha256'=>['type'=>'string','pattern'=>'^[a-f0-9]{64}$','description'=>'SHA-256 der ganzen Originaldatei (berechnet).'],'teil'=>['type'=>'integer','minimum'=>1,'maximum'=>GSZ_CLAUDE_DOC_PARTS],'teile'=>['type'=>'integer','minimum'=>1,'maximum'=>GSZ_CLAUDE_DOC_PARTS]],['haus','dateiname','text','sha256']),
  gszClaudeDefine('nebenkosten_entwurf','Kostenposition als Entwurf','Legt zu einem abgelegten Beleg eine Kostenposition als ungeprüften Entwurf an. Betrag und Leistungszeitraum genau vom Beleg nehmen, nie schätzen. Umlagefähig nur setzen, wenn der Nutzer das bestätigt und die Grundlage im Mietvertrag nennt. Heizkosten immer ohne umlagefaehig anlegen: Messdienst- und CO₂-Angaben ergänzt der Nutzer in der Zentrale. Der Nutzer prüft jeden Entwurf selbst.',
   ['haus'=>$house,'beleg_id'=>['type'=>'integer','minimum'=>1],'bezeichnung'=>gszClaudeStr('z. B. „Grundsteuer 2025“.'),'art'=>['type'=>'string','enum'=>array_keys(GSZ_CLAUDE_COST_KINDS)],'betrag'=>gszClaudeStr('Betrag in Euro mit Dezimalkomma, z. B. 1234,56. Gutschrift mit Minus.',20),'von'=>gszClaudeDateField('Leistungszeitraum ab'),'bis'=>gszClaudeDateField('Leistungszeitraum bis'),'position'=>gszClaudeStr('Optional: Position im Beleg, wenn er mehrere Kosten enthält. Standard „1“.',100),'umlagefaehig'=>['type'=>'boolean'],'schluessel'=>['type'=>'string','enum'=>['flaeche','einheit'],'description'=>'Nur bei umlagefaehig: Wohnfläche oder Einheiten.'],'grundlage'=>gszClaudeStr('Nur bei umlagefaehig: Vertrags- oder Rechtsgrundlage.',1000)],['haus','beleg_id','bezeichnung','art','betrag','von','bis']),
  gszClaudeDefine('nebenkosten_vorschau','Abrechnung als Vorschau','Berechnet die Nebenkostenabrechnung eines Hauses als Vorschau aus den geprüften Kosten und tatsächlichen Vorauszahlungen. Fehlt etwas, nennt die Antwort den Grund. Schließt nichts ab und versendet nichts; das macht der Nutzer in der Zentrale. Keine Rechtsprüfung.',['haus'=>$house,'von'=>$from,'bis'=>$to],['haus','von','bis']),
 ];
}
function gszClaudeHouse(PDO $pdo,array $args):array {estateSettlementRequire($pdo);return gszClaudePick($pdo->query('SELECT id,name FROM estate_buildings ORDER BY name,id LIMIT 500')->fetchAll(PDO::FETCH_ASSOC),'name',gszClaudeField($args,'haus','Haus',120,true),'Haus');}
function gszClaudePeriod(array $args):array {$from=gszClaudeDayField($args,'von','Von',true);$to=gszClaudeDayField($args,'bis','Bis',true);if($from>$to)throw new GszClaudeRefused('„Bis“ liegt vor „Von“. Nichts gespeichert.');if(estateDays($from,$to)>1100)throw new GszClaudeRefused('Bitte höchstens drei Jahre auf einmal.');return [$from,$to];}
function gszClaudeCostUrl(string $base,int $building,string $from,string $to):string {return $base.'/estate_settlements.php?building='.$building.'&from='.$from.'&to='.$to;}

function gszClaudeCostsRead(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['haus','von','bis']);$b=gszClaudeHouse($pdo,$args);[$from,$to]=gszClaudePeriod($args);$id=(int)$b['id'];$open=[];
 $q=$pdo->prepare('SELECT id,label,area_units FROM estate_units WHERE building_id=? ORDER BY label,id LIMIT 200');$q->execute([$id]);$units=$q->fetchAll(PDO::FETCH_ASSOC);if(!$units)$open[]='Keine Wohnungen angelegt.';
 $q=$pdo->prepare('SELECT l.*,u.label,t.name tenant_name FROM estate_leases l JOIN estate_units u ON u.id=l.unit_id LEFT JOIN estate_tenants t ON t.id=l.tenant_id WHERE u.building_id=? AND l.starts_on<=? AND (l.ends_on IS NULL OR l.ends_on>=?) ORDER BY u.label,l.starts_on LIMIT 500');$q->execute([$id,$to,$from]);$leases=[];
 $terms=$pdo->prepare('SELECT valid_from,operating_cents,heating_cents FROM estate_terms WHERE lease_id=? AND valid_from<=? ORDER BY valid_from');
 $paid=$pdo->prepare("SELECT a.component,SUM(a.amount_cents) cents FROM estate_allocations a JOIN estate_rent_charges c ON c.id=a.charge_id WHERE a.lease_id=? AND a.component IN('operating','heating') AND c.month BETWEEN ? AND ? GROUP BY a.component");
 $mode=['advance'=>'vorauszahlung','flat'=>'pauschale','included'=>'inklusive','unconfirmed'=>'ungeprueft'];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $l){
  $row=['wohnung'=>$l['label'],'nutzung'=>$l['occupancy_kind']==='owner'?'eigennutzung':'miete','mieter'=>(string)($l['tenant_name']??''),'von'=>max($l['starts_on'],$from),'bis'=>min($l['ends_on']??$to,$to)];
  if($l['occupancy_kind']==='tenant'){
   $terms->execute([$l['id'],$to]);$tr=$terms->fetchAll(PDO::FETCH_ASSOC);$keep=[];foreach($tr as $i=>$t)if(($tr[$i+1]['valid_from']??'9999-12-31')>$from)$keep[]=['ab'=>$t['valid_from'],'betriebskosten_cent'=>(int)$t['operating_cents'],'heizung_cent'=>(int)$t['heating_cents']];
   $paid->execute([$l['id'],substr($from,0,7).'-01',substr($to,0,7).'-01']);$p=array_column($paid->fetchAll(PDO::FETCH_ASSOC),'cents','component');
   $row+=['regelung'=>['betriebskosten'=>$mode[$l['operating_mode']],'heizung'=>$mode[$l['heating_mode']]],'vereinbart_monatlich'=>$keep,'tatsaechlich_zugeordnet_cent'=>['betriebskosten'=>(int)($p['operating']??0),'heizung'=>(int)($p['heating']??0)]];
   if($l['operating_mode']==='unconfirmed'||$l['heating_mode']==='unconfirmed')$open[]=$l['label'].': Nebenkostenregelung im Vertrag noch nicht geprüft.';
   if(($l['operating_mode']==='advance'&&empty($p['operating']))||($l['heating_mode']==='advance'&&empty($p['heating'])))$open[]=$l['label'].': Vorauszahlungen fehlen ganz oder teilweise (Mieteingänge zuordnen).';
  }$leases[]=$row;}
 if(!$leases)$open[]='Keine Mietverhältnisse im Zeitraum.';
 $kinds=array_flip(GSZ_CLAUDE_COST_KINDS);$q=$pdo->prepare('SELECT * FROM estate_costs WHERE building_id=? AND voided_at IS NULL AND period_from<=? AND period_to>=? ORDER BY id LIMIT 500');$q->execute([$id,$to,$from]);
 $costs=array_map(fn($c)=>['id'=>(int)$c['id'],'bezeichnung'=>$c['title'],'art'=>$kinds[$c['category']],'betrag_cent'=>(int)$c['amount_cents'],'von'=>$c['period_from'],'bis'=>$c['period_to'],'umlagefaehig'=>(bool)$c['apportionable'],'geprueft'=>(bool)$c['approved'],'beleg_id'=>(int)$c['document_id']],$q->fetchAll(PDO::FETCH_ASSOC));
 if(!$costs)$open[]='Noch keine Kostenpositionen erfasst.';elseif($n=count(array_filter($costs,fn($c)=>!$c['geprueft'])))$open[]=$n.' Kostenposition(en) noch ungeprüft.';
 $q=$pdo->prepare('SELECT id,original_name FROM estate_documents WHERE building_id=? ORDER BY id DESC LIMIT 100');$q->execute([$id]);$docs=array_map(fn($d)=>['id'=>(int)$d['id'],'name'=>gszApiCut($d['original_name'],150)],$q->fetchAll(PDO::FETCH_ASSOC));
 $bank=array_map(fn($c)=>['kategorie'=>$c['category'],'summe_cent'=>(int)$c['cents'],'buchungen'=>(int)$c['n']],estateCostsByCategoryRows($pdo,$id,$from,$to));
 $q=$pdo->prepare('SELECT period_from,period_to,version FROM estate_settlements WHERE building_id=? ORDER BY period_to DESC,version DESC LIMIT 5');$q->execute([$id]);$done=array_map(fn($s)=>['von'=>$s['period_from'],'bis'=>$s['period_to'],'version'=>(int)$s['version']],$q->fetchAll(PDO::FETCH_ASSOC));
 $data=['haus'=>$b['name'],'von'=>$from,'bis'=>$to,'wohnungen'=>array_map(fn($u)=>['name'=>$u['label'],'flaeche_qm'=>(int)$u['area_units']/100],$units),'mietverhaeltnisse'=>$leases,'kosten'=>$costs,'bankausgaben'=>$bank,'belege'=>$docs,'abgeschlossene_abrechnungen'=>$done,'offen'=>$open,'url'=>gszClaudeCostUrl($base,$id,$from,$to)];
 return ['text'=>gszClaudeDataText($data),'data'=>$data];
}
function estateCostsByCategoryRows(PDO $pdo,int $building,string $from,string $to):array {require_once __DIR__.'/estate_portfolio.php';return estateCostsByCategory($pdo,$building,$from,$to);}

/** Ablage für Teile großer Belege: privat, nach 2 Stunden gelöscht. */
function gszClaudePartsDir():string {
 $d=__DIR__.'/uploads/claude-teile';if(!is_dir($d)&&!@mkdir($d,0700,true)&&!is_dir($d))throw new RuntimeException('GSZ_PRIVATE_PATH');if(is_link($d))throw new RuntimeException('GSZ_PRIVATE_PATH');
 foreach(glob($d.'/*')?:[] as $f)if(is_file($f)&&!is_link($f)&&filemtime($f)<time()-7200)@unlink($f);return $d;
}
function gszClaudeDocument(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['haus','dateiname','text','sha256','teil','teile']);$b=gszClaudeHouse($pdo,$args);$name=gszClaudeField($args,'dateiname','Dateiname',150,true);
 if(!preg_match('/\.(pdf|jpe?g|png)$/i',$name))throw new GszClaudeRefused('Nur PDF, JPG oder PNG. Nichts abgelegt.');$sum=$args['sha256']??'';if(!is_string($sum)||!preg_match('/^[a-f0-9]{64}$/D',$sum))throw new GszClaudeRefused('Prüfsumme fehlt oder ist ungültig. Nichts abgelegt.');
 $n=$args['teile']??1;$i=$args['teil']??1;if(!is_int($n)||!is_int($i)||$n<1||$n>GSZ_CLAUDE_DOC_PARTS||$i<1||$i>$n)throw new GszClaudeRefused('Teil ungültig. Nichts abgelegt.');
 $raw=$args['text']??'';if(!is_string($raw)||strlen($raw)>262144||!preg_match('~^[A-Za-z0-9+/=\s]+$~D',$raw))throw new GszClaudeRefused('Der Inhalt ist kein Base64. Nichts abgelegt.');$raw=(string)preg_replace('/\s+/','',$raw);
 $text=$raw;$files=[];
 if($n>1){
  $dir=gszClaudePartsDir();$key=$dir.'/'.(int)$grant['admin'].'-'.$sum.'-'.$n.'-';if(count(glob($dir.'/*')?:[])>400)throw new GszClaudeRefused('Zu viele angefangene Belege. Bitte in zwei Stunden noch einmal versuchen.');
  if(file_put_contents($key.$i,$raw,LOCK_EX)!==strlen($raw))throw new RuntimeException('GSZ_PRIVATE_WRITE');@chmod($key.$i,0600);$have=[];$size=0;for($k=1;$k<=$n;$k++)if(is_file($key.$k)){$have[]=$k;$size+=filesize($key.$k);}
  if($size>(int)(GSZ_CLAUDE_DOC_BYTES*1.4)){foreach($have as $k)@unlink($key.$k);throw new GszClaudeRefused('Die Datei ist zu groß (höchstens 3 MB). Nichts abgelegt.');}
  if(count($have)<$n)return ['text'=>'Teil '.$i.' von '.$n.' angekommen, es fehlen noch '.($n-count($have)).'.','data'=>['fehlende_teile'=>array_values(array_diff(range(1,$n),$have))],'unveraendert'=>true];
  $text='';foreach($have as $k){$files[]=$key.$k;$text.=file_get_contents($key.$k);}
 }
 try{
  $bytes=base64_decode($text,true);if($bytes===false||$bytes==='')throw new GszClaudeRefused('Der Inhalt ist kein gültiges Base64. Nichts abgelegt.');if(strlen($bytes)>GSZ_CLAUDE_DOC_BYTES)throw new GszClaudeRefused('Die Datei ist zu groß (höchstens 3 MB). Nichts abgelegt.');
  if(!hash_equals(hash('sha256',$bytes),$sum))throw new GszClaudeRefused('Die Prüfsumme passt nicht, die Datei ist nicht unverändert angekommen. Nichts abgelegt.');
  $id=estateDocument($pdo,(int)$grant['admin'],$name,$bytes,(int)$b['id']);
 }finally{foreach($files as $f)@unlink($f);}
 return ['text'=>'Beleg abgelegt bei '.$b['name'].': '.$name.' (Beleg '.$id.').','data'=>['id'=>$id,'beleg_id'=>$id,'haus'=>$b['name']]];
}
function gszClaudeCostDraft(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['haus','beleg_id','bezeichnung','art','betrag','von','bis','position','umlagefaehig','schluessel','grundlage']);$b=gszClaudeHouse($pdo,$args);[$from,$to]=gszClaudePeriod($args);$doc=gszClaudeIdField($args,'beleg_id','Beleg');
 $q=$pdo->prepare('SELECT building_id FROM estate_documents WHERE id=?');$q->execute([$doc]);if((int)$q->fetchColumn()!==(int)$b['id'])throw new GszClaudeRefused('Dieser Beleg liegt nicht bei '.$b['name'].'. Nichts gespeichert.');
 $kind=GSZ_CLAUDE_COST_KINDS[is_string($args['art']??null)?$args['art']:'']??null;if(!$kind)throw new GszClaudeRefused('Kostenart unbekannt. Nichts gespeichert.');$app=($args['umlagefaehig']??false)===true;
 if($app&&$kind!=='operating')throw new GszClaudeRefused($kind==='heating'?'Heizkosten bitte ohne „umlagefähig“ anlegen: Messdienst- und CO₂-Angaben ergänzt der Inhaber in der Zentrale. Nichts gespeichert.':'Instandhaltung, Verwaltung und Sonstiges sind nicht umlagefähig. Nichts gespeichert.');
 $key=['flaeche'=>'area','einheit'=>'unit'][is_string($args['schluessel']??null)?$args['schluessel']:'']??null;$basis=gszClaudeField($args,'grundlage','Grundlage',1000,$app);if($app&&!$key)throw new GszClaudeRefused('Bei umlagefähigen Kosten fehlt der Umlageschlüssel (Fläche oder Einheit). Nichts gespeichert.');
 $amount=str_replace([' ','€'],'',gszClaudeField($args,'betrag','Betrag',20,true));if(!preg_match('/^-?(\d{1,9}|\d{1,3}(\.\d{3})+)(,\d{1,2})?$/D',$amount))throw new GszClaudeRefused('Betrag bitte so angeben: 1234,56. Nichts gespeichert.');
 $title=gszClaudeField($args,'bezeichnung','Bezeichnung',190,true);
 $id=estateCostSave($pdo,(int)$grant['admin'],['building_id'=>(int)$b['id'],'document_id'=>$doc,'source_position'=>gszClaudeField($args,'position','Position',100)?:'1','title'=>$title,'category'=>$kind,'amount'=>$amount,'period_from'=>$from,'period_to'=>$to,'apportionable'=>$app?1:0,'legal_basis'=>$basis,'allocation'=>['method'=>$key??'area'],'approved'=>0]);
 $url=gszClaudeCostUrl($base,(int)$b['id'],$from,$to).'&cost='.$id.'#s-kosten';
 return ['text'=>'Entwurf angelegt: '.$title.', '.$amount.' €, '.$b['name'].'. Bitte in der Zentrale prüfen und freigeben: '.$url,'data'=>['id'=>$id,'geprueft'=>false,'url'=>$url]];
}
function gszClaudeCostPreview(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['haus','von','bis']);$b=gszClaudeHouse($pdo,$args);[$from,$to]=gszClaudePeriod($args);$admin=(int)$grant['admin'];$asOf=estateNow()->format('Y-m-d');
 $token=estateSettlementPreview($pdo,$admin,(int)$b['id'],$from,$to,$asOf);$q=$pdo->prepare('SELECT payload FROM estate_settlement_proposals WHERE token=? AND admin_id=?');$q->execute([$token,$admin]);$p=json_decode((string)$q->fetchColumn(),true,128,JSON_THROW_ON_ERROR);
 $names=[];$labels=array_column($p['state']['units'],'label','id');foreach($p['state']['leases'] as $l)$names[(string)$l['id']]=[$l['tenant_name'],$labels[$l['unit_id']]??''];$t=$p['calculation']['totals'];
 $url=gszClaudeCostUrl($base,(int)$b['id'],$from,$to).'&as_of='.$asOf.'&proposal='.$token.'#s-pdf';
 $data=['haus'=>$b['name'],'von'=>$from,'bis'=>$to,'zahlungsstand'=>$asOf,'gesamtkosten_cent'=>$t['cost_cents'],'mieteranteil_cent'=>$t['tenant_cost_cents'],'eigentuemeranteil_cent'=>$t['owner_cents'],
  'mieter'=>array_map(fn($s)=>['mieter'=>(string)($names[(string)$s['occupancy_id']][0]??''),'wohnung'=>$names[(string)$s['occupancy_id']][1]??'','kosten_cent'=>$s['cost_cents'],'vorauszahlungen_cent'=>$s['advance_cents'],'saldo_cent'=>$s['balance_cents']],$p['calculation']['tenant_statements']),'hinweis'=>'Vorschau. saldo_cent über 0 = Nachzahlung, unter 0 = Guthaben. Prüfen und abschließen nur in der Zentrale.','url'=>$url];
 return ['text'=>gszClaudeDataText($data),'data'=>$data];
}
