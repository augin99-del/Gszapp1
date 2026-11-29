<?php
declare(strict_types=1);
/**
 * Schema 500: Schließanlagen-Service für Hausverwaltungen.
 * - Je Objekt eine Anlage (Standard: BKS) mit Anlagen-Nr. und wer die Sicherungskarte hat.
 * - Zylinder (Tür, Wohnung, Typ, Maße A/I) und Schlüsselgruppen; Schließplan = welcher Schlüssel schließt welchen Zylinder.
 * - Nachbestellung nur mit Auftrag der Berechtigten (HV/Eigentümer) und geprüfter Sicherungskarte → Bestellschein für den Fachhandel.
 * - Mieterwechsel-Paket: Angebot (Endreinigung, Zylindertausch, Übergabe) + Aufgaben + Übergabeprotokoll.
 * Bestellwege einzelner Hersteller werden nicht behauptet – der Bestellschein enthält die üblichen Angaben, der Händler prüft.
 */
require_once __DIR__.'/offers.php';
const GSZ_CYL_TYPES=['doppel'=>'Doppelzylinder','halb'=>'Halbzylinder','knauf'=>'Knaufzylinder','vorhang'=>'Vorhangschloss','briefkasten'=>'Briefkastenschloss','sonstiges'=>'Sonstiges'];
const GSZ_CARD_HOLDER=['hv'=>'Hausverwaltung','eigentuemer'=>'Eigentümer','wir'=>'bei uns hinterlegt','unbekannt'=>'unbekannt'];
const GSZ_LOCK_ORDER_STATUS=['entwurf'=>['Entwurf','wait'],'bestellt'=>['Bestellt','part'],'geliefert'=>['Geliefert','part'],'uebergeben'=>['Übergeben','ok'],'storniert'=>['Storniert','wait']];

function gszLockSystemsReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='500_schliessanlagen'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszLsText(array $in,string $k,int $max,bool $req=false,string $label=''):string {$v=gszLText($in[$k]??'',$max);if($req&&$v==='')throw new InvalidArgumentException(($label?:$k).' fehlt.');return $v;}
function gszLsSize(array $in,string $k):?int {$v=trim((string)($in[$k]??''));if($v==='')return null;if(!ctype_digit($v)||(int)$v<10||(int)$v>150)throw new InvalidArgumentException('Maße A/I bitte in mm (10–150).');return (int)$v;}
function gszLockSystem(PDO $pdo,int $property):?array {$q=$pdo->prepare('SELECT s.*,p.name property_name,p.address property_address,c.name customer_name,c.email customer_email,p.customer_id FROM lock_systems s JOIN properties p ON p.id=s.property_id LEFT JOIN customers c ON c.id=p.customer_id WHERE s.property_id=?');$q->execute([$property]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
function gszLockSystemById(PDO $pdo,int $id):?array {$q=$pdo->prepare('SELECT property_id FROM lock_systems WHERE id=?');$q->execute([$id]);$p=$q->fetchColumn();return $p?gszLockSystem($pdo,(int)$p):null;}
/** Anlage anlegen/ändern. */
function gszLockSystemSave(PDO $pdo,int $admin,int $property,array $in):int {
 $q=$pdo->prepare('SELECT COUNT(*) FROM properties WHERE id=?');$q->execute([$property]);if(!(int)$q->fetchColumn())throw new RuntimeException('Objekt nicht gefunden.');
 $holder=isset(GSZ_CARD_HOLDER[$in['card_holder']??''])?(string)$in['card_holder']:'unbekannt';$man=gszLsText($in,'manufacturer',60);if($man==='')$man='BKS';
 $pdo->prepare('INSERT INTO lock_systems(property_id,manufacturer,system_name,system_no,card_holder,card_note,notes) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE manufacturer=VALUES(manufacturer),system_name=VALUES(system_name),system_no=VALUES(system_no),card_holder=VALUES(card_holder),card_note=VALUES(card_note),notes=VALUES(notes),row_version=row_version+1')
  ->execute([$property,$man,gszLsText($in,'system_name',120),gszLsText($in,'system_no',80),$holder,gszLsText($in,'card_note',190),gszLsText($in,'notes',2000)]);
 $s=gszLockSystem($pdo,$property);gszAudit($pdo,$admin,'lock_system_saved',['property'=>$property]);return (int)$s['id'];
}
function gszLockCylinders(PDO $pdo,int $system):array {$q=$pdo->prepare('SELECT * FROM lock_cylinders WHERE system_id=? AND active=1 ORDER BY sort_order,id');$q->execute([$system]);return $q->fetchAll(PDO::FETCH_ASSOC);}
function gszLockKeys(PDO $pdo,int $system):array {$q=$pdo->prepare('SELECT * FROM lock_keys WHERE system_id=? AND active=1 ORDER BY sort_order,id');$q->execute([$system]);$k=$q->fetchAll(PDO::FETCH_ASSOC);
 $a=$pdo->prepare('SELECT a.key_id,a.cylinder_id FROM lock_key_access a JOIN lock_keys k ON k.id=a.key_id WHERE k.system_id=?');$a->execute([$system]);$m=[];foreach($a->fetchAll(PDO::FETCH_ASSOC) as $r)$m[(int)$r['key_id']][(int)$r['cylinder_id']]=true;
 foreach($k as &$x)$x['opens']=$m[(int)$x['id']]??[];unset($x);return $k;}
function gszLockCylinderSave(PDO $pdo,int $admin,int $system,array $in,int $id=0):int {
 $type=isset(GSZ_CYL_TYPES[$in['cyl_type']??''])?(string)$in['cyl_type']:'doppel';$d=[gszLsText($in,'pos_no',20),gszLsText($in,'door',120,true,'Tür'),gszLsText($in,'unit_label',60),$type,gszLsSize($in,'size_a'),gszLsSize($in,'size_i'),gszLsText($in,'notes',500)];
 if($id){$q=$pdo->prepare('UPDATE lock_cylinders SET pos_no=?,door=?,unit_label=?,cyl_type=?,size_a=?,size_i=?,notes=? WHERE id=? AND system_id=?');$q->execute([...$d,$id,$system]);if(!$q->rowCount()){$c=$pdo->prepare('SELECT COUNT(*) FROM lock_cylinders WHERE id=? AND system_id=?');$c->execute([$id,$system]);if(!(int)$c->fetchColumn())throw new RuntimeException('Zylinder nicht gefunden.');}}
 else{$n=(int)$pdo->query('SELECT COUNT(*) FROM lock_cylinders WHERE system_id='.(int)$system)->fetchColumn();$pdo->prepare('INSERT INTO lock_cylinders(system_id,pos_no,door,unit_label,cyl_type,size_a,size_i,notes,sort_order) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$system,...$d,$n+1]);$id=(int)$pdo->lastInsertId();if($d[0]==='')$pdo->prepare('UPDATE lock_cylinders SET pos_no=? WHERE id=?')->execute(['Z'.($n+1),$id]);}
 gszAudit($pdo,$admin,'lock_cylinder_saved',['system'=>$system,'cylinder'=>$id]);return $id;
}
function gszLockKeySave(PDO $pdo,int $admin,int $system,array $in,int $id=0):int {
 $d=[gszLsText($in,'key_no',30,true,'Schlüssel-Nr.'),gszLsText($in,'label',120),max(1,min(500,(int)($in['quantity']??1))),gszLsText($in,'notes',500)];
 $dup=$pdo->prepare('SELECT COUNT(*) FROM lock_keys WHERE system_id=? AND key_no=? AND active=1 AND id<>?');$dup->execute([$system,$d[0],$id]);if((int)$dup->fetchColumn())throw new RuntimeException('Schlüssel-Nr. '.$d[0].' gibt es in dieser Anlage schon.');
 if($id){$q=$pdo->prepare('UPDATE lock_keys SET key_no=?,label=?,quantity=?,notes=? WHERE id=? AND system_id=?');$q->execute([...$d,$id,$system]);}
 else{$n=(int)$pdo->query('SELECT COUNT(*) FROM lock_keys WHERE system_id='.(int)$system)->fetchColumn();$pdo->prepare('INSERT INTO lock_keys(system_id,key_no,label,quantity,notes,sort_order) VALUES(?,?,?,?,?,?)')->execute([$system,...$d,$n+1]);$id=(int)$pdo->lastInsertId();}
 gszAudit($pdo,$admin,'lock_key_saved',['system'=>$system,'key'=>$id]);return $id;
}
function gszLockRemove(PDO $pdo,int $admin,int $system,string $what,int $id):void {$t=$what==='cylinder'?'lock_cylinders':'lock_keys';$q=$pdo->prepare("UPDATE $t SET active=0 WHERE id=? AND system_id=?");$q->execute([$id,$system]);if(!$q->rowCount())throw new RuntimeException('Nicht gefunden.');gszAudit($pdo,$admin,'lock_'.$what.'_removed',['id'=>$id]);}
/** Schließplan speichern: access[key_id][] = cylinder_id. Nur Einträge dieser Anlage. */
function gszLockMatrixSave(PDO $pdo,int $admin,int $system,array $access):int {
 $cyl=array_flip(array_map('intval',array_column(gszLockCylinders($pdo,$system),'id')));$keys=array_column(gszLockKeys($pdo,$system),'id');$n=0;
 $pdo->beginTransaction();try{foreach($keys as $k){$pdo->prepare('DELETE FROM lock_key_access WHERE key_id=?')->execute([(int)$k]);foreach((array)($access[$k]??[]) as $c)if(isset($cyl[(int)$c])){$pdo->prepare('INSERT IGNORE INTO lock_key_access(key_id,cylinder_id) VALUES(?,?)')->execute([(int)$k,(int)$c]);$n++;}}$pdo->commit();}
 catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}gszAudit($pdo,$admin,'lock_matrix_saved',['system'=>$system,'cells'=>$n]);return $n;
}
/** Nachbestellung anlegen: Schlüssel und/oder Zylinder; Berechtigung + Sicherungskarte sind Pflicht. */
function gszLockOrderCreate(PDO $pdo,int $admin,int $system,array $in,string $reason='nachbestellung',?int $offer=null):int {
 $s=gszLockSystemById($pdo,$system);if(!$s)throw new RuntimeException('Anlage nicht gefunden.');$items=[];
 $keys=array_column(gszLockKeys($pdo,$system),null,'id');$cyls=array_column(gszLockCylinders($pdo,$system),null,'id');
 foreach((array)($in['key_qty']??[]) as $kid=>$qty){$qty=(int)$qty;if($qty>0&&isset($keys[(int)$kid]))$items[]=['type'=>'key','id'=>(int)$kid,'qty'=>min(50,$qty),'label'=>'Schlüssel '.$keys[(int)$kid]['key_no'].($keys[(int)$kid]['label']!==''?' ('.$keys[(int)$kid]['label'].')':'')];}
 foreach((array)($in['cyl_qty']??[]) as $cid=>$qty){$qty=(int)$qty;if($qty>0&&isset($cyls[(int)$cid])){$c=$cyls[(int)$cid];$items[]=['type'=>'cylinder','id'=>(int)$cid,'qty'=>min(20,$qty),'label'=>(GSZ_CYL_TYPES[$c['cyl_type']]??'Zylinder').' '.$c['pos_no'].' – '.$c['door'].($c['size_a']||$c['size_i']?' ('.($c['size_a']??'?').'/'.($c['size_i']??'?').' mm)':'')];}}
 if(!$items)throw new InvalidArgumentException('Bitte mindestens einen Schlüssel oder Zylinder mit Anzahl wählen.');
 $by=gszLsText($in,'ordered_by',190,true,'Auftraggeber (wer hat die Nachbestellung beauftragt)');if(empty($in['card_checked']))throw new RuntimeException('Bitte bestätigen, dass die Sicherungskarte bzw. die Berechtigung geprüft wurde.');
 $pdo->prepare('INSERT INTO lock_orders(system_id,reason,items_json,ordered_by,order_ref,card_checked,dealer,note,offer_id) VALUES(?,?,?,?,?,1,?,?,?)')
  ->execute([$system,$reason,json_encode($items,JSON_UNESCAPED_UNICODE),$by,gszLsText($in,'order_ref',120),gszLsText($in,'dealer',190)?:gszSetting($pdo,'lock_dealer'),gszLsText($in,'note',1000),$offer]);
 $id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'lock_order_created',['order'=>$id,'system'=>$system,'items'=>count($items)]);return $id;
}
function gszLockOrder(PDO $pdo,int $id):?array {$q=$pdo->prepare('SELECT * FROM lock_orders WHERE id=?');$q->execute([$id]);$o=$q->fetch(PDO::FETCH_ASSOC);if($o)$o['items']=json_decode((string)$o['items_json'],true)?:[];return $o?:null;}
function gszLockOrders(PDO $pdo,?int $system=null,bool $openOnly=false):array {$q=$pdo->prepare('SELECT o.*,p.name property_name,p.id property_id FROM lock_orders o JOIN lock_systems s ON s.id=o.system_id JOIN properties p ON p.id=s.property_id WHERE 1=1'.($system?' AND o.system_id='.(int)$system:'').($openOnly?" AND o.status IN('entwurf','bestellt','geliefert')":'').' ORDER BY o.created_at DESC,o.id DESC LIMIT 300');$q->execute();return array_map(function($o){$o['items']=json_decode((string)$o['items_json'],true)?:[];return $o;},$q->fetchAll(PDO::FETCH_ASSOC));}
function gszLockOrderStatus(PDO $pdo,int $admin,int $id,string $to,array $in=[]):void {
 $o=gszLockOrder($pdo,$id);if(!$o)throw new RuntimeException('Bestellung nicht gefunden.');$flow=['entwurf'=>['bestellt','storniert'],'bestellt'=>['geliefert','storniert'],'geliefert'=>['uebergeben'],'uebergeben'=>[],'storniert'=>[]];
 if(!in_array($to,$flow[$o['status']]??[],true))throw new RuntimeException('Dieser Schritt ist jetzt nicht möglich.');$today=date('Y-m-d');
 if($to==='uebergeben'){$h=gszLsText($in,'handed_to',190,true,'Übergeben an');$pdo->prepare("UPDATE lock_orders SET status='uebergeben',handed_on=?,handed_to=? WHERE id=?")->execute([$today,$h,$id]);
  foreach($o['items'] as $i)if($i['type']==='key')$pdo->prepare('UPDATE lock_keys SET quantity=quantity+? WHERE id=?')->execute([(int)$i['qty'],(int)$i['id']]);}
 else $pdo->prepare('UPDATE lock_orders SET status=?,ordered_on=IF(?=\'bestellt\',?,ordered_on),delivered_on=IF(?=\'geliefert\',?,delivered_on) WHERE id=?')->execute([$to,$to,$today,$to,$today,$id]);
 gszAudit($pdo,$admin,'lock_order_status',['order'=>$id,'to'=>$to]);
}
function gszLockOrderAttention(PDO $pdo):array {if(!gszLockSystemsReady($pdo))return [];$o=[];foreach(gszLockOrders($pdo,null,true) as $x){$age=(int)floor((time()-strtotime((string)($x['ordered_on']??$x['created_at'])))/86400);
 if($x['status']==='entwurf'&&$age>=1)$o[]=['schliessanlage.php?objekt='.(int)$x['property_id'].'#bestellungen','Nachbestellung '.$x['property_name'].' noch nicht beim Händler bestellt'];
 elseif($x['status']==='bestellt'&&$age>=14)$o[]=['schliessanlage.php?objekt='.(int)$x['property_id'].'#bestellungen','Nachbestellung '.$x['property_name'].' seit '.$age.' Tagen offen – beim Händler nachfragen'];
 elseif($x['status']==='geliefert')$o[]=['schliessanlage.php?objekt='.(int)$x['property_id'].'#bestellungen','Nachbestellung '.$x['property_name'].' ist da – übergeben'];}return $o;}

/* ---------- PDFs ---------- */
function gszLockHead(GszServicePdf $p,PDO $pdo,string $title,array $s):void {$grey=[100,106,112];$p->para(5,gszSetting($pdo,'company').' · '.str_replace("\n",' · ',gszSetting($pdo,'company_address')).' · Tel. '.gszSetting($pdo,'company_phone'),8,'L',$grey);$p->Ln(5);$p->para(8,$title,16);
 $p->para(5,$s['property_name'].($s['property_address']!==''?' · '.$s['property_address']:''),10,'L',$grey);$p->para(5,'Anlage: '.$s['manufacturer'].($s['system_name']!==''?' '.$s['system_name']:'').($s['system_no']!==''?' · Anlagen-Nr. '.$s['system_no']:' · Anlagen-Nr. fehlt').' · Sicherungskarte: '.(GSZ_CARD_HOLDER[$s['card_holder']]??'').($s['card_note']!==''?' ('.$s['card_note'].')':''),9,'L',$grey);$p->Ln(3);}
/** Schließplan als Matrix (Schlüssel × Zylinder), querformatig. */
function gszLockPlanPdf(PDO $pdo,array $s):string {
 require_once __DIR__.'/service_pdf.php';$cyl=gszLockCylinders($pdo,(int)$s['id']);$keys=gszLockKeys($pdo,(int)$s['id']);
 $p=gszPdfNew(gszSetting($pdo,'company').' · Schließplan · '.$s['property_name']);$p->AddPage('L');gszLockHead($p,$pdo,'Schließplan',$s);
 $w0=52;$cw=$cyl?min(18,(297-36-$w0-16)/count($cyl)):18;$p->SetFont('DejaVu','',7.5);$p->SetFillColor(234,244,232);$p->Cell($w0,14,'Schlüssel',1,0,'L',true);
 foreach($cyl as $c){$x=$p->GetX();$y=$p->GetY();$p->MultiCell($cw,3.5,$p->safe(mb_strimwidth($c['pos_no']."\n".$c['door'],0,40,'…')),1,'C',true);$p->SetXY($x+$cw,$y);}$p->Cell(16,14,'Anzahl',1,1,'C',true);
 foreach($keys as $k){if($p->GetY()>185){$p->AddPage('L');}$p->SetFont('DejaVu','',8);$p->Cell($w0,7,$p->safe(mb_strimwidth($k['key_no'].($k['label']!==''?' · '.$k['label']:''),0,38,'…')),1,0);foreach($cyl as $c)$p->Cell($cw,7,isset($k['opens'][(int)$c['id']])?'X':'',1,0,'C');$p->Cell(16,7,(string)(int)$k['quantity'],1,1,'C');}
 $p->Ln(4);$p->SetFont('DejaVu','',8);foreach($cyl as $c){$p->Cell(0,4.5,$p->safe($c['pos_no'].': '.$c['door'].($c['unit_label']!==''?' ('.$c['unit_label'].')':'').' · '.(GSZ_CYL_TYPES[$c['cyl_type']]??'').($c['size_a']||$c['size_i']?' · A/I '.($c['size_a']??'?').'/'.($c['size_i']??'?').' mm':'')),0,1);if($p->GetY()>195)$p->AddPage('L');}
 $p->Ln(2);$p->para(4.5,'Vertraulich – nur für Berechtigte. Stand '.date('d.m.Y').'.',8,'L',[100,106,112]);return $p->Output('S');
}
/** Bestellschein für den Fachhandel. */
function gszLockOrderPdf(PDO $pdo,array $s,array $o):string {
 require_once __DIR__.'/service_pdf.php';$p=gszPdfNew(gszSetting($pdo,'company').' · Bestellung');$p->AddPage();gszLockHead($p,$pdo,'Bestellung Nachschlüssel / Zylinder',$s);$grey=[100,106,112];
 $p->para(5,'Bestell-Nr. NB-'.(int)$o['id'].' · '.date('d.m.Y').($o['dealer']!==''?' · an: '.$o['dealer']:''),10);$p->Ln(2);
 $p->SetFillColor(234,244,232);$p->SetFont('DejaVu','',9);$p->Cell(18,7,'Anzahl',0,0,'L',true);$p->Cell(156,7,'Artikel',0,1,'L',true);
 foreach($o['items'] as $i){$p->SetFont('DejaVu','',10);$p->Cell(18,7,(string)(int)$i['qty'].'×','B',0);$p->Cell(156,7,$p->safe((string)$i['label']),'B',1);}
 $p->Ln(4);$p->para(5,'Auftrag/Berechtigung: '.$o['ordered_by'].($o['order_ref']!==''?' · Zeichen: '.$o['order_ref']:''),10);$p->para(5,'Sicherungskarte bzw. Berechtigung geprüft: ja',10);if($o['note']!=='')$p->para(5,'Hinweis: '.$o['note'],10);
 $p->Ln(4);$p->para(4.5,'Bitte Lieferung an '.gszSetting($pdo,'company').'. Bei fehlenden Angaben (z. B. Anlagen-Nr., Profil) bitte vor Fertigung Rückruf unter '.gszSetting($pdo,'company_phone').'.',9,'L',$grey);
 $p->Ln(14);$y=$p->GetY();$p->SetDrawColor(150,150,150);$p->Line(18,$y,98,$y);$p->SetXY(18,$y+1);$p->SetFont('DejaVu','',8.5);$p->Cell(80,4,$p->safe('Ort, Datum, Unterschrift Besteller'),0,0);return $p->Output('S');
}
/** Wohnungsübergabe-Protokoll (für Mieterwechsel), zum Ausfüllen vor Ort. */
function gszHandoverPdf(PDO $pdo,array $s,string $unit,string $day,string $kind='Auszug'):string {
 require_once __DIR__.'/service_pdf.php';$p=gszPdfNew(gszSetting($pdo,'company').' · Übergabeprotokoll');$p->AddPage();$grey=[100,106,112];
 $p->para(5,gszSetting($pdo,'company').' · '.str_replace("\n",' · ',gszSetting($pdo,'company_address')),8,'L',$grey);$p->Ln(5);$p->para(8,'Wohnungsübergabe – '.$kind,16);
 $p->para(5,$s['property_name'].($s['property_address']!==''?' · '.$s['property_address']:'').' · Wohnung: '.$unit.' · Datum: '.($day!==''?(new DateTimeImmutable($day))->format('d.m.Y'):'________'),10);$p->Ln(4);
 $line=function(string $l)use($p){$p->SetFont('DejaVu','',10);$p->Cell(70,8,$p->safe($l),'B',0);$p->Cell(104,8,'','B',1);};
 $p->para(6,'Zählerstände',12);foreach(['Strom (Zähler-Nr. / Stand)','Wasser kalt','Wasser warm','Heizung / Wärmemengenzähler','Gas'] as $l)$line($l);$p->Ln(3);
 $p->para(6,'Schlüssel',12);$keys=array_filter(gszLockKeys($pdo,(int)$s['id']),fn($k)=>$unit===''||stripos($k['label'].' '.$k['key_no'],$unit)!==false);foreach(array_slice($keys,0,6) as $k)$line('Schlüssel '.$k['key_no'].($k['label']!==''?' ('.$k['label'].')':'').' – Anzahl');foreach(['Haustür / Wohnungstür','Briefkasten','Keller / Sonstiges'] as $l)$line($l);$p->Ln(3);
 $p->para(6,'Zustand / Mängel',12);for($i=0;$i<6;$i++)$line($i===0?'Räume, Wände, Böden':'');$p->Ln(3);
 $p->para(6,'Zylindertausch',12);$line('Alter Zylinder ausgebaut / neuer Zylinder Nr.');$p->Ln(10);
 $y=$p->GetY();$p->SetDrawColor(150,150,150);foreach([[18,'Mieter/in'],[112,'Vermieter / Hausverwaltung / Beauftragte']] as [$x,$w]){$p->Line($x,$y,$x+80,$y);$p->SetXY($x,$y+1);$p->SetFont('DejaVu','',8);$p->Cell(80,4,$p->safe('Unterschrift '.$w),0,0);}
 return $p->Output('S');
}
/** Mieterwechsel-Paket: Angebot an die HV (Endreinigung, Zylindertausch, Übergabe) + optional Aufgaben im Kalender. */
function gszMoveOutCreate(PDO $pdo,int $admin,int $property,array $in):array {
 $s=gszLockSystem($pdo,$property);$unit=gszLsText($in,'unit',60,true,'Wohnung');$day=trim((string)($in['day']??''));if($day!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))throw new InvalidArgumentException('Datum ungültig.');
 $parts=array_values(array_intersect((array)($in['parts']??[]),['cleaning','cylinder','handover']));if(!$parts)throw new InvalidArgumentException('Bitte mindestens eine Leistung wählen.');
 $price=fn(string $k)=>($v=gszSetting($pdo,'mw_price_'.$k))!==''&&ctype_digit($v)?(int)$v:null;
 $labels=['cleaning'=>'Endreinigung Wohnung '.$unit.' (besenrein bzw. nach Absprache)','cylinder'=>'Zylindertausch Wohnungstür '.$unit.' inkl. neuem Zylinder ('.($s['manufacturer']??'BKS').')','handover'=>'Wohnungsübergabe '.$unit.' mit Protokoll (Zählerstände, Schlüssel, Zustand)'];
 $offer=gszOfferCreate($pdo,$admin,null,$property);$items=array_map(fn($k)=>['t'=>$labels[$k],'p'=>$price($k==='cylinder'?'cylinder':($k==='cleaning'?'cleaning':'handover')),'per'=>'once'],$parts);
 $o=gszOfferGet($pdo,$offer);$pdo->prepare('UPDATE offers SET items_json=?,intro=?,starts_on=? WHERE id=?')->execute([json_encode($items,JSON_UNESCAPED_UNICODE),'gerne übernehmen wir den Mieterwechsel in der Wohnung '.$unit.' aus einer Hand:',$day?:null,$offer]);
 $tasks=0;if($day!==''&&!empty($in['tasks'])){$ins=$pdo->prepare("INSERT INTO tasks(property_id,title,due_date,priority,notes) VALUES(?,?,?,'normal',?)");foreach($parts as $k){$ins->execute([$property,['cleaning'=>'Endreinigung','cylinder'=>'Zylindertausch','handover'=>'Wohnungsübergabe'][$k].' '.$unit,$day,'Mieterwechsel – Angebot '.gszOfferNo($o)]);$tasks++;}}
 gszAudit($pdo,$admin,'move_out_created',['property'=>$property,'offer'=>$offer,'tasks'=>$tasks]);return ['offer'=>$offer,'tasks'=>$tasks];
}
/** Angebotsvorlage „Rundum-Paket“ für Hausverwaltungen (Preise trägst du ein). */
const GSZ_RUNDUM_ITEMS=[['Treppenhausreinigung (Stufen, Podeste, Geländer, Fensterbänke)','month'],['Hausmeisterservice: wöchentlicher Kontrollgang, Kleinreparaturen, Leuchtmittel','month'],['Außenanlagenpflege: Rasen, Hecken, Beete (saisonal)','month'],['Winterdienst 1.11.–31.3.: Räumen und Streuen bis 06:00 Uhr mit Streuprotokoll','month'],['Mülltonnenservice: Tonnen raus und rein nach Abfuhrkalender','month'],['Schließanlagen-Service: Schließplan, Nachbestellungen, Zylindertausch bei Mieterwechsel','visit'],['24/7-Notdienst für Mieter: Türöffnung zum Festpreis','visit'],['Monatlicher Leistungsnachweis mit Fotos, Mängelmeldung per QR-Code für Mieter','month']];
function gszOfferRundum(PDO $pdo,int $admin,?int $property=null):int {
 $id=gszOfferCreate($pdo,$admin,null,$property);$items=array_map(fn($x)=>['t'=>$x[0],'p'=>null,'per'=>$x[1]],GSZ_RUNDUM_ITEMS);
 $pdo->prepare('UPDATE offers SET items_json=?,intro=? WHERE id=?')->execute([json_encode($items,JSON_UNESCAPED_UNICODE),'gerne betreuen wir Ihr Objekt rundum aus einer Hand – mit einem festen Ansprechpartner, dokumentierter Arbeit und Notdienst für Ihre Mieter rund um die Uhr. Leistungen, die Sie nicht benötigen, streichen wir einfach.',$id]);
 gszAudit($pdo,$admin,'offer_rundum',['offer'=>$id]);return $id;
}
