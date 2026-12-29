<?php
declare(strict_types=1);
/**
 * Paket 6 – Vertrieb (Schema 520): Hausverwaltungs-Liste mit Wiedervorlage und Verlauf, „diese Woche dran“,
 * Bewertungsbitte 4 Wochen nach Vertragsbeginn, Preisanpassungs-Lauf (nur Unternehmer-Verträge mit Klausel), Empfehlungen.
 * Keine echten Kontaktdaten im Code – die Liste füllt der Inhaber selbst (einzeln oder per Einfügen aus einer Tabelle).
 */
require_once __DIR__.'/leads.php';require_once __DIR__.'/money.php';
const GSZ_PROSPECT_STATUS=['neu'=>['Neu','part'],'kontaktiert'=>['Kontaktiert','wait'],'gespraech'=>['Gespräch','wait'],'angebot'=>['Angebot','wait'],'kunde'=>['Kunde','ok'],'kein_interesse'=>['Kein Interesse','bad']];
const GSZ_PROSPECT_KIND=['hv'=>'Hausverwaltung','eigentuemer'=>'Eigentümer','gewerbe'=>'Gewerbe','sonstiges'=>'Sonstiges'];
const GSZ_PROSPECT_EVENT=['anruf'=>'Anruf','mail'=>'Mail','besuch'=>'Besuch','notiz'=>'Notiz','status'=>'Status'];
const GSZ_SALES_TEMPLATES=['vorstellung'=>'Vorstellung','nachfassen'=>'Nachfassen','gespraech'=>'Nach dem Gespräch','tueroeffnung'=>'Türöffnung (Gerichtsvollzieher)'];

function gszSalesReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='520_vertrieb'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszSalesToday():DateTimeImmutable {return new DateTimeImmutable('today',new DateTimeZone('Europe/Berlin'));}
function gszSalesDate(string $v,string $what='Datum'):?string {$v=trim($v);if($v==='')return null;if(preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/',$v,$m))$v=sprintf('%04d-%02d-%02d',$m[3],$m[2],$m[1]);
 $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new InvalidArgumentException($what.' ungültig.');return $v;}

/* ---------- Hausverwaltungen / Interessenten ---------- */
function gszProspect(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT * FROM prospects WHERE id=?');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException('Eintrag nicht gefunden.');return $r;}
/** Angenommene Angebote machen den Interessenten zum Kunden. */
function gszProspectSync(PDO $pdo):void {try{$pdo->exec("UPDATE prospects p JOIN offers o ON o.id=p.offer_id SET p.status='kunde',p.customer_id=COALESCE(p.customer_id,o.customer_id),p.next_on=NULL WHERE o.status='angenommen' AND p.status<>'kunde'");}catch(Throwable $e){}}
function gszProspects(PDO $pdo,?string $status=null,string $q=''):array {
 gszProspectSync($pdo);$sql="SELECT p.*,(SELECT COUNT(*) FROM prospect_events e WHERE e.prospect_id=p.id) events FROM prospects p WHERE p.source NOT LIKE 'Schlüsseldienst%'";$a=[];
 if($status!==null&&$status!==''){if($status==='offen'){$sql.=" AND p.status NOT IN('kunde','kein_interesse')";}else{$sql.=' AND p.status=?';$a[]=$status;}}
 if(($q=trim($q))!==''){$sql.=' AND (p.name LIKE ? OR p.contact_name LIKE ? OR p.place LIKE ?)';array_push($a,"%$q%","%$q%","%$q%");}
 $sql.=" ORDER BY p.status IN('kunde','kein_interesse'),p.next_on IS NULL,p.next_on,p.units IS NULL,p.units DESC,p.name LIMIT 500";$s=$pdo->prepare($sql);$s->execute($a);return $s->fetchAll(PDO::FETCH_ASSOC);
}
function gszProspectCounts(PDO $pdo):array {$r=array_column($pdo->query('SELECT status,COUNT(*) n FROM prospects WHERE source NOT LIKE "Schlüsseldienst%" GROUP BY status')->fetchAll(PDO::FETCH_ASSOC),'n','status');return array_map('intval',array_merge(array_fill_keys(array_keys(GSZ_PROSPECT_STATUS),0),$r));}
function gszProspectSave(PDO $pdo,int $admin,array $in,?int $id=null):int {
 $name=gszLText($in['name']??'',190);if($name==='')throw new InvalidArgumentException('Name fehlt.');$email=gszLText($in['email']??'',190);if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('E-Mail-Adresse ungültig.');
 $kind=(string)($in['kind']??'hv');if(!isset(GSZ_PROSPECT_KIND[$kind]))$kind='hv';$units=trim((string)($in['units']??''));$units=$units===''?null:max(0,min(100000,(int)$units));
 $v=[$kind,$name,gszLText($in['contact_name']??'',190),gszLText($in['phone']??'',80),$email,gszLText($in['address']??'',255),gszLText($in['place']??'',120),$units,gszSalesDate((string)($in['next_on']??''),'Wiedervorlage'),gszLText($in['source']??'',120),gszLText($in['note']??'',5000)];
 if($id){gszProspect($pdo,$id);$pdo->prepare('UPDATE prospects SET kind=?,name=?,contact_name=?,phone=?,email=?,address=?,place=?,units=?,next_on=?,source=?,note=?,row_version=row_version+1 WHERE id=?')->execute([...$v,$id]);gszAudit($pdo,$admin,'prospect_saved',['id'=>$id]);return $id;}
 $q=$pdo->prepare('SELECT id FROM prospects WHERE name=? AND place=? LIMIT 1');$q->execute([$name,$v[6]]);if($q->fetchColumn())throw new InvalidArgumentException('„'.$name.'“ steht schon in der Liste.');
 $pdo->prepare('INSERT INTO prospects(kind,name,contact_name,phone,email,address,place,units,next_on,source,note) VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute($v);$id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'prospect_created',['id'=>$id]);return $id;
}
/** Einfügen aus Excel/Tabelle: je Zeile Name;Ansprechpartner;Telefon;E-Mail;Ort;Objekte (Tab, Semikolon oder Komma). Doppelte werden übersprungen. */
function gszProspectImport(PDO $pdo,int $admin,string $text):array {
 $ok=0;$skip=0;$err=[];$lines=preg_split('/\R/',trim($text))?:[];if(count($lines)>500)throw new InvalidArgumentException('Höchstens 500 Zeilen auf einmal.');
 foreach($lines as $i=>$line){$line=trim($line);if($line==='')continue;$sep=str_contains($line,"\t")?"\t":(str_contains($line,';')?';':',');$c=array_map('trim',str_getcsv($line,$sep,'"','\\'));
  if($i===0&&preg_match('/^(name|firma|hausverwaltung)$/i',$c[0]??''))continue;
  try{gszProspectSave($pdo,$admin,['name'=>$c[0]??'','contact_name'=>$c[1]??'','phone'=>$c[2]??'','email'=>$c[3]??'','place'=>$c[4]??'','units'=>preg_replace('/\D/','',$c[5]??''),'source'=>'Import']);$ok++;}
  catch(InvalidArgumentException $e){if(str_contains($e->getMessage(),'schon in der Liste'))$skip++;else $err[]='Zeile '.($i+1).': '.$e->getMessage();}}
 return ['added'=>$ok,'skipped'=>$skip,'errors'=>$err];
}
function gszProspectEvents(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT * FROM prospect_events WHERE prospect_id=? ORDER BY created_at DESC,id DESC LIMIT 100');$q->execute([$id]);return $q->fetchAll(PDO::FETCH_ASSOC);}
/** Kontakt festhalten: Anruf/Mail/Besuch/Notiz + nächste Wiedervorlage (leer = in 14 Tagen bei offenen Kontakten). Neu → kontaktiert. */
function gszProspectLog(PDO $pdo,int $admin,int $id,string $kind,string $text,?string $next=null,?string $status=null):void {
 if(!isset(GSZ_PROSPECT_EVENT[$kind]))throw new InvalidArgumentException('Art unbekannt.');$p=gszProspect($pdo,$id);$text=gszLText($text,1000);if($text===''&&$kind==='notiz'&&($status===null||$status===''))throw new InvalidArgumentException('Notiz ist leer.');
 if($status!==null&&$status!==''&&!isset(GSZ_PROSPECT_STATUS[$status]))throw new InvalidArgumentException('Status unbekannt.');
 $new=$status?:($p['status']==='neu'&&$kind!=='notiz'?'kontaktiert':$p['status']);$next=gszSalesDate((string)$next,'Wiedervorlage');
 if($next===null&&!in_array($new,['kunde','kein_interesse'],true)&&$kind!=='notiz')$next=gszSalesToday()->modify('+14 days')->format('Y-m-d');if(in_array($new,['kunde','kein_interesse'],true))$next=null;
 $pdo->beginTransaction();try{
  $pdo->prepare('INSERT INTO prospect_events(prospect_id,kind,text) VALUES(?,?,?)')->execute([$id,$kind,$text]);
  if($new!==$p['status'])$pdo->prepare("INSERT INTO prospect_events(prospect_id,kind,text) VALUES(?,'status',?)")->execute([$id,GSZ_PROSPECT_STATUS[$p['status']][0].' → '.GSZ_PROSPECT_STATUS[$new][0]]);
  $keep=$kind==='notiz'&&$next===null&&!in_array($new,['kunde','kein_interesse'],true);$lc=$kind!=='notiz'?',last_contact_on='.$pdo->quote(gszSalesToday()->format('Y-m-d')).'':'';
  if($keep)$pdo->prepare('UPDATE prospects SET status=?'.$lc.',row_version=row_version+1 WHERE id=?')->execute([$new,$id]);else $pdo->prepare('UPDATE prospects SET status=?,next_on=?'.$lc.',row_version=row_version+1 WHERE id=?')->execute([$new,$next,$id]);
  if($text==='')$pdo->prepare("DELETE FROM prospect_events WHERE prospect_id=? AND kind='notiz' AND text='' ")->execute([$id]);
  gszAudit($pdo,$admin,'prospect_logged',['id'=>$id,'kind'=>$kind,'status'=>$new]);$pdo->commit();
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function gszProspectDelete(PDO $pdo,int $admin,int $id):void {gszProspect($pdo,$id);$pdo->prepare('DELETE FROM prospects WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'prospect_deleted',['id'=>$id]);}
/** Mail-Vorlagen an Hausverwaltungen. */
function gszProspectMailText(PDO $pdo,array $p,string $kind):array {
 $co=gszSetting($pdo,'company');$ph=gszSetting($pdo,'company_phone');$own=gszSetting($pdo,'owner_name');$hi=$p['contact_name']!==''?'Guten Tag '.$p['contact_name'].",\n\n":"Sehr geehrte Damen und Herren,\n\n";
 $bye="\n\nMit freundlichen Grüßen\n".trim($own.($own!==''?"\n":'').$co).($ph!==''?"\nTel. ".$ph:'');
 return match($kind){
  'vorstellung'=>['Hausmeister- und Reinigungsservice für Ihre Objekte – '.$co,$hi."wir sind ein Gebäudeservice aus dem Kreis Gütersloh und betreuen Wohnanlagen für Hausverwaltungen: Treppenhausreinigung, Hausmeisterdienst, Außenanlagen, Winterdienst und Mülltonnen-Service – dazu Schließtechnik und 24/7-Schlüsselnotdienst für Ihre Mieter aus einer Hand.\n\nWas Verwaltungen bei uns schätzen:\n• ein fester Ansprechpartner, kurze Wege\n• lückenloser Nachweis: Monatsbericht mit Zeiten, Fotos und Streuprotokoll\n• Mieter melden Schäden per QR-Code im Treppenhaus – Sie sehen den Stand im Verwaltungs-Portal\n\nGern sehe ich mir ein oder zwei Ihrer Objekte unverbindlich an und mache Ihnen ein Festpreis-Angebot. Wann passt Ihnen ein kurzes Telefonat?".(gszSetting($pdo,'google_profile_url')!==''?"\n\nUnsere Bewertungen bei Google: ".gszSetting($pdo,'google_profile_url'):'').$bye],
  'nachfassen'=>['Kurze Nachfrage – Gebäudeservice für Ihre Objekte',$hi."ich hatte mich vor einiger Zeit bei Ihnen vorgestellt und wollte kurz nachfragen, ob für eines Ihrer Objekte gerade Bedarf besteht – etwa bei einem Dienstleisterwechsel, für den Winterdienst oder bei Mieterwechseln (Endreinigung, Zylindertausch, Übergabeprotokoll).\n\nEin Anruf oder eine kurze Antwort genügt, dann melde ich mich.".$bye],
  'gespraech'=>['Vielen Dank für das Gespräch',$hi."vielen Dank für das freundliche Gespräch. Wie besprochen erstelle ich Ihnen ein Angebot und melde mich in den nächsten Tagen. Wenn Sie vorab Unterlagen (Objektliste, Leistungsverzeichnis) haben, schicken Sie sie gern per Mail.".$bye],
  // Preise aus den Türöffnungs-Einstellungen (Endpreise inkl. MwSt.)
  'tueroeffnung'=>['Türöffnung und Schlosstausch für Ihre Vollstreckungstermine',$hi."wenn bei einem Vollstreckungstermin niemand öffnet, brauchen Sie jemanden, der pünktlich da ist und die Tür zügig aufbekommt. Genau das biete ich Ihnen für Ihren Bezirk an.\n\nIch bin ".($own!==''?$own.', ':'')."Inhaber von ".$co." hier im Kreis Gütersloh. Die Türöffnungen mache ich selbst, Sie haben also immer denselben Ansprechpartner.\n\nDas übernehme ich für Sie:\n• Türöffnung zum vereinbarten Termin, möglichst ohne Schäden\n• Austausch des Schließzylinders direkt vor Ort\n• Rechnung mit allen Angaben, die Sie für Ihre Akte brauchen\n\nMeine Preise tagsüber, inkl. MwSt. und Anfahrt bis ".(int)gszSetting($pdo,'lock_free_km')." km:\n• Türöffnung: ".moneyDisplay((int)gszSetting($pdo,'lock_price_day'))."\n• Anfahrt ohne Öffnung, etwa weil der Schuldner selbst öffnet oder der Termin kurzfristig ausfällt: pauschal ".moneyDisplay((int)gszSetting($pdo,'lock_callout_cents'))."\n\nKosten für einen neuen Zylinder oder eine weitere Anfahrt nenne ich Ihnen vorab.\n\nFalls Sie schon einen festen Betrieb haben, springe ich auch gern ein, wenn dieser verhindert ist.\n\nDarf ich mich in Ihrer nächsten Sprechstunde kurz vorstellen?".($ph!==''?' Sie erreichen mich unter '.$ph.'.':'').$bye],
  default=>throw new InvalidArgumentException('Vorlage unbekannt.')};
}
function gszProspectMailDraft(PDO $pdo,int $admin,int $id,string $kind):int {
 $p=gszProspect($pdo,$id);if($p['email']===''||!filter_var($p['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Keine E-Mail-Adresse hinterlegt.');[$s,$b]=gszProspectMailText($pdo,$p,$kind);
 require_once __DIR__.'/mail_service.php';$sig='';try{require_once __DIR__.'/config_loader.php';$sig=(string)(gszLoadConfig()['mail_signature']??'');}catch(Throwable $e){}
 $d=gszMailSaveDraft($pdo,['to_address'=>$p['email'],'subject'=>$s,'body'=>$b.($sig!==''?"\n\n".$sig:'')]);
 gszProspectLog($pdo,$admin,$id,'mail','Mail-Entwurf „'.GSZ_SALES_TEMPLATES[$kind].'“ erstellt',null,$kind==='gespraech'&&in_array($p['status'],['neu','kontaktiert'],true)?'gespraech':null);return $d;
}
/** Angebot aus dem Eintrag (leeres Angebot mit Kontaktdaten); Status → Angebot. */
function gszProspectOffer(PDO $pdo,int $admin,int $id):int {
 require_once __DIR__.'/offers.php';$p=gszProspect($pdo,$id);if($p['offer_id']){$o=gszOfferGet($pdo,(int)$p['offer_id']);if($o&&in_array($o['status'],['entwurf','versendet'],true))return (int)$o['id'];}
 $oid=gszOfferCreate($pdo,$admin);$pdo->prepare("UPDATE offers SET customer_kind='business',client_name=?,client_address=?,client_email=?,client_phone=?,object_address=?,customer_id=? WHERE id=?")
  ->execute([$p['name'],trim($p['address'].($p['address']!==''&&$p['place']!==''?"\n":'').$p['place']),$p['email'],$p['phone'],$p['place'],$p['customer_id'],$oid]);
 $pdo->prepare('UPDATE prospects SET offer_id=? WHERE id=?')->execute([$oid,$id]);gszProspectLog($pdo,$admin,$id,'notiz','Angebot angelegt',null,'angebot');return $oid;
}
/** Diese Woche dran: fällige Wiedervorlagen zuerst, dann noch nie kontaktierte (größte zuerst). */
function gszSalesWeek(PDO $pdo,int $limit=3,?DateTimeImmutable $today=null):array {
 if(!gszSalesReady($pdo))return [];$today??=gszSalesToday();gszProspectSync($pdo);
 $q=$pdo->prepare("SELECT * FROM prospects WHERE source NOT LIKE 'Schlüsseldienst%' AND status NOT IN('kunde','kein_interesse') AND ((next_on IS NOT NULL AND next_on<=?) OR (next_on IS NULL AND status='neu'))
  ORDER BY next_on IS NULL,next_on,units IS NULL,units DESC,id LIMIT ".max(1,min(10,$limit)));$q->execute([$today->modify('sunday this week')->format('Y-m-d')]);return $q->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------- Bewertungen Gebäudeservice ---------- */
/** Aktive Verträge, die seit ≥ 4 Wochen laufen und noch nicht um eine Bewertung gebeten wurden. */
function gszReviewDue(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszSalesReady($pdo))return [];$today??=gszSalesToday();
 $q=$pdo->prepare("SELECT c.*,cu.email cust_email,cu.phone cust_phone,p.contact_name,p.contact_phone,p.contact_email FROM property_contracts c LEFT JOIN customers cu ON cu.id=c.customer_id LEFT JOIN properties p ON p.id=c.property_id
  WHERE c.status='aktiv' AND c.starts_on IS NOT NULL AND c.starts_on<=? AND c.review_requested_at IS NULL AND c.review_skipped=0 ORDER BY c.starts_on LIMIT 50");$q->execute([$today->modify('-28 days')->format('Y-m-d')]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function gszReviewContact(array $c):array {$phone=trim((string)($c['contact_phone']??''))?:trim((string)($c['cust_phone']??''));$mail=trim((string)($c['cust_email']??''))?:trim((string)($c['contact_email']??''));$name=trim((string)($c['contact_name']??''))?:(string)$c['client_name'];return ['phone'=>$phone,'email'=>$mail,'name'=>$name];}
function gszReviewMark(PDO $pdo,int $admin,int $contract,bool $skip=false):void {$pdo->prepare($skip?'UPDATE property_contracts SET review_skipped=1 WHERE id=?':'UPDATE property_contracts SET review_requested_at=NOW() WHERE id=?')->execute([$contract]);gszAudit($pdo,$admin,$skip?'review_skipped':'review_requested',['contract'=>$contract]);}
function gszReviewMailDraft(PDO $pdo,int $admin,int $contract):int {
 $c=null;foreach(gszReviewDue($pdo,gszSalesToday()->modify('+10 years')) as $x)if((int)$x['id']===$contract)$c=$x;if(!$c)throw new RuntimeException('Vertrag nicht (mehr) in der Liste.');$k=gszReviewContact($c);
 if($k['email']===''||!filter_var($k['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Keine E-Mail-Adresse beim Kunden.');if(gszSetting($pdo,'review_url')==='')throw new InvalidArgumentException('Bitte zuerst den Google-Bewertungslink unter Anfragen → Einstellungen eintragen.');
 require_once __DIR__.'/mail_service.php';$d=gszMailSaveDraft($pdo,['to_address'=>$k['email'],'subject'=>'Ihre Meinung ist uns wichtig – '.gszSetting($pdo,'company'),'body'=>gszReviewText($pdo,$k['name'])]);gszReviewMark($pdo,$admin,$contract);return $d;
}

/* ---------- Preisanpassung ---------- */
/** Verträge für den Lauf: aktive Unternehmer-Verträge mit Preis (Klausel § Preisanpassung). Verbraucher nur mit Zustimmung – separat. */
function gszPriceCandidates(PDO $pdo):array {
 $rows=$pdo->query("SELECT c.*,cu.email cust_email FROM property_contracts c LEFT JOIN customers cu ON cu.id=c.customer_id WHERE c.status='aktiv' AND c.price_cents IS NOT NULL AND c.price_cents>0 ORDER BY c.client_name,c.object_name")->fetchAll(PDO::FETCH_ASSOC);
 return ['business'=>array_values(array_filter($rows,fn($c)=>$c['customer_kind']==='business')),'consumer'=>array_values(array_filter($rows,fn($c)=>$c['customer_kind']!=='business'))];
}
function gszPriceNew(int $old,int $bp):int {return (int)round($old*(10000+$bp)/10000);}
/** Lauf anlegen: Prozent (z. B. „3,5“), Stichtag ≥ 6 Wochen ab heute (Ankündigungsfrist laut Vertrag), Begründung. */
function gszPriceRunCreate(PDO $pdo,int $admin,string $percent,string $effective,string $reason,?array $contractIds=null,?DateTimeImmutable $today=null):int {
 $today??=gszSalesToday();$pc=str_replace(',','.',trim(str_replace('%','',$percent)));if(!is_numeric($pc))throw new InvalidArgumentException('Prozent ungültig.');$bp=(int)round((float)$pc*100);if($bp<=0||$bp>2500)throw new InvalidArgumentException('Erhöhung zwischen 0,01 und 25 %.');
 $eff=gszSalesDate($effective,'Stichtag');if($eff===null)throw new InvalidArgumentException('Stichtag fehlt.');if($eff<$today->modify('+42 days')->format('Y-m-d'))throw new InvalidArgumentException('Der Stichtag muss mindestens 6 Wochen in der Zukunft liegen (Ankündigungsfrist im Vertrag).');
 $reason=gszLText($reason,3000);if($reason==='')throw new InvalidArgumentException('Bitte die Begründung eintragen (z. B. gestiegener Mindestlohn / Tariflohn).');
 $c=gszPriceCandidates($pdo)['business'];if($contractIds!==null){$ids=array_map('intval',$contractIds);$c=array_values(array_filter($c,fn($x)=>in_array((int)$x['id'],$ids,true)));}if(!$c)throw new InvalidArgumentException('Keine passenden Verträge ausgewählt.');
 $open=(int)$pdo->query('SELECT COUNT(*) FROM price_runs WHERE applied_at IS NULL')->fetchColumn();if($open)throw new InvalidArgumentException('Es gibt noch einen offenen Preis-Lauf. Erst abwarten oder löschen.');
 $pdo->beginTransaction();try{$pdo->prepare('INSERT INTO price_runs(effective_on,percent_bp,reason) VALUES(?,?,?)')->execute([$eff,$bp,$reason]);$run=(int)$pdo->lastInsertId();
  $ins=$pdo->prepare('INSERT INTO price_changes(run_id,contract_id,old_cents,new_cents) VALUES(?,?,?,?)');foreach($c as $x)$ins->execute([$run,$x['id'],(int)$x['price_cents'],gszPriceNew((int)$x['price_cents'],$bp)]);
  gszAudit($pdo,$admin,'price_run_created',['run'=>$run,'contracts'=>count($c),'bp'=>$bp,'effective'=>$eff]);$pdo->commit();return $run;}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function gszPriceRun(PDO $pdo,?int $id=null):?array {$r=$id?$pdo->prepare('SELECT * FROM price_runs WHERE id=?'):$pdo->prepare('SELECT * FROM price_runs ORDER BY applied_at IS NULL DESC,id DESC LIMIT 1');$r->execute($id?[$id]:[]);$run=$r->fetch(PDO::FETCH_ASSOC);if(!$run)return null;
 $q=$pdo->prepare('SELECT pc.*,c.client_name,c.client_address,c.object_name,c.price_period,c.vat_mode,c.created_at contract_created,c.customer_id,cu.email cust_email FROM price_changes pc JOIN property_contracts c ON c.id=pc.contract_id LEFT JOIN customers cu ON cu.id=c.customer_id WHERE pc.run_id=? ORDER BY c.client_name,c.object_name');$q->execute([$run['id']]);$run['items']=$q->fetchAll(PDO::FETCH_ASSOC);return $run;}
function gszPriceRunDelete(PDO $pdo,int $admin,int $id):void {$r=gszPriceRun($pdo,$id);if(!$r||$r['applied_at'])throw new RuntimeException('Nur offene Läufe können gelöscht werden.');$pdo->prepare('DELETE FROM price_runs WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'price_run_deleted',['run'=>$id]);}
function gszPriceSkip(PDO $pdo,int $admin,int $changeId,bool $skip):void {$pdo->prepare('UPDATE price_changes SET skipped=? WHERE id=? AND applied_at IS NULL')->execute([$skip?1:0,$changeId]);gszAudit($pdo,$admin,'price_change_skip',['id'=>$changeId,'skip'=>$skip]);}
/** Brief (eine Seite je Vertrag). $items = Zeilen aus gszPriceRun. */
function gszPriceLetterPdf(PDO $pdo,array $run,array $items):string {
 require_once __DIR__.'/service_pdf.php';require_once __DIR__.'/contracts.php';$co=gszSetting($pdo,'company');$addr=gszSetting($pdo,'company_address');$ph=gszSetting($pdo,'company_phone');$mail=gszSetting($pdo,'company_email');$own=gszSetting($pdo,'owner_name');
 $eff=(new DateTimeImmutable($run['effective_on']))->format('d.m.Y');$pct=number_format($run['percent_bp']/100,2,',','');$per=['month'=>'pro Monat','year'=>'pro Jahr','visit'=>'je Einsatz'];$vat=['zzgl'=>'zzgl. USt','inkl'=>'inkl. USt','none'=>''];
 $p=gszPdfNew($co.' · Anpassung der Vergütung');foreach($items as $it){$p->AddPage();$p->SetFillColor(11,110,79);$p->Rect(0,0,210,10,'F');$p->SetY(16);
  $p->para(5,trim($co.' · '.str_replace("\n",' · ',$addr),' ·'),8,'L',[91,107,120]);$p->Ln(4);$p->para(5.5,(string)$it['client_name'],11);foreach(array_filter(explode("\n",(string)$it['client_address'])) as $l)$p->para(5.5,trim($l),11);
  $p->Ln(8);$p->para(5.5,gszSalesToday()->format('d.m.Y'),10,'R');$p->Ln(4);$p->para(7,'Anpassung der Vergütung zum '.$eff,14);
  $p->para(5.5,'Vertrag '.gszContractNo(['id'=>$it['contract_id'],'created_at'=>$it['contract_created']]).' · Objekt: '.$it['object_name'],10,'L',[91,107,120]);$p->Ln(4);
  $p->para(5.5,'Sehr geehrte Damen und Herren,',11);$p->Ln(2);
  $p->para(5.5,'gemäß der Vereinbarung zur Preisanpassung in unserem Vertrag passen wir die Vergütung zum '.$eff.' an. Grund: '.$run['reason'],11);$p->Ln(3);
  $p->para(6,'bisher: '.moneyDisplay((int)$it['old_cents']).' '.$per[$it['price_period']].' '.$vat[$it['vat_mode']],11);$p->para(6,'ab '.$eff.': '.moneyDisplay((int)$it['new_cents']).' '.$per[$it['price_period']].' '.$vat[$it['vat_mode']].' (+'.$pct.' %)',12);$p->Ln(3);
  $p->para(5.5,'Leistungsumfang und alle übrigen Vertragsbedingungen bleiben unverändert.'.($run['percent_bp']>500?' Da die Anpassung mehr als 5 % beträgt, können Sie den Vertrag zum '.$eff.' kündigen.':''),11);$p->Ln(3);
  $p->para(5.5,'Für Fragen bin ich gern für Sie da'.($ph!==''?': Tel. '.$ph:'').($mail!==''?', '.$mail:'').'.',11);$p->Ln(6);$p->para(5.5,'Mit freundlichen Grüßen',11);$p->Ln(8);$p->para(5.5,trim($own!==''?$own.', '.$co:$co),11);}
 return $p->Output('S');
}
/** Mail-Entwürfe mit Brief-PDF für alle Positionen mit E-Mail-Adresse (nicht übersprungen, noch ohne Entwurf). */
function gszPriceDrafts(PDO $pdo,int $admin,int $runId):array {
 require_once __DIR__.'/offers.php';$run=gszPriceRun($pdo,$runId);if(!$run||$run['applied_at'])throw new RuntimeException('Lauf nicht offen.');$n=0;$no=0;$eff=(new DateTimeImmutable($run['effective_on']))->format('d.m.Y');
 foreach($run['items'] as $it){if((int)$it['skipped']||$it['draft_id'])continue;$to=(string)$it['cust_email'];if($to===''||!filter_var($to,FILTER_VALIDATE_EMAIL)){$no++;continue;}
  $d=gszDocMailDraft($pdo,$to,'Anpassung der Vergütung zum '.$eff.' – '.$it['object_name'],"Sehr geehrte Damen und Herren,\n\nim Anhang erhalten Sie unser Schreiben zur Anpassung der Vergütung zum ".$eff." für das Objekt ".$it['object_name'].".\n\nMit freundlichen Grüßen\n".gszSetting($pdo,'company'),'Preisanpassung-'.$run['effective_on'].'-'.(int)$it['contract_id'].'.pdf',gszPriceLetterPdf($pdo,$run,[$it]));
  $pdo->prepare('UPDATE price_changes SET draft_id=?,sent_on='.$pdo->quote(gszSalesToday()->format('Y-m-d')).' WHERE id=?')->execute([$d,$it['id']]);$n++;}
 gszAudit($pdo,$admin,'price_drafts',['run'=>$runId,'drafts'=>$n]);return ['drafts'=>$n,'without_email'=>$no];
}
function gszPriceMarkSent(PDO $pdo,int $admin,int $changeId):void {$pdo->prepare('UPDATE price_changes SET sent_on='.$pdo->quote(gszSalesToday()->format('Y-m-d')).' WHERE id=? AND sent_on IS NULL')->execute([$changeId]);gszAudit($pdo,$admin,'price_letter_sent',['id'=>$changeId]);}
/** Am Stichtag: neue Preise in die Verträge (nur angekündigte, nicht übersprungene). Läuft über den Wecker. */
function gszPriceApply(PDO $pdo,?DateTimeImmutable $today=null):int {
 if(!gszSalesReady($pdo))return 0;$today??=gszSalesToday();$n=0;
 $runs=$pdo->prepare('SELECT id FROM price_runs WHERE applied_at IS NULL AND effective_on<=?');$runs->execute([$today->format('Y-m-d')]);
 foreach($runs->fetchAll(PDO::FETCH_COLUMN) as $rid){$pdo->beginTransaction();try{
  $q=$pdo->prepare('SELECT pc.*,c.price_cents cur FROM price_changes pc JOIN property_contracts c ON c.id=pc.contract_id WHERE pc.run_id=? AND pc.skipped=0 AND pc.sent_on IS NOT NULL AND pc.applied_at IS NULL FOR UPDATE');$q->execute([$rid]);
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $it){if((int)$it['cur']!==(int)$it['old_cents'])continue;
   $pdo->prepare("UPDATE property_contracts SET price_cents=?,notes=CONCAT(COALESCE(notes,''),IF(COALESCE(notes,'')='','','\n'),?),row_version=row_version+1 WHERE id=?")->execute([$it['new_cents'],'Preisanpassung zum '.$today->format('d.m.Y').': '.moneyDisplay((int)$it['old_cents']).' → '.moneyDisplay((int)$it['new_cents']),$it['contract_id']]);
   $pdo->prepare('UPDATE price_changes SET applied_at=NOW() WHERE id=?')->execute([$it['id']]);$n++;}
  $pdo->prepare('UPDATE price_runs SET applied_at=NOW() WHERE id=?')->execute([$rid]);gszAudit($pdo,null,'price_run_applied',['run'=>$rid,'contracts'=>$n]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}}
 return $n;
}

/* ---------- Empfehlungen ---------- */
function gszReferralAdd(PDO $pdo,int $admin,array $in):int {
 $cust=(int)($in['referrer_customer_id']??0);$name=gszLText($in['referrer_name']??'',190);if($cust){$q=$pdo->prepare('SELECT name,phone FROM customers WHERE id=?');$q->execute([$cust]);$c=$q->fetch(PDO::FETCH_ASSOC);if(!$c)throw new InvalidArgumentException('Kunde nicht gefunden.');if($name==='')$name=(string)$c['name'];}
 if($name==='')throw new InvalidArgumentException('Wer hat empfohlen?');$lead=(int)($in['lead_id']??0)?:null;$referred=gszLText($in['referred_name']??'',190);
 if($lead){$l=gszLead($pdo,$lead);if(!$l)throw new InvalidArgumentException('Anfrage nicht gefunden.');if($referred==='')$referred=trim((string)($l['company']?:$l['name']));}
 $pdo->prepare('INSERT INTO referrals(referrer_name,referrer_phone,referrer_customer_id,referred_name,lead_id,note) VALUES(?,?,?,?,?,?)')->execute([$name,gszLText($in['referrer_phone']??($c['phone']??''),80),$cust?:null,$referred,$lead,gszLText($in['note']??'',500)]);
 $id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'referral_added',['id'=>$id]);return $id;
}
function gszReferralThank(PDO $pdo,int $admin,int $id,string $kind):void {$pdo->prepare('UPDATE referrals SET thanked_on='.$pdo->quote(gszSalesToday()->format('Y-m-d')).',thanks_kind=? WHERE id=?')->execute([gszLText($kind,60)?:'Danke gesagt',$id]);gszAudit($pdo,$admin,'referral_thanked',['id'=>$id]);}
function gszReferralDelete(PDO $pdo,int $admin,int $id):void {$pdo->prepare('DELETE FROM referrals WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'referral_deleted',['id'=>$id]);}
function gszReferrals(PDO $pdo):array {return $pdo->query('SELECT r.*,l.status lead_status FROM referrals r LEFT JOIN leads l ON l.id=r.lead_id ORDER BY r.thanked_on IS NOT NULL,r.created_at DESC LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);}
/** Anfragen „über Empfehlung“, bei denen noch nicht steht, wer empfohlen hat. */
function gszReferralOpenLeads(PDO $pdo):array {return $pdo->query("SELECT l.id,l.name,l.company,l.created_at FROM leads l LEFT JOIN referrals r ON r.lead_id=l.id WHERE l.source='empfehlung' AND r.id IS NULL AND COALESCE(l.note,'')<>'".GSZ_LEAD_DELETED."' ORDER BY l.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);}
/** Wer hat am meisten gebracht (für das Dankeschön zum Jahresende). */
function gszReferrerRanking(PDO $pdo):array {return $pdo->query('SELECT referrer_name,COUNT(*) n,MAX(created_at) last FROM referrals GROUP BY referrer_name ORDER BY n DESC,last DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);}

/* ---------- Hinweise für „Heute“ ---------- */
function gszSalesAttention(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszSalesReady($pdo))return [];$today??=gszSalesToday();$o=[];
 $w=gszSalesWeek($pdo,3,$today);if($w)$o[]=['vertrieb.php','Vertrieb diese Woche: '.implode(', ',array_map(fn($p)=>$p['name'],$w))];
 $k=$pdo->prepare("SELECT name FROM prospects WHERE source LIKE 'Schlüsseldienst%' AND status NOT IN('kunde','kein_interesse') AND next_on<=? ORDER BY next_on,id LIMIT 3");$k->execute([$today->format('Y-m-d')]);if($n=$k->fetchAll(PDO::FETCH_COLUMN))$o[]=['vertrieb.php?tab=schluesseldienst','Schlüsseldienst nachfassen: '.implode(', ',$n)];
 $r=gszReviewDue($pdo,$today);if($r)$o[]=['vertrieb.php?tab=bewertungen',count($r)===1?'Bewertung erbitten: '.$r[0]['client_name'].' (Vertrag läuft seit 4 Wochen)':count($r).' Kunden um eine Bewertung bitten'];
 $n=(int)$pdo->query('SELECT COUNT(*) FROM referrals WHERE thanked_on IS NULL')->fetchColumn();if($n)$o[]=['vertrieb.php?tab=empfehlungen',$n===1?'1 Empfehlung – Danke sagen':$n.' Empfehlungen – Danke sagen'];
 $m=count(gszReferralOpenLeads($pdo));if($m)$o[]=['vertrieb.php?tab=empfehlungen',$m===1?'1 Anfrage über Empfehlung – wer hat empfohlen?':$m.' Anfragen über Empfehlung – wer hat empfohlen?'];
 $run=$pdo->query('SELECT r.id,r.effective_on,(SELECT COUNT(*) FROM price_changes c WHERE c.run_id=r.id AND c.skipped=0 AND c.sent_on IS NULL) open FROM price_runs r WHERE r.applied_at IS NULL ORDER BY r.id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
 if($run&&(int)$run['open'])$o[]=['vertrieb.php?tab=preise','Preisanpassung zum '.(new DateTimeImmutable($run['effective_on']))->format('d.m.Y').': '.$run['open'].' Schreiben noch nicht verschickt'];
 return $o;
}
