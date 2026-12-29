<?php
declare(strict_types=1);
/**
 * Baustelle (Recht zentrale:bau) und Vertrieb/Schlüsseldienst (Recht zentrale:vertrieb) über Claude.
 * Baustelle: Gewerk-Stand und -Termine, To-dos, Mängel. Keine Kosten, keine Rechnungen, nichts löschen.
 * Vertrieb: Kontakte lesen, neuen Kontakt anlegen, Gespräch mit Wiedervorlage festhalten. Keine Mails, keine Angebote.
 */
require_once __DIR__.'/widget_write.php';require_once __DIR__.'/projects.php';require_once __DIR__.'/lock_outreach.php';

function gszClaudeWorkTools():array {
 $project=gszClaudeStr('Optional: Name des Bauprojekts. Weglassen, wenn nur eins läuft.',190);
 return [
  gszClaudeDefine('baustelle_lesen','Baustelle lesen','Liest ein Bauprojekt: Gewerke mit Stand, Zeitraum und Handwerker, kommende Termine, offene To-dos und Mängel. Ohne Kosten.',['projekt'=>$project]),
  gszClaudeDefine('baustelle_eintragen','Baustelle eintragen','Trägt beim Bauprojekt etwas ein. gewerk: Stand und/oder Zeitraum eines vorhandenen Gewerks setzen. gewerk_neu: Gewerk anlegen. termin: Handwerkertermin, erscheint auch im Kalender; ohne Uhrzeit wird 8:00 bis 8:30 eingetragen, das dem Nutzer sagen. todo und mangel: neuer offener Punkt. punkt_erledigt: offenen Punkt abhaken (punkt_id aus baustelle_lesen).',
   ['projekt'=>$project,'aktion'=>['type'=>'string','enum'=>['gewerk','gewerk_neu','termin','todo','mangel','punkt_erledigt']],'gewerk'=>gszClaudeStr('Gewerk, z. B. „Elektro“.',120),'stand'=>['type'=>'string','enum'=>array_keys(GSZ_TRADE_STATUS)],'beginn'=>gszClaudeDateField('Gewerk beginnt'),'ende'=>gszClaudeDateField('Gewerk endet'),'datum'=>gszClaudeDateField('Tag des Termins oder Frist des Punkts'),'von'=>gszClaudeStr('Termin ab, HH:MM.',5),'bis'=>gszClaudeStr('Termin bis, HH:MM.',5),'text'=>gszClaudeStr('Worum es geht.',190),'handwerker'=>gszClaudeStr('Optional: Handwerker wie in der Zentrale.',190),'wohnung'=>gszClaudeStr('Optional bei todo/mangel: Wohnung oder Raum.',80),'punkt_id'=>['type'=>'integer','minimum'=>1]],['aktion']),
  gszClaudeDefine('kontakte_lesen','Vertriebskontakte lesen','Liest Kontakte aus dem Vertrieb (Hausverwaltungen und Schlüsseldienst): Name, Ansprechpartner, Telefon, Ort, Status, Wiedervorlage und die letzten Notizen. Höchstens 30.',['suche'=>gszClaudeStr('Optional: Name, Ansprechpartner oder Ort.',120),'bereich'=>['type'=>'string','enum'=>['alle','hausverwaltung','schluesseldienst']],'nur_faellige'=>['type'=>'boolean','description'=>'Nur Kontakte, bei denen heute oder früher nachzufassen ist.']]),
  gszClaudeDefine('kontakt_eintragen','Kontakt eintragen','Hält ein Gespräch bei einem vorhandenen Kontakt fest (kontakt_id aus kontakte_lesen) oder legt mit name einen neuen Kontakt an, auf Wunsch gleich mit Gespräch. Vor dem Anlegen mit kontakte_lesen prüfen, ob es ihn schon gibt. Ohne wiedervorlage setzt die Zentrale nach Anruf, Mail oder Besuch 14 Tage. Verschickt nichts.',
   ['kontakt_id'=>['type'=>'integer','minimum'=>1],'name'=>gszClaudeStr('Nur für einen neuen Kontakt.'),'bereich'=>['type'=>'string','enum'=>['hausverwaltung','schluesseldienst'],'description'=>'Nur für einen neuen Kontakt.'],'gruppe'=>['type'=>'string','enum'=>GSZ_OUTREACH_GROUPS,'description'=>'Nur für einen neuen Schlüsseldienst-Kontakt.'],'ansprechpartner'=>gszClaudeStr('Neuer Kontakt: Anrede und Name.'),'telefon'=>gszClaudeStr('Neuer Kontakt.',80),'email'=>gszClaudeStr('Neuer Kontakt.'),'adresse'=>gszClaudeStr('Neuer Kontakt.',255),'ort'=>gszClaudeStr('Neuer Kontakt.',120),
    'art'=>['type'=>'string','enum'=>['anruf','mail','besuch','notiz'],'description'=>'Was stattgefunden hat.'],'text'=>gszClaudeStr('Ergebnis in ein bis zwei Sätzen.',1000),'wiedervorlage'=>gszClaudeDateField('Wann nachfassen'),'status'=>['type'=>'string','enum'=>['kontaktiert','gespraech','angebot','kein_interesse']]]),
 ];
}

// ---------- Baustelle ----------
function gszClaudeProject(PDO $pdo,array $args):array {
 if(!gszProjectsReady($pdo))throw new GszClaudeRefused('Bauprojekte sind in der Zentrale nicht eingerichtet.');$name=gszClaudeField($args,'projekt','Projekt',190);
 $rows=$pdo->query('SELECT id,title,status FROM projects ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);if(!$rows)throw new GszClaudeRefused('In der Zentrale ist noch kein Bauprojekt angelegt.');if($name!=='')return gszClaudePick($rows,'title',$name,'Projekt');
 $open=array_values(array_filter($rows,fn($r)=>$r['status']!=='fertig'));if(count($open)===1)return $open[0];throw new GszClaudeRefused('Es gibt mehrere Bauprojekte. Bitte nachfragen: '.implode(', ',array_column($open?:$rows,'title')).'.',['auswahl'=>array_column($open?:$rows,'title')]);
}
function gszClaudeSiteRead(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['projekt']);$p=gszProjectGet($pdo,(int)gszClaudeProject($pdo,$args)['id']);$id=(int)$p['id'];
 $data=['projekt'=>$p['title'],'status'=>$p['status'],'beginn'=>$p['start_date'],'ziel'=>$p['target_date'],
  'gewerke'=>array_map(fn($t)=>['gewerk'=>$t['name'],'stand'=>$t['status'],'beginn'=>$t['start_date'],'ende'=>$t['end_date'],'handwerker'=>(string)$t['contractor_name'],'offene_punkte'=>(int)$t['open_items']],gszTrades($pdo,$id)),
  'termine'=>array_map(fn($e)=>['datum'=>$e['day'],'von'=>substr($e['start_time'],0,5),'bis'=>substr($e['end_time'],0,5),'titel'=>$e['title'],'handwerker'=>(string)$e['contractor_name']],array_slice(gszEvents($pdo,$id,true),0,50)),
  'offene_punkte'=>array_map(fn($i)=>['punkt_id'=>(int)$i['id'],'art'=>$i['kind'],'text'=>$i['title'],'wohnung'=>$i['unit_label'],'gewerk'=>(string)$i['trade_name'],'frist'=>$i['due_date']],array_slice(gszItems($pdo,$id),0,150)),
  'handwerker'=>array_column(gszContractors($pdo),'name'),'url'=>$base.'/project.php?id='.$id];
 return ['text'=>gszClaudeDataText($data),'data'=>$data];
}
function gszClaudeSiteWrite(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['projekt','aktion','gewerk','stand','beginn','ende','datum','von','bis','text','handwerker','wohnung','punkt_id']);$admin=(int)$grant['admin'];$action=$args['aktion']??'';$p=gszClaudeProject($pdo,$args);$pid=(int)$p['id'];$url=$base.'/project.php?id='.$pid;
 $trades=gszTrades($pdo,$pid);$tradeName=gszClaudeField($args,'gewerk','Gewerk',120);$text=gszClaudeField($args,'text','Text',190);$who=gszClaudeField($args,'handwerker','Handwerker',190);$status=$args['stand']??null;if($status!==null&&!(is_string($status)&&isset(GSZ_TRADE_STATUS[$status])))throw new GszClaudeRefused('Stand unbekannt. Nichts gespeichert.');
 $trade=$tradeName!==''&&$action!=='gewerk_neu'?gszClaudePick($trades,'name',$tradeName,'Gewerk'):null;$contractor=$who!==''?gszClaudePick(gszContractors($pdo),'name',$who,'Handwerker'):null;
 $start=gszClaudeDayField($args,'beginn','Beginn');$end=gszClaudeDayField($args,'ende','Ende');$day=gszClaudeDayField($args,'datum','Datum');$fmt=fn(?string $d)=>$d?gszClaudeDay($d):'offen';$same=false;$id=$pid;
 switch($action){
  case 'gewerk':
   if(!$trade)throw new GszClaudeRefused('Gewerk fehlt. Nichts gespeichert.');if($status===null&&!$start&&!$end&&!$contractor)throw new GszClaudeRefused('Es fehlt, was sich beim Gewerk ändern soll. Nichts gespeichert.');$id=(int)$trade['id'];
   $new=['name'=>$trade['name'],'contractor_id'=>$contractor?(int)$contractor['id']:(int)$trade['contractor_id'],'status'=>$status??$trade['status'],'start_date'=>$start??(string)$trade['start_date'],'end_date'=>$end??(string)$trade['end_date']];
   $same=$new['status']===$trade['status']&&$new['start_date']===(string)$trade['start_date']&&$new['end_date']===(string)$trade['end_date']&&$new['contractor_id']===(int)$trade['contractor_id'];
   // Übrige Angaben des Gewerks (Budget, Gewährleistung, Notiz) unverändert mitgeben, gszTradeSave schreibt immer den ganzen Satz.
   if(!$same)gszTradeSave($pdo,$pid,$new+['budget'=>$trade['budget_cents']===null?'':str_replace('.',',',financeDecimal((int)$trade['budget_cents'])),'warranty_until'=>(string)$trade['warranty_until'],'notes'=>(string)$trade['notes']],$id);
   $out=($same?'War schon so: ':'Gespeichert: ').$trade['name'].', '.GSZ_TRADE_STATUS[$new['status']].', Beginn '.$fmt($new['start_date']?:null).', Ende '.$fmt($new['end_date']?:null).'.';$url.='&tab=gewerke';break;
  case 'gewerk_neu':
   if($tradeName==='')throw new GszClaudeRefused('Gewerk fehlt. Nichts gespeichert.');foreach($trades as $t)if(gszNoteNorm($t['name'])===gszNoteNorm($tradeName))throw new GszClaudeRefused('Das Gewerk „'.$t['name'].'“ gibt es schon. Nichts gespeichert.');
   $id=gszTradeSave($pdo,$pid,['name'=>$tradeName,'contractor_id'=>$contractor?(int)$contractor['id']:0,'status'=>$status??'offen','start_date'=>(string)$start,'end_date'=>(string)$end]);$out='Gewerk angelegt: '.$tradeName.'.';$url.='&tab=gewerke';break;
  case 'termin':
   $day=gszClaudeDate($day,new DateTimeImmutable());$from=gszClaudeField($args,'von','Von',5);$to=gszClaudeField($args,'bis','Bis',5);$guess=$from==='';if($guess&&$to!=='')throw new GszClaudeRefused('Beginn des Termins fehlt. Nichts gespeichert.');if($guess)[$from,$to]=['08:00','08:30'];gszClaudeTime($from,$day);
   if($to==='')$to=$from>='23:00'?'23:59':sprintf('%02d:%s',(int)substr($from,0,2)+1,substr($from,3));gszClaudeTime($to,$day);if($to<=$from)throw new GszClaudeRefused('Das Ende liegt nicht nach dem Beginn. Nichts gespeichert.');
   $title=$text!==''?$text:trim(($trade['name']??'').($contractor?' – '.$contractor['name']:''),' –');if($title==='')throw new GszClaudeRefused('Es fehlt, worum es beim Termin geht. Nichts gespeichert.');
   foreach(gszEvents($pdo,$pid,true) as $e)if($e['day']===$day&&mb_strtolower($e['title'])===mb_strtolower($title)&&substr($e['start_time'],0,5)===$from){$same=true;$id=(int)$e['id'];}
   if(!$same)$id=gszEventSave($pdo,$admin,$pid,['day'=>$day,'start_time'=>$from,'end_time'=>$to,'title'=>$title,'trade_id'=>$trade?(int)$trade['id']:0,'contractor_id'=>$contractor?(int)$contractor['id']:0]);
   $out=($same?'Steht schon drin: ':'Termin eingetragen: ').gszClaudeDay($day).', '.$from.' bis '.$to.' Uhr, '.$title.'.'.($guess?' Uhrzeit nicht genannt, 8:00 bis 8:30 Uhr angenommen.':'');$url.='&tab=termine';break;
  case 'todo':case 'mangel':
   if($text==='')throw new GszClaudeRefused('Es fehlt, worum es geht. Nichts gespeichert.');foreach(gszItems($pdo,$pid) as $i)if($i['kind']===$action&&mb_strtolower($i['title'])===mb_strtolower($text)&&$i['unit_label']===gszClaudeField($args,'wohnung','Wohnung',80)){$same=true;$id=(int)$i['id'];}
   if(!$same)$id=gszItemSave($pdo,$pid,['kind'=>$action,'title'=>$text,'trade_id'=>$trade?(int)$trade['id']:0,'contractor_id'=>$contractor?(int)$contractor['id']:0,'unit_label'=>gszClaudeField($args,'wohnung','Wohnung',80),'due_date'=>(string)$day]);
   $out=($same?'Steht schon drin: ':($action==='mangel'?'Mangel eingetragen: ':'To-do eingetragen: ')).$text.($day?', bis '.gszClaudeDay($day):'').'.';$url.='&tab=maengel';break;
  case 'punkt_erledigt':
   $id=gszClaudeIdField($args,'punkt_id','Punkt');$q=$pdo->prepare('SELECT done_at,title FROM project_items WHERE id=? AND project_id=?');$q->execute([$id,$pid]);$i=$q->fetch(PDO::FETCH_ASSOC);if(!$i)throw new GszClaudeRefused('Diesen Punkt gibt es beim Projekt nicht. Nichts gespeichert.');
   $same=$i['done_at']!==null;if(!$same)gszItemDone($pdo,$pid,$id,true);$out=($same?'War schon erledigt: ':'Erledigt: ').$i['title'].'.';$url.='&tab=maengel';break;
  default:throw new GszClaudeRefused('Aktion unbekannt. Nichts gespeichert.');
 }
 return ['text'=>$p['title'].': '.$out.' '.$url,'data'=>['id'=>$id,'projekt'=>$p['title'],'url'=>$url],'unveraendert'=>$same];
}

// ---------- Vertrieb und Schlüsseldienst ----------
function gszClaudeContactRow(PDO $pdo,array $p):array {
 $log=array_slice(array_filter(gszProspectEvents($pdo,(int)$p['id']),fn($e)=>$e['kind']!=='status'),0,3);
 return ['kontakt_id'=>(int)$p['id'],'name'=>$p['name'],'bereich'=>gszOutreachIs($p)?'schluesseldienst':'hausverwaltung','gruppe'=>gszOutreachIs($p)?gszOutreachGroup($p):(GSZ_PROSPECT_KIND[$p['kind']]??''),'ansprechpartner'=>$p['contact_name'],'telefon'=>$p['phone'],'ort'=>$p['place'],'status'=>$p['status'],'wiedervorlage'=>$p['next_on'],'zuletzt'=>$p['last_contact_on'],'notiz'=>gszApiCut($p['note']??'',300),'verlauf'=>array_values(array_map(fn($e)=>['am'=>substr((string)$e['created_at'],0,10),'art'=>$e['kind'],'text'=>gszApiCut($e['text'],300)],$log))];
}
function gszClaudeContactsRead(PDO $pdo,array $grant,array $args,string $base):array {
 gszClaudeOnly($args,['suche','bereich','nur_faellige']);if(!gszSalesReady($pdo))throw new GszClaudeRefused('Der Vertrieb ist in der Zentrale nicht eingerichtet.');$area=$args['bereich']??'alle';if(!in_array($area,['alle','hausverwaltung','schluesseldienst'],true))throw new GszClaudeRefused('Bereich unbekannt.');
 $rows=[...($area!=='hausverwaltung'?gszOutreachList($pdo):[]),...($area!=='schluesseldienst'?gszProspects($pdo):[])];$find=gszNoteNorm(gszClaudeField($args,'suche','Suche',120));$today=gszSalesToday()->format('Y-m-d');
 if($find!=='')$rows=array_filter($rows,fn($p)=>str_contains(gszNoteNorm($p['name'].' '.$p['contact_name'].' '.$p['place']),$find));
 if(($args['nur_faellige']??false)===true)$rows=array_filter($rows,fn($p)=>$p['next_on']!==null&&$p['next_on']<=$today&&!in_array($p['status'],['kunde','kein_interesse'],true));
 $rows=array_values($rows);$data=['anzahl'=>count($rows),'gekuerzt'=>count($rows)>30,'kontakte'=>array_map(fn($p)=>gszClaudeContactRow($pdo,$p),array_slice($rows,0,30))];return ['text'=>gszClaudeDataText($data),'data'=>$data];
}
function gszClaudeContactWrite(PDO $pdo,array $grant,array $args,string $base):array {
 $newKeys=['name','bereich','gruppe','ansprechpartner','telefon','email','adresse','ort'];gszClaudeOnly($args,['kontakt_id',...$newKeys,'art','text','wiedervorlage','status']);if(!gszSalesReady($pdo))throw new GszClaudeRefused('Der Vertrieb ist in der Zentrale nicht eingerichtet.');$admin=(int)$grant['admin'];
 $id=gszClaudeIdField($args,'kontakt_id','Kontakt',false);$kind=$args['art']??null;$text=gszClaudeField($args,'text','Text',1000);$next=gszClaudeDayField($args,'wiedervorlage','Wiedervorlage');$status=$args['status']??null;
 if($next&&$next<gszSalesToday()->format('Y-m-d'))throw new GszClaudeRefused('Die Wiedervorlage liegt in der Vergangenheit. Nichts gespeichert.');
 if($status!==null&&!in_array($status,['kontaktiert','gespraech','angebot','kein_interesse'],true))throw new GszClaudeRefused('Status unbekannt. Nichts gespeichert.');
 if($kind===null&&($text!==''||$status!==null))$kind='notiz';if($kind!==null&&!in_array($kind,['anruf','mail','besuch','notiz'],true))throw new GszClaudeRefused('Art unbekannt. Nichts gespeichert.');
 if($kind==='notiz'&&$text==='')throw new GszClaudeRefused('Der Text der Notiz fehlt. Nichts gespeichert.');$created=false;
 if($id){
  if(array_intersect(array_keys($args),$newKeys))throw new GszClaudeRefused('Stammdaten eines vorhandenen Kontakts ändert Claude nicht. Nichts gespeichert.');if($kind===null)throw new GszClaudeRefused('Es fehlt, was festgehalten werden soll. Nichts gespeichert.');gszProspect($pdo,$id);
  $q=$pdo->prepare('SELECT 1 FROM prospect_events WHERE prospect_id=? AND kind=? AND text=? AND created_at>=NOW()-INTERVAL 10 MINUTE LIMIT 1');$q->execute([$id,$kind,$text]);
  if($q->fetchColumn()){$p=gszProspect($pdo,$id);return ['text'=>'Schon festgehalten bei '.$p['name'].'. Nichts doppelt eingetragen.','data'=>['id'=>$id],'unveraendert'=>true];}
 }else{
  $name=gszClaudeField($args,'name','Name',190,true);$in=['name'=>$name,'contact_name'=>gszClaudeField($args,'ansprechpartner','Ansprechpartner',190),'phone'=>gszClaudeField($args,'telefon','Telefon',80),'email'=>gszClaudeField($args,'email','E-Mail',190),'address'=>gszClaudeField($args,'adresse','Adresse',255),'place'=>gszClaudeField($args,'ort','Ort',120),'next_on'=>(string)$next];
  $area=$args['bereich']??'';if($area==='schluesseldienst'){$g=$args['gruppe']??'';if(!in_array($g,GSZ_OUTREACH_GROUPS,true))throw new GszClaudeRefused('Gruppe fehlt: '.implode(', ',GSZ_OUTREACH_GROUPS).'. Nichts gespeichert.');$id=gszOutreachAdd($pdo,$admin,$in+['group'=>$g]);}
  elseif($area==='hausverwaltung')$id=gszProspectSave($pdo,$admin,$in+['kind'=>'hv','source'=>'Claude']);else throw new GszClaudeRefused('Bereich fehlt (Hausverwaltung oder Schlüsseldienst). Nichts gespeichert.');$created=true;
 }
 if($kind!==null)gszProspectLog($pdo,$admin,$id,$kind,$text,$next,$status);
 $p=gszProspect($pdo,$id);$url=$base.'/interessent.php?id='.$id;return ['text'=>($created?'Kontakt angelegt: ':'Festgehalten bei ').$p['name'].'.'.($p['next_on']?' Nachfassen am '.gszClaudeDay($p['next_on']).'.':'').' '.$url,'data'=>['id'=>$id,'status'=>$p['status'],'wiedervorlage'=>$p['next_on'],'url'=>$url]];
}
