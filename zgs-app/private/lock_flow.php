<?php
declare(strict_types=1);
/**
 * Schema 490: Türöffnung vom Anruf bis zur Quittung.
 * 1. Anruf: Ort + Art → Tarif nach Uhrzeit/Wochenende/NRW-Feiertag (Preise wie auf der Website) + Anfahrt außerhalb des Freiradius.
 * 2. Vor Ort: Name, Anschrift, Berechtigung geprüft, Preis bestätigt und unterschrieben – VOR Arbeitsbeginn.
 * 3. Abschluss: Betrag, Zahlart → Quittung (PDF, Link für WhatsApp/Mail), Bewertungsbitte, Nachfassen nur mit Einwilligung.
 */
require_once __DIR__.'/lock_jobs.php';require_once __DIR__.'/leads.php';
const GSZ_LOCK_TIERS=['day'=>'werktags tagsüber (Mo–Fr 6–18 Uhr)','evening'=>'abends (Mo–Fr 18–22 Uhr)','night'=>'nachts (22–6 Uhr)','weekend'=>'Wochenende / Feiertag'];
const GSZ_LOCK_AUTH=['ausweis'=>'Personalausweis mit dieser Anschrift','mietvertrag'=>'Mietvertrag / Meldebescheinigung','vermieter'=>'Vermieter/Hausverwaltung bestätigt','nachbar'=>'Nachbar bestätigt, Ausweis danach gezeigt','sonstiges'=>'Sonstiges (Notiz)'];
const GSZ_LOCK_FLOW_STATUS=['angenommen'=>['Angenommen','part'],'vor_ort'=>['Preis bestätigt','wait'],'erledigt'=>['Erledigt','ok']];

function gszLockFlowReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='490_tueroeffnung'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszLockTz():DateTimeZone {return new DateTimeZone('Europe/Berlin');}
/** Ostersonntag (Gauß/Meeus, ohne calendar-Erweiterung). */
function gszEaster(int $y):DateTimeImmutable {$a=$y%19;$b=intdiv($y,100);$c=$y%100;$d=intdiv($b,4);$e=$b%4;$f=intdiv($b+8,25);$g=intdiv($b-$f+1,3);$h=(19*$a+$b-$d-$g+15)%30;$i=intdiv($c,4);$k=$c%4;$l=(32+2*$e+2*$i-$h-$k)%7;$m=intdiv($a+11*$h+22*$l,451);$mo=intdiv($h+$l-7*$m+114,31);$da=(($h+$l-7*$m+114)%31)+1;return new DateTimeImmutable(sprintf('%04d-%02d-%02d',$y,$mo,$da),gszLockTz());}
/** Gesetzliche Feiertage NRW. */
function gszNrwHolidays(int $y):array {$e=gszEaster($y);$f=fn(int $d)=>$e->modify(($d>=0?'+':'').$d.' days')->format('Y-m-d');
 return [$y.'-01-01'=>'Neujahr',$f(-2)=>'Karfreitag',$f(1)=>'Ostermontag',$y.'-05-01'=>'Tag der Arbeit',$f(39)=>'Christi Himmelfahrt',$f(50)=>'Pfingstmontag',$f(60)=>'Fronleichnam',$y.'-10-03'=>'Tag der Deutschen Einheit',$y.'-11-01'=>'Allerheiligen',$y.'-12-25'=>'1. Weihnachtstag',$y.'-12-26'=>'2. Weihnachtstag'];}
function gszIsNrwHoliday(DateTimeImmutable $d):?string {return gszNrwHolidays((int)$d->format('Y'))[$d->format('Y-m-d')]??null;}
/** Tarif zum Zeitpunkt: Wochenende/Feiertag > Nacht > Abend > Tag (wie auf der Website). */
function gszLockTier(DateTimeImmutable $t):string {
 $t=$t->setTimezone(gszLockTz());$h=(int)$t->format('G');$dow=(int)$t->format('N');
 if($dow>=6||gszIsNrwHoliday($t))return 'weekend';if($h>=22||$h<6)return 'night';if($h>=18)return 'evening';return 'day';
}
function gszLockPrice(PDO $pdo,string $tier):int {return max(0,(int)gszSetting($pdo,'lock_price_'.$tier));}
/** Entfernungen ab Gütersloh: „Ort:km“ je Zeile. */
function gszLockDistances(PDO $pdo):array {$o=[];foreach(preg_split('/\r?\n|;/',gszSetting($pdo,'lock_distances'))?:[] as $l)if(preg_match('/^\s*([^:]{2,60}):\s*(\d{1,3})\s*$/u',$l,$m))$o[trim($m[1])]=(int)$m[2];return $o;}
function gszLockKmFor(PDO $pdo,string $place):?int {$d=gszLockDistances($pdo);foreach($d as $k=>$v)if(mb_strtolower($k)===mb_strtolower(trim($place)))return $v;return null;}
/** Anfahrt außerhalb des Freiradius, auf 5 € aufgerundet. */
function gszLockTravel(PDO $pdo,?int $km):int {if($km===null)return 0;$free=max(0,(int)gszSetting($pdo,'lock_free_km'));$per=max(0,(int)gszSetting($pdo,'lock_km_cents'));$over=max(0,$km-$free);if(!$over||!$per)return 0;return (int)(ceil($over*$per/500)*500);}
/** Preis für das Telefon. */
function gszLockQuote(PDO $pdo,string $place,string $kind,?int $km=null,?DateTimeImmutable $at=null):array {
 $at??=new DateTimeImmutable('now',gszLockTz());$tier=gszLockTier($at);$base=gszLockPrice($pdo,$tier);$km??=gszLockKmFor($pdo,$place);$travel=gszLockTravel($pdo,$km);
 $hol=gszIsNrwHoliday($at->setTimezone(gszLockTz()));$total=$base+$travel;$isOpen=in_array($kind,['zugefallen'],true);
 $say=($isOpen?'Türöffnung ':(GSZ_LOCK_KINDS[$kind]??'Einsatz').': ').'ab '.gszEuro($base).' ('.($hol?'Feiertag '.$hol:GSZ_LOCK_TIERS[$tier]).')'.($travel?' plus Anfahrt '.gszEuro($travel).' ('.$km.' km ab Gütersloh) = ab '.gszEuro($total):($km===null?' – Entfernung bitte prüfen':' – Anfahrt inklusive')).'. Material wie ein neuer Zylinder nur nach Ihrer Zustimmung. Bezahlt wird, wenn die Tür offen ist.';
 return ['tier'=>$tier,'tier_label'=>$hol?'Feiertag ('.$hol.')':GSZ_LOCK_TIERS[$tier],'base'=>$base,'km'=>$km,'travel'=>$travel,'total'=>$total,'say'=>$say,'exact'=>$isOpen];
}
function gszLockFlowText(array $in,string $k,int $max):string {return gszLText($in[$k]??'',$max);}
/** 1. Anruf angenommen. */
function gszLockAccept(PDO $pdo,int $admin,array $in,?DateTimeImmutable $at=null):int {
 $at=($at??new DateTimeImmutable('now',gszLockTz()))->setTimezone(gszLockTz());$place=gszLockFlowText($in,'place',120);if($place==='')throw new RuntimeException('Bitte den Ort angeben.');
 $kind=(string)($in['kind']??'zugefallen');if(!isset(GSZ_LOCK_KINDS[$kind]))throw new RuntimeException('Art ungültig.');$ch=(string)($in['channel']??'telefon');if(!isset(GSZ_LOCK_CHANNELS[$ch]))$ch='telefon';
 $kmRaw=trim((string)($in['km']??''));$km=$kmRaw===''?null:max(0,min(300,(int)$kmRaw));$q=gszLockQuote($pdo,$place,$kind,$km,$at);
 $pdo->prepare("INSERT INTO lock_jobs(job_date,job_time,place,kind,amount_cents,payment,channel,customer,phone,note,status,tier,quoted_cents,travel_km) VALUES(?,?,?,?,0,'offen',?,?,?,?,'angenommen',?,?,?)")
  ->execute([$at->format('Y-m-d'),$at->format('H:i:00'),$place,$kind,$ch,gszLockFlowText($in,'customer',190),gszLockFlowText($in,'phone',80),gszLockFlowText($in,'note',1000),$q['tier'],$q['total'],$q['km']]);
 $id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'lock_accepted',['id'=>$id,'quoted'=>$q['total']]);return $id;
}
function gszLockSignatureDir():string {$dir=__DIR__.'/uploads/lock_signatures';if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Ablage für Unterschriften fehlt.');return realpath($dir)?:throw new RuntimeException('Ablage für Unterschriften fehlt.');}
function gszLockSignaturePath(?string $name):?string {if(!$name||!preg_match('/^[a-f0-9]{32}\.png$/D',$name))return null;$p=gszLockSignatureDir().'/'.$name;return is_file($p)&&!is_link($p)?$p:null;}
/** Unterschrift aus dem Canvas (data:image/png;base64,…), geprüft: echtes PNG, ≤ 300 KB, nicht leer. */
function gszLockStoreSignature(string $data):string {
 if(!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#D',$data,$m))throw new RuntimeException('Bitte unterschreiben lassen.');$bin=base64_decode($m[1],true);
 if($bin===false||strlen($bin)<200||strlen($bin)>300*1024||!str_starts_with($bin,"\x89PNG\r\n\x1a\n"))throw new RuntimeException('Unterschrift nicht lesbar – bitte nochmal.');
 $sz=@getimagesizefromstring($bin);if(!$sz||$sz[2]!==IMAGETYPE_PNG||$sz[0]<50||$sz[1]<30||$sz[0]>3000||$sz[1]>2000)throw new RuntimeException('Unterschrift nicht lesbar – bitte nochmal.');
 $name=bin2hex(random_bytes(16)).'.png';$path=gszLockSignatureDir().'/'.$name;if(file_put_contents($path,$bin,LOCK_EX)!==strlen($bin))throw new RuntimeException('Unterschrift konnte nicht gespeichert werden.');@chmod($path,0600);return $name;
}
/** 2. Vor Ort: Berechtigung + Preis bestätigt + Unterschrift, BEVOR gearbeitet wird. */
function gszLockConfirm(PDO $pdo,int $admin,int $id,array $in):void {
 $j=gszLockJob($pdo,$id);if(!$j)throw new RuntimeException('Einsatz nicht gefunden.');if($j['status']!=='angenommen')throw new RuntimeException('Der Preis ist schon bestätigt.');
 $name=gszLockFlowText($in,'customer',190);if(mb_strlen($name)<2)throw new RuntimeException('Bitte den Namen des Kunden eintragen.');$addr=gszLockFlowText($in,'address',255);if(mb_strlen($addr)<5)throw new RuntimeException('Bitte die Anschrift der Tür eintragen.');
 $auth=(string)($in['authorized_by']??'');if(!isset(GSZ_LOCK_AUTH[$auth]))throw new RuntimeException('Bitte angeben, wie die Berechtigung geprüft wurde.');$note=gszLockFlowText($in,'auth_note',190);if($auth==='sonstiges'&&$note==='')throw new RuntimeException('Bitte kurz notieren, wie die Berechtigung geprüft wurde.');
 if(empty($in['price_ok']))throw new RuntimeException('Bitte bestätigen lassen, dass der Kunde mit dem Preis einverstanden ist.');
 $agreed=gszEuroCents((string)($in['agreed']??''));if($agreed<=0)throw new RuntimeException('Bitte den vereinbarten Preis eintragen.');
 $email=trim((string)($in['customer_email']??''));if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('E-Mail-Adresse ungültig.');
 $sig=gszLockStoreSignature((string)($in['signature']??''));
 try{$pdo->prepare("UPDATE lock_jobs SET status='vor_ort',customer=?,phone=IF(?='',phone,?),customer_email=?,address=?,authorized_by=?,auth_note=?,agreed_cents=?,signature_name=?,signed_at=UTC_TIMESTAMP(),row_version=row_version+1 WHERE id=? AND status='angenommen'")
  ->execute([$name,gszLockFlowText($in,'phone',80),gszLockFlowText($in,'phone',80),$email,$addr,$auth,$note,$agreed,$sig,$id]);}
 catch(Throwable $e){if($p=gszLockSignaturePath($sig))@unlink($p);throw $e;}
 gszAudit($pdo,$admin,'lock_price_signed',['id'=>$id,'agreed'=>$agreed]);
}
/** 3. Abschluss: Betrag, Zahlart, Quittungs-Link, optional Nachfassen in 7 Tagen (nur mit Einwilligung). */
function gszLockFinish(PDO $pdo,int $admin,int $id,array $in,?DateTimeImmutable $now=null):void {
 $j=gszLockJob($pdo,$id);if(!$j)throw new RuntimeException('Einsatz nicht gefunden.');if($j['status']!=='vor_ort')throw new RuntimeException('Zuerst den Preis vor Ort bestätigen und unterschreiben lassen.');
 $now??=new DateTimeImmutable('now',gszLockTz());$amount=gszEuroCents((string)($in['amount']??''));if($amount<=0)throw new RuntimeException('Bitte den Betrag eintragen.');
 $pay=(string)($in['payment']??'bar');if(!isset(GSZ_LOCK_PAYMENTS[$pay]))throw new RuntimeException('Zahlart ungültig.');
 $extra=gszLockFlowText($in,'extra_note',300);if($amount>(int)$j['agreed_cents']&&$extra==='')throw new RuntimeException('Der Betrag liegt über dem vereinbarten Preis – bitte notieren, welches Material der Kunde zusätzlich freigegeben hat.');
 // bestehende Speicherlogik (u. a. „Rechnung offen“ in der Merkliste) wiederverwenden
 gszLockSave($pdo,$admin,['job_date'=>$j['job_date'],'job_time'=>substr((string)$j['job_time'],0,5),'place'=>$j['place'],'kind'=>$j['kind'],'amount'=>number_format($amount/100,2,',',''),'payment'=>$pay,'channel'=>$j['channel'],'customer'=>$j['customer'],'phone'=>$j['phone'],'note'=>trim($j['note'].($extra!==''?' · Zusatz: '.$extra:''),' ·')],$id);
 $consent=!empty($in['followup_consent']);
 $pdo->prepare("UPDATE lock_jobs SET status='erledigt',finished_at=UTC_TIMESTAMP(),receipt_token=COALESCE(receipt_token,?),followup_consent=?,followup_on=?,row_version=row_version+1 WHERE id=?")
  ->execute([bin2hex(random_bytes(16)),$consent?1:0,$consent?$now->modify('+7 days')->format('Y-m-d'):null,$id]);
 gszAudit($pdo,$admin,'lock_finished',['id'=>$id,'amount'=>$amount,'followup'=>$consent]);
}
function gszLockByToken(PDO $pdo,string $t):?array {if(!preg_match('/^[a-f0-9]{32}$/D',$t))return null;$q=$pdo->prepare("SELECT * FROM lock_jobs WHERE receipt_token=? AND status='erledigt' AND finished_at>UTC_TIMESTAMP()-INTERVAL 90 DAY");$q->execute([$t]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
function gszLockReceiptUrl(PDO $pdo,array $j):string {return rtrim(gszSetting($pdo,'zentrale_url'),'/').'/quittung.php?t='.$j['receipt_token'];}
/** WhatsApp-Nachricht mit Quittungs-Link und Bewertungsbitte. */
function gszLockWhatsApp(PDO $pdo,array $j):?string {
 $n=gszWaNumber((string)$j['phone']);if($n==='')return null;$first=trim(explode(' ',trim((string)$j['customer']))[0]??'');
 $txt='Hallo'.($first!==''?' '.$first:'').', vielen Dank für Ihr Vertrauen! Ihre Quittung über '.gszEuro((int)$j['amount_cents']).': '.gszLockReceiptUrl($pdo,$j);
 $rev=gszSetting($pdo,'review_url');if($rev!=='')$txt.="\n\nWenn alles gut geklappt hat, freue ich mich sehr über eine kurze Google-Bewertung: ".$rev;
 return 'https://wa.me/'.$n.'?text='.rawurlencode($txt."\n\n".gszSetting($pdo,'owner_name').' · '.gszSetting($pdo,'company'));
}
/** Quittung (Kleinbetragsrechnung): Firma, Datum, Leistung, Betrag, Steuerhinweis, Berechtigung, Unterschrift. */
function gszLockReceiptPdf(PDO $pdo,array $j):string {
 require_once __DIR__.'/service_pdf.php';$co=gszSetting($pdo,'company');$grey=[100,106,112];$tz=gszLockTz();$p=gszPdfNew($co.' · Quittung');$p->AddPage();
 $p->para(5,$co.' · '.str_replace("\n",' · ',gszSetting($pdo,'company_address')).' · Tel. '.gszSetting($pdo,'company_phone'),8,'L',$grey);$tax=gszSetting($pdo,'company_taxid');if($tax!=='')$p->para(4.5,$tax,8,'L',$grey);$p->Ln(6);
 $p->para(9,'Quittung',18);$no='S-'.substr((string)$j['job_date'],0,4).'-'.str_pad((string)$j['id'],4,'0',STR_PAD_LEFT);$p->para(5,'Nr. '.$no.' · '.(new DateTimeImmutable($j['job_date']))->format('d.m.Y').($j['job_time']?' · '.substr((string)$j['job_time'],0,5).' Uhr':''),10,'L',$grey);$p->Ln(4);
 $p->para(5,'Kunde',8,'L',$grey);$p->para(5.5,(string)$j['customer'],11);if($j['address']!=='')$p->para(5,(string)$j['address'],10);$p->Ln(3);
 $p->para(5,'Leistung',8,'L',$grey);$p->para(5.5,(GSZ_LOCK_KINDS[$j['kind']]??'Schlüsseldienst').' – '.$j['place'].($j['tier']!==''?' · Tarif '.(GSZ_LOCK_TIERS[$j['tier']]??$j['tier']):''),11);if($j['note']!=='')$p->para(5,(string)$j['note'],9,'L',$grey);$p->Ln(3);
 if($j['agreed_cents']!==null)$p->para(5,'Vor Arbeitsbeginn vereinbart und unterschrieben: '.gszEuro((int)$j['agreed_cents']).($j['travel_km']!==null?' (inkl. Anfahrt, '.(int)$j['travel_km'].' km ab Gütersloh)':''),10);
 $p->Ln(2);$p->SetFont('DejaVu','',16);$p->Cell(110,10,$p->safe('Betrag'),0,0);$p->Cell(64,10,$p->safe(gszEuro((int)$j['amount_cents'])),0,1,'R');
 $vat=gszSetting($pdo,'contract_vat');$a=(int)$j['amount_cents'];$p->para(5,$vat==='none'?'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet.':'Im Betrag sind 19 % Umsatzsteuer enthalten ('.gszEuro((int)round($a-$a/1.19)).').',9,'L',$grey);
 $p->para(5,'Zahlart: '.(GSZ_LOCK_PAYMENTS[$j['payment']]??$j['payment']).($j['payment']==='bar'||$j['payment']==='karte'?' – Betrag dankend erhalten.':''),10);$p->Ln(3);
 if($j['authorized_by']!=='')$p->para(5,'Berechtigung geprüft: '.(GSZ_LOCK_AUTH[$j['authorized_by']]??$j['authorized_by']).($j['auth_note']!==''?' – '.$j['auth_note']:''),9,'L',$grey);
 if($path=gszLockSignaturePath($j['signature_name']??null)){if($p->GetY()>230)$p->AddPage();$p->Ln(4);$y=$p->GetY();$p->Image($path,18,$y,60,0,'PNG');$p->SetY($y+26);$p->SetDrawColor(150,150,150);$p->Line(18,$p->GetY(),98,$p->GetY());$p->SetFont('DejaVu','',8);$p->SetTextColor(...$grey);$p->Cell(80,5,$p->safe('Preis bestätigt am '.($j['signed_at']?(new DateTimeImmutable($j['signed_at'].' UTC'))->setTimezone($tz)->format('d.m.Y, H:i').' Uhr':'').' – '.$j['customer']),0,1);$p->SetTextColor(0,0,0);}
 $p->Ln(6);$p->para(5,'Vielen Dank für Ihr Vertrauen! '.gszSetting($pdo,'owner_name').' · '.$co,10);
 return $p->Output('S');
}
/** Nachfassen „Sicherheits-Check“ (nur mit Einwilligung) – fällige Hinweise. */
function gszLockFollowups(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszLockFlowReady($pdo))return [];$today??=new DateTimeImmutable('today',gszLockTz());$q=$pdo->prepare("SELECT * FROM lock_jobs WHERE status='erledigt' AND followup_consent=1 AND followup_done=0 AND followup_on<=? ORDER BY followup_on LIMIT 10");$q->execute([$today->format('Y-m-d')]);
 return array_map(fn($j)=>['tuer.php?id='.(int)$j['id'],'Sicherheits-Check anbieten: '.($j['customer']?:'Kunde').' ('.$j['place'].', Türöffnung am '.(new DateTimeImmutable($j['job_date']))->format('d.m.').')'],$q->fetchAll(PDO::FETCH_ASSOC));
}
function gszLockFollowupText(PDO $pdo,array $j):?string {$n=gszWaNumber((string)$j['phone']);if($n==='')return null;$first=trim(explode(' ',trim((string)$j['customer']))[0]??'');
 return 'https://wa.me/'.$n.'?text='.rawurlencode('Hallo'.($first!==''?' '.$first:'').', hier ist '.gszSetting($pdo,'owner_name').' vom Schlüsseldienst – wie vereinbart melde ich mich wegen Ihrer Tür. Eine zugefallene Tür ist oft ein Zeichen für einen alten Zylinder. Gern schaue ich mir Ihre Tür kostenlos an und mache Ihnen ein Angebot für einen Sicherheitszylinder mit Ziehschutz. Passt Ihnen ein Termin diese Woche?');}
function gszLockFollowupDone(PDO $pdo,int $admin,int $id):void {$pdo->prepare('UPDATE lock_jobs SET followup_done=1 WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'lock_followup_done',['id'=>$id]);}
/** Offene Einsätze (angenommen/vor Ort) – Hinweis, wenn älter als 6 Stunden. */
function gszLockOpen(PDO $pdo):array {if(!gszLockFlowReady($pdo))return [];return $pdo->query("SELECT * FROM lock_jobs WHERE status IN('angenommen','vor_ort') ORDER BY job_date DESC,job_time DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);}
function gszLockAttention(PDO $pdo):array {$o=[];$tz=gszLockTz();foreach(gszLockOpen($pdo) as $j){$t=new DateTimeImmutable($j['job_date'].' '.($j['job_time']?:'00:00:00'),$tz);if($t<new DateTimeImmutable('-6 hours',$tz))$o[]=['tuer.php?id='.(int)$j['id'],'Türöffnung '.$j['place'].' vom '.$t->format('d.m., H:i').' noch nicht abgeschlossen'];}return array_merge($o,gszLockFollowups($pdo));}
/** Einstellungen. */
function gszLockSettingsSave(PDO $pdo,int $admin,array $in):void {
 foreach(['day','evening','night','weekend'] as $t)if(isset($in['price_'.$t]))gszSettingSet($pdo,'lock_price_'.$t,(string)gszEuroCents((string)$in['price_'.$t]));
 if(isset($in['free_km']))gszSettingSet($pdo,'lock_free_km',(string)max(0,min(100,(int)$in['free_km'])));if(isset($in['km_price']))gszSettingSet($pdo,'lock_km_cents',(string)min(2000,gszEuroCents((string)$in['km_price'])));
 if(isset($in['callout']))gszSettingSet($pdo,'lock_callout_cents',(string)gszEuroCents((string)$in['callout']));
 if(isset($in['distances'])){$lines=[];foreach(preg_split('/\r?\n/',(string)$in['distances'])?:[] as $l)if(preg_match('/^\s*([^:]{2,60}):\s*(\d{1,3})\s*$/u',$l,$m))$lines[]=trim($m[1]).':'.(int)$m[2];gszSettingSet($pdo,'lock_distances',implode("\n",array_slice($lines,0,80)));}
 gszAudit($pdo,$admin,'lock_settings_saved',[]);
}
