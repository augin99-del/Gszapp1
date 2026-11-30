<?php
declare(strict_types=1);
/**
 * Paket 7 – Firma & Risiko (Schema 530): Fristen-Center mit Dokument und Erinnerung, AV-Vertrag (Art. 28 DSGVO) je Kunde,
 * Statusseite (Wecker, Mail, Push, Sicherung, Speicher, Datenbank) mit Push bei Ausfall.
 * Vorlagen und Intervalle sind übliche Praxis/Annahmen – im Formular änderbar. Keine Zugangsdaten, keine Policen-PDFs mit Bankdaten nötig.
 */
require_once __DIR__.'/leads.php';require_once __DIR__.'/money.php';
const GSZ_DL_CATEGORY=['versicherung'=>'Versicherung','fahrzeug'=>'Fahrzeug','leasing'=>'Leasing','pruefung'=>'Prüfung','gewerbe'=>'Gewerbe & Kammer','steuer'=>'Steuer & Abgaben','vertrag'=>'Vertrag','sonstiges'=>'Sonstiges'];
/** Schnellvorlagen: [Kategorie, Titel, Wiederholung in Monaten, Erinnerung Tage vorher, Hinweis]. Intervalle = übliche Praxis, bitte prüfen. */
const GSZ_DL_PRESETS=[
 'haftpflicht'=>['versicherung','Betriebshaftpflicht (inkl. Schlüsselverlust)',12,60,'Deckung für Schlüsselverlust und Tätigkeitsschäden prüfen; Kündigungsfrist meist 3 Monate'],
 'kfz'=>['versicherung','Kfz-Versicherung',12,45,'Wechsel meist zum 30.11. möglich'],
 'inhalt'=>['versicherung','Inhalts-/Geräteversicherung',12,60,''],
 'hu'=>['fahrzeug','Hauptuntersuchung (TÜV)',24,30,'Bei Nutzfahrzeugen über 3,5 t jährlich'],
 'service'=>['fahrzeug','Inspektion / Service',12,21,''],
 'leasing'=>['leasing','Leasing-Ende',0,90,'Rückgabe oder Verlängerung rechtzeitig klären'],
 'elektro'=>['pruefung','Prüfung ortsveränderlicher Elektrogeräte (DGUV V3)',12,30,'Intervall laut Gefährdungsbeurteilung, häufig 6–24 Monate'],
 'leitern'=>['pruefung','Prüfung Leitern und Tritte',12,30,'Sichtprüfung durch befähigte Person, mindestens jährlich üblich'],
 'loescher'=>['pruefung','Feuerlöscher-Prüfung',24,30,''],
 'erstehilfe'=>['pruefung','Erste-Hilfe-Kasten (Ablaufdaten)',12,30,''],
 'bg'=>['gewerbe','Berufsgenossenschaft: Lohnnachweis',12,30,'Digitaler Lohnnachweis meist bis 16. Februar'],
 'hwk'=>['gewerbe','Handwerkskammer-Beitrag',12,30,''],
];
function gszCompanyReady(PDO $pdo):bool {try{return (bool)$pdo->query("SELECT COUNT(*) FROM app_migrations WHERE version='530_firma'")->fetchColumn();}catch(Throwable $e){return false;}}
function gszCoToday():DateTimeImmutable {return new DateTimeImmutable('today',new DateTimeZone('Europe/Berlin'));}
function gszCoDate(string $v,string $what='Datum'):string {$v=trim($v);if(preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/',$v,$m))$v=sprintf('%04d-%02d-%02d',$m[3],$m[2],$m[1]);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new InvalidArgumentException($what.' ungültig.');return $v;}
function gszDlFileDir():string {return __DIR__.'/uploads/deadline_files';}

/* ---------- Fristen ---------- */
function gszDeadline(PDO $pdo,int $id):array {$q=$pdo->prepare('SELECT * FROM company_deadlines WHERE id=?');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException('Frist nicht gefunden.');return $r;}
function gszDeadlines(PDO $pdo,bool $active=true):array {return $pdo->query('SELECT * FROM company_deadlines WHERE active='.($active?1:0).' ORDER BY due_on,title LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);}
/** Stand: over (abgelaufen) | due (im Erinnerungsfenster) | ok. */
function gszDeadlineState(array $d,?DateTimeImmutable $today=null):string {$today??=gszCoToday();$t=$today->format('Y-m-d');if($d['due_on']<$t)return 'over';return $d['due_on']<=$today->modify('+'.(int)$d['remind_days'].' days')->format('Y-m-d')?'due':'ok';}
function gszDeadlineSave(PDO $pdo,int $admin,array $in,?int $id=null):int {
 $cat=(string)($in['category']??'sonstiges');if(!isset(GSZ_DL_CATEGORY[$cat]))$cat='sonstiges';$title=gszLText($in['title']??'',190);if($title==='')throw new InvalidArgumentException('Bezeichnung fehlt.');
 $due=gszCoDate((string)($in['due_on']??''),'Fällig am');$rep=max(0,min(120,(int)($in['repeat_months']??0)));$rem=max(0,min(365,(int)($in['remind_days']??30)));
 $amt=trim((string)($in['amount']??''));$amt=$amt===''?null:financeCents(str_replace(['€',' '],'',$amt),'de');if($amt!==null&&$amt<0)throw new InvalidArgumentException('Betrag ungültig.');
 $v=[$cat,$title,gszLText($in['provider']??'',190),gszLText($in['ref_no']??'',120),$due,$rep,$rem,$amt,gszLText($in['note']??'',5000)];
 if($id){gszDeadline($pdo,$id);$pdo->prepare('UPDATE company_deadlines SET category=?,title=?,provider=?,ref_no=?,due_on=?,repeat_months=?,remind_days=?,amount_cents=?,note=?,row_version=row_version+1 WHERE id=?')->execute([...$v,$id]);gszAudit($pdo,$admin,'deadline_saved',['id'=>$id]);return $id;}
 $pdo->prepare('INSERT INTO company_deadlines(category,title,provider,ref_no,due_on,repeat_months,remind_days,amount_cents,note) VALUES(?,?,?,?,?,?,?,?,?)')->execute($v);$id=(int)$pdo->lastInsertId();gszAudit($pdo,$admin,'deadline_created',['id'=>$id]);return $id;
}
/** Erledigt: wiederkehrende Fristen rücken um das Intervall weiter (ab dem alten Fälligkeitsdatum), einmalige werden archiviert. */
function gszDeadlineDone(PDO $pdo,int $admin,int $id,?string $nextDue=null):?string {
 $d=gszDeadline($pdo,$id);$next=$nextDue!==null&&trim($nextDue)!==''?gszCoDate($nextDue,'Nächste Fälligkeit'):null;
 if($next===null&&(int)$d['repeat_months']>0){$n=new DateTimeImmutable($d['due_on']);$t=gszCoToday();do{$n=$n->modify('+'.(int)$d['repeat_months'].' months');}while($n<$t);$next=$n->format('Y-m-d');}
 if($next!==null)$pdo->prepare('UPDATE company_deadlines SET due_on=?,last_done_on='.$pdo->quote(gszCoToday()->format('Y-m-d')).',row_version=row_version+1 WHERE id=?')->execute([$next,$id]);
 else $pdo->prepare('UPDATE company_deadlines SET active=0,last_done_on='.$pdo->quote(gszCoToday()->format('Y-m-d')).',row_version=row_version+1 WHERE id=?')->execute([$id]);
 gszAudit($pdo,$admin,'deadline_done',['id'=>$id,'next'=>$next]);return $next;
}
function gszDeadlineDelete(PDO $pdo,int $admin,int $id):void {$d=gszDeadline($pdo,$id);if($d['file_stored'])@unlink(gszDlFileDir().'/'.basename($d['file_stored']));$pdo->prepare('DELETE FROM company_deadlines WHERE id=?')->execute([$id]);gszAudit($pdo,$admin,'deadline_deleted',['id'=>$id]);}
/** Dokument (PDF/JPG/PNG, max. 10 MB) zur Frist, z. B. Police oder Prüfprotokoll. Ersetzt ein vorhandenes. */
function gszDeadlineFile(PDO $pdo,int $admin,int $id,array $file):void {
 $d=gszDeadline($pdo,$id);if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file((string)$file['tmp_name'])&&!defined('GSZ_TEST_UPLOADS'))throw new InvalidArgumentException('Keine Datei empfangen.');
 $size=(int)($file['size']??0);if($size<=0||$size>10*1024*1024)throw new InvalidArgumentException('Datei zu groß (max. 10 MB).');
 $mime=(string)(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);$ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;if(!$ext)throw new InvalidArgumentException('Nur PDF, JPG oder PNG.');
 $dir=gszDlFileDir();if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))throw new RuntimeException('Ablage nicht beschreibbar.');if(!is_file($dir.'/.htaccess'))@file_put_contents($dir.'/.htaccess',"Require all denied\n");
 $name=bin2hex(random_bytes(16)).'.'.$ext;$ok=defined('GSZ_TEST_UPLOADS')?copy((string)$file['tmp_name'],$dir.'/'.$name):move_uploaded_file((string)$file['tmp_name'],$dir.'/'.$name);if(!$ok)throw new RuntimeException('Speichern fehlgeschlagen.');
 if($d['file_stored'])@unlink($dir.'/'.basename($d['file_stored']));$orig=mb_substr(preg_replace('/[^\pL\pN ._-]+/u','_',(string)($file['name']??'dokument.'.$ext))??'dokument',0,190);
 $pdo->prepare('UPDATE company_deadlines SET file_stored=?,file_name=?,file_mime=? WHERE id=?')->execute([$name,$orig,$mime,$id]);gszAudit($pdo,$admin,'deadline_file',['id'=>$id]);
}
function gszDeadlineAttention(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(!gszCompanyReady($pdo))return [];$o=[];foreach(gszDeadlines($pdo) as $d){$s=gszDeadlineState($d,$today);if($s==='ok')continue;$dt=(new DateTimeImmutable($d['due_on']))->format('d.m.Y');
  $o[]=['firma.php#f'.(int)$d['id'],($s==='over'?'Abgelaufen seit '.$dt:'Frist '.$dt).': '.$d['title'].($d['provider']!==''?' ('.$d['provider'].')':'')];}return array_slice($o,0,6);
}
/** Push je Frist einmal beim Eintritt ins Erinnerungsfenster und einmal am Fälligkeitstag. */
function gszDeadlinePush(PDO $pdo,?DateTimeImmutable $today=null):int {
 if(!gszCompanyReady($pdo))return 0;require_once __DIR__.'/push.php';$today??=gszCoToday();$n=0;
 foreach(gszDeadlines($pdo) as $d){$s=gszDeadlineState($d,$today);if($s==='ok')continue;$dt=(new DateTimeImmutable($d['due_on']))->format('d.m.Y');$stage=$d['due_on']<=$today->format('Y-m-d')?'due':'pre';
  $n+=gszPushNotify($pdo,'deadlines','deadline:'.$d['id'].':'.$d['due_on'].':'.$stage,'📌 '.($stage==='due'?'Heute fällig':'Frist am '.$dt).': '.$d['title'],trim($d['provider'].($d['ref_no']!==''?' · Nr. '.$d['ref_no']:'')),'firma.php');}
 return $n;
}

/* ---------- AV-Vertrag ---------- */
function gszDpaCustomers(PDO $pdo):array {
 return $pdo->query("SELECT cu.id,cu.name,cu.email,cu.billing_address,d.sent_on,d.signed_on,(SELECT COUNT(*) FROM property_contracts c WHERE c.customer_id=cu.id AND c.status IN('aktiv','versendet') AND c.customer_kind='business') contracts,(SELECT COUNT(*) FROM properties p WHERE p.customer_id=cu.id) props
  FROM customers cu LEFT JOIN customer_dpa d ON d.customer_id=cu.id WHERE cu.archived_at IS NULL ORDER BY d.signed_on IS NOT NULL,contracts DESC,cu.name LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
}
function gszDpaMark(PDO $pdo,int $admin,int $customer,string $what):void {
 if(!in_array($what,['sent','signed','reset'],true))throw new InvalidArgumentException('Unbekannt.');$q=$pdo->prepare('SELECT id FROM customers WHERE id=?');$q->execute([$customer]);if(!$q->fetchColumn())throw new RuntimeException('Kunde nicht gefunden.');
 if($what==='reset')$pdo->prepare('DELETE FROM customer_dpa WHERE customer_id=?')->execute([$customer]);
 else $pdo->prepare('INSERT INTO customer_dpa(customer_id,'.($what==='sent'?'sent_on':'signed_on').') VALUES(?,'.$pdo->quote(gszCoToday()->format('Y-m-d')).') ON DUPLICATE KEY UPDATE '.($what==='sent'?'sent_on':'signed_on').'='.$pdo->quote(gszCoToday()->format('Y-m-d')).'')->execute([$customer]);
 gszAudit($pdo,$admin,'dpa_'.$what,['customer'=>$customer]);
}
/** Technische und organisatorische Maßnahmen: was die Zentrale tatsächlich tut (Standard) – eigener Text in den Einstellungen ersetzt ihn. */
function gszDpaTom(PDO $pdo):array {
 $own=trim(gszSetting($pdo,'dpa_tom'));if($own!=='')return array_values(array_filter(array_map('trim',explode("\n",$own))));
 return ['Zugang zur Verwaltungssoftware nur über verschlüsselte Verbindung (HTTPS) und persönliches Passwort; Sperre nach mehrfachen Fehlversuchen.',
  'Mitarbeiter sehen in ihrer App nur die ihnen zugeteilten Aufträge; kein Zugriff auf Kunden- und Mieterlisten.',
  'Tägliche automatische Datensicherung; Sicherungen werden begrenzt aufbewahrt und rotiert.',
  'Fotos werden ohne Metadaten (z. B. GPS) gespeichert; Meldungen von Mietern nur mit den Angaben, die der Mieter selbst macht.',
  'Schlüssel werden ohne Anschrift gekennzeichnet; Ausgabe und Rückgabe werden quittiert und protokolliert.',
  'Mitarbeiter sind schriftlich zur Vertraulichkeit verpflichtet und werden zum Datenschutz unterwiesen.',
  'Änderungen an Daten werden protokolliert; nicht mehr benötigte Daten werden gelöscht (z. B. Bewerbungen nach 6 Monaten).'];
}
function gszDpaPdf(PDO $pdo,array $cust):string {
 require_once __DIR__.'/service_pdf.php';$co=gszSetting($pdo,'company');$addr=str_replace("\n",', ',gszSetting($pdo,'company_address'));$own=gszSetting($pdo,'owner_name');
 $p=gszPdfNew($co.' · Vertrag über Auftragsverarbeitung');$p->AddPage();$p->SetFillColor(11,110,79);$p->Rect(0,0,210,10,'F');$p->SetY(16);
 $p->para(10,'Vertrag über die Auftragsverarbeitung',18);$p->para(5.5,'nach Art. 28 Datenschutz-Grundverordnung (DSGVO)',10,'L',[91,107,120]);$p->Ln(4);
 $p->para(5.5,'Verantwortlicher (Auftraggeber): '.$cust['name'].((string)$cust['billing_address']!==''?', '.str_replace("\n",', ',(string)$cust['billing_address']):''),10);
 $p->para(5.5,'Auftragsverarbeiter (Auftragnehmer): '.trim($co.($addr!==''?', '.$addr:'')),10);$p->Ln(3);
 $sec=[
  ['1. Gegenstand und Dauer','Der Auftragnehmer erbringt für den Auftraggeber Gebäudeservice-Leistungen (z. B. Reinigung, Hausmeisterdienst, Winterdienst, Schließanlagen-Service) auf Grundlage des jeweiligen Dienstleistungsvertrags. Dabei verarbeitet er personenbezogene Daten im Auftrag. Dieser Vertrag gilt, solange der Auftragnehmer für den Auftraggeber tätig ist.'],
  ['2. Art und Zweck der Verarbeitung','Entgegennahme und Bearbeitung von Schadens- und Mängelmeldungen der Mieter (z. B. per QR-Code im Haus), Terminabstimmung für Zugänge zu Wohnungen, Verwaltung von Schlüsseln und Schließanlagen, Dokumentation erbrachter Leistungen (Zeiten, Fotos ohne Personen soweit möglich).'],
  ['3. Art der Daten und Betroffene','Daten: Name, Wohnungs-/Lagebezeichnung, Telefonnummer und E-Mail (soweit angegeben), Inhalt von Meldungen, Fotos der gemeldeten Stellen, Schlüsselausgaben. Betroffene: Mieter, Eigentümer und Ansprechpartner des Auftraggebers.'],
  ['4. Weisungen','Der Auftragnehmer verarbeitet die Daten nur auf dokumentierte Weisung des Auftraggebers und nicht für eigene Zwecke. Hält er eine Weisung für rechtswidrig, weist er unverzüglich darauf hin.'],
  ['5. Vertraulichkeit','Mit der Verarbeitung befasste Personen sind zur Vertraulichkeit verpflichtet.'],
  ['6. Technische und organisatorische Maßnahmen',implode("\n",array_map(fn($x)=>'• '.$x,gszDpaTom($pdo)))],
  ['7. Unterauftragsverarbeiter','Der Auftraggeber stimmt dem Einsatz folgender Unterauftragsverarbeiter zu: '.gszSetting($pdo,'dpa_subprocessors').'. Über beabsichtigte Änderungen informiert der Auftragnehmer vorab; der Auftraggeber kann widersprechen.'],
  ['8. Unterstützung und Meldungen','Der Auftragnehmer unterstützt den Auftraggeber bei Anfragen betroffener Personen und meldet Verletzungen des Schutzes personenbezogener Daten unverzüglich, spätestens innerhalb von 24 Stunden nach Kenntnis.'],
  ['9. Kontrollen','Der Auftraggeber kann sich nach Absprache von der Einhaltung dieses Vertrags überzeugen; der Auftragnehmer stellt die erforderlichen Informationen bereit.'],
  ['10. Löschung und Rückgabe','Nach Ende der Leistungen löscht der Auftragnehmer die Daten oder gibt sie zurück, soweit keine gesetzliche Aufbewahrungspflicht besteht. Schlüssel werden gegen Quittung zurückgegeben.'],
 ];
 foreach($sec as [$h,$t]){if($p->GetY()>250)$p->AddPage();$p->para(6.5,$h,11);$p->para(5,$t,10);$p->Ln(2);}
 if($p->GetY()>235)$p->AddPage();$p->Ln(10);$y=$p->GetY();$p->SetDrawColor(150,160,170);$p->Line(18,$y,90,$y);$p->Line(120,$y,192,$y);$p->SetFont('DejaVu','',8);$p->SetTextColor(91,107,120);
 $p->SetXY(18,$y+1);$p->Cell(72,4,'Ort, Datum, Auftraggeber');$p->SetXY(120,$y+1);$p->Cell(72,4,$p->safe('Ort, Datum, Auftragnehmer'.($own!==''?' ('.$own.')':'')));$p->SetTextColor(0,0,0);
 return $p->Output('S');
}
function gszDpaMailDraft(PDO $pdo,int $admin,int $customer):int {
 $q=$pdo->prepare('SELECT * FROM customers WHERE id=?');$q->execute([$customer]);$c=$q->fetch(PDO::FETCH_ASSOC);if(!$c)throw new RuntimeException('Kunde nicht gefunden.');
 if(!filter_var((string)$c['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Beim Kunden ist keine E-Mail-Adresse hinterlegt.');require_once __DIR__.'/offers.php';
 $d=gszDocMailDraft($pdo,(string)$c['email'],'Vertrag über Auftragsverarbeitung (Art. 28 DSGVO)',"Sehr geehrte Damen und Herren,\n\nfür die Bearbeitung von Mieter-Meldungen und die Schlüsselverwaltung in Ihren Objekten verarbeiten wir personenbezogene Daten in Ihrem Auftrag. Anbei erhalten Sie dazu unseren Vertrag über die Auftragsverarbeitung. Bitte senden Sie uns ein unterschriebenes Exemplar zurück – gern als Scan per Mail.\n\nMit freundlichen Grüßen\n".gszSetting($pdo,'company'),'AV-Vertrag-'.preg_replace('/[^A-Za-z0-9]+/','-',iconv('UTF-8','ASCII//TRANSLIT',(string)$c['name'])?:'Kunde').'.pdf',gszDpaPdf($pdo,$c));
 gszDpaMark($pdo,$admin,$customer,'sent');return $d;
}

/* ---------- Statusseite ---------- */
function gszDirSize(string $dir,int $max=20000):int {$s=0;$n=0;if(!is_dir($dir))return 0;try{$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS));foreach($it as $f){if(++$n>$max)break;if($f->isFile())$s+=$f->getSize();}}catch(Throwable $e){}return $s;}
function gszHumanBytes(int $b):string {foreach(['GB'=>1<<30,'MB'=>1<<20,'KB'=>1<<10] as $u=>$f)if($b>=$f)return number_format($b/$f,1,',','.').' '.$u;return $b.' B';}
/** Ampel je Bereich: ['key','label','state'=>ok|warn|bad,'text','url']. */
function gszStatusChecks(PDO $pdo,?int $now=null,bool $sizes=true):array {
 $now??=time();$o=[];$ago=function(?string $utc)use($now):?int{return $utc?max(0,(int)floor(($now-strtotime($utc.' UTC'))/60)):null;};$fmt=fn(int $m)=>$m<90?$m.' Min.':($m<2880?round($m/60).' Std.':round($m/1440).' Tagen');
 // Wecker
 $t=$ago(gszSetting($pdo,'tick_last')?:null);$o[]=['wecker','Wecker',$t===null?'bad':($t>90?'bad':($t>35?'warn':'ok')),$t===null?'Noch nie gelaufen – unter Benachrichtigungen einrichten.':'Zuletzt vor '.$fmt($t),'benachrichtigungen.php'];
 // Mail
 try{$f=$pdo->query("SELECT MAX(last_sync) s,MAX(CASE WHEN last_error<>'' THEN last_error END) e FROM mail_folders")->fetch(PDO::FETCH_ASSOC);$m=$f&&$f['s']?$ago((string)$f['s']):null;$err=trim((string)($f['e']??''));
  $o[]=['mail','Mail-Abruf',$err!==''?'bad':($m===null?'warn':($m>360?'bad':($m>90?'warn':'ok'))),$err!==''?'Fehler: '.mb_strimwidth($err,0,120,'…'):($m===null?'Noch kein Abruf.':'Zuletzt vor '.$fmt($m)),'mail.php'];}catch(Throwable $e){$o[]=['mail','Mail-Abruf','warn','Nicht eingerichtet.','mail.php'];}
 // Push
 try{$s=$pdo->query('SELECT COUNT(*) n,SUM(fail_count>=20) dead,SUM(fail_count BETWEEN 1 AND 19) failing FROM push_subscriptions')->fetch(PDO::FETCH_ASSOC);$n=(int)$s['n'];
  $o[]=['push','Push-Nachrichten',$n===0?'warn':((int)$s['dead']===$n?'bad':((int)$s['failing']?'warn':'ok')),$n===0?'Kein Gerät angemeldet.':$n.' Gerät'.($n===1?'':'e').((int)$s['failing']?' · '.(int)$s['failing'].' mit Zustellfehlern':'').((int)$s['dead']?' · '.(int)$s['dead'].' abgemeldet':''),'benachrichtigungen.php'];}catch(Throwable $e){}
 // Sicherung
 try{require_once __DIR__.'/backup_auto.php';$b=gszBackupStatus($pdo);$h=$b['age_h'];$dl=$b['download_age_d'];
  $o[]=['backup','Datensicherung',$h===null?'bad':($h>50?'bad':($h>30?'warn':'ok')),($h===null?'Noch keine Sicherung.':'Letzte vor '.$fmt($h*60).' · '.count($b['list']).' gespeichert').' · '.($dl===null?'noch nie heruntergeladen':'zuletzt heruntergeladen vor '.$dl.' Tagen'),'sicherung.php'];
  if($h!==null&&$h<=50&&($dl===null||$dl>35))$o[count($o)-1][2]='warn';}catch(Throwable $e){$o[]=['backup','Datensicherung','bad','Status nicht lesbar.','sicherung.php'];}
 // Speicher
 $root=dirname(__DIR__);$up=$sizes?gszDirSize(__DIR__.'/uploads'):0;$bk=$sizes?gszDirSize(__DIR__.'/backups'):0;$free=@disk_free_space($root);
 $o[]=['disk','Speicher',$free!==false&&$free!==null&&$free<500*1024*1024?($free<100*1024*1024?'bad':'warn'):'ok',trim(($sizes?'Fotos & Dateien '.gszHumanBytes($up).' · Sicherungen '.gszHumanBytes($bk):'').($free!==false&&$free!==null?' · frei '.gszHumanBytes((int)$free):''),' ·'),'sicherung.php'];
 // Datenbank / Update
 try{require_once __DIR__.'/web_update.php';$cur=gszSchemaCurrent($pdo);$o[]=['db','Datenbank',$cur?'ok':'bad',$cur?'Aktueller Stand '.gszSchemaLabel($pdo):'Update nötig – Einstellungen → Update.','update.php'];}catch(Throwable $e){$o[]=['db','Datenbank','bad','Nicht prüfbar.','update.php'];}
 // Wetter
 $w=$ago(gszSetting($pdo,'weather_checked')?:null);$o[]=['weather','DWD-Wetterwarnung',$w===null?'warn':($w>240?'warn':'ok'),$w===null?'Noch nie geprüft.':'Zuletzt geprüft vor '.$fmt($w),'benachrichtigungen.php'];
 return $o;
}
function gszSchemaLabel(PDO $pdo):string {try{return (string)$pdo->query('SELECT MAX(CAST(LEFT(version,3) AS UNSIGNED)) FROM app_migrations')->fetchColumn();}catch(Throwable $e){return '?';}}
/** Für den Wecker: Push „Systemüberwachung“ bei Ausfall – je Bereich höchstens einmal am Tag. */
function gszStatusWatch(PDO $pdo,?int $now=null):int {
 require_once __DIR__.'/push.php';$n=0;$day=gmdate('Y-m-d',$now??time());
 foreach(gszStatusChecks($pdo,$now,false) as [$k,$l,$s,$t,$u])if($s==='bad'&&in_array($k,['mail','backup','disk','db'],true))$n+=gszPushNotify($pdo,'system','status:'.$k.':'.$day,'⚠️ '.$l.': Problem',$t,'firma.php?tab=status');
 return $n;
}
function gszStatusAttention(PDO $pdo):array {$o=[];foreach(gszStatusChecks($pdo,null,false) as [$k,$l,$s,$t,$u])if($s==='bad'&&!in_array($k,['wecker','backup'],true))$o[]=['firma.php?tab=status',$l.': '.$t];return $o;}
/**
 * Übliche Fristen einmalig anlegen, wenn noch keine existieren. Daten sind Schätzungen (Hauptfälligkeit 1.1., Prüfungen „bald prüfen“)
 * und stehen so in der Notiz – mit Police, Plakette und Prüfprotokoll abgleichen. Rückgabe: Anzahl angelegt.
 */
function gszDeadlineSeed(PDO $pdo,?DateTimeImmutable $today=null):int {
 if((int)$pdo->query('SELECT COUNT(*) FROM company_deadlines')->fetchColumn())return 0;$t=$today??gszCoToday();
 $nextJan=$t->modify('first day of january next year');$eom=fn(int $m)=>$t->modify('+'.$m.' months')->modify('last day of this month')->format('Y-m-d');
 $feb16=new DateTimeImmutable($t->format('Y').'-02-16');if($feb16<=$t)$feb16=$feb16->modify('+1 year');
 $q=[];foreach(['02-15','05-15','08-15','11-15'] as $md){$x=new DateTimeImmutable($t->format('Y').'-'.$md);if($x<=$t)$x=$x->modify('+1 year');$q[]=$x;}sort($q);
 $est='Datum geschätzt – bitte mit ';
 $rows=[
  ['versicherung','Betriebshaftpflicht (inkl. Schlüsselverlust)',$nextJan->format('Y-m-d'),12,90,$est.'Police abgleichen (Hauptfälligkeit). Kündigung meist 3 Monate vorher; Deckung Schlüsselverlust und Tätigkeitsschäden prüfen.'],
  ['versicherung','Kfz-Versicherung',$nextJan->format('Y-m-d'),12,45,$est.'Police abgleichen. Wechsel meist bis 30.11. zum 1.1. möglich.'],
  ['fahrzeug','Hauptuntersuchung (TÜV) Firmenfahrzeug',$eom(6),24,30,$est.'Plakette abgleichen (Monat/Jahr auf dem Kennzeichen).'],
  ['fahrzeug','Inspektion / Service Firmenfahrzeug',$eom(4),12,21,$est.'Serviceheft abgleichen.'],
  ['pruefung','Prüfung ortsveränderlicher Elektrogeräte (DGUV V3)',$eom(1),12,30,'Falls keine Prüfung bekannt: zeitnah prüfen lassen. Intervall laut Gefährdungsbeurteilung (häufig 6–24 Monate).'],
  ['pruefung','Prüfung Leitern und Tritte',$eom(1),12,30,'Falls keine Prüfung bekannt: zeitnah durchführen und dokumentieren (befähigte Person).'],
  ['pruefung','Feuerlöscher-Prüfung (Firmenfahrzeug/Lager)',$eom(3),24,30,$est.'Prüfplakette abgleichen.'],
  ['pruefung','Erste-Hilfe-Kasten (Ablaufdaten)',$eom(2),12,30,'Inhalt und Ablaufdaten im Fahrzeug und Lager prüfen.'],
  ['gewerbe','Berufsgenossenschaft: digitaler Lohnnachweis',$feb16->format('Y-m-d'),12,30,'Frist für den Lohnnachweis an die BG – mit dem Lohnbüro abstimmen.'],
  ['steuer','Gewerbesteuer-Vorauszahlung',$q[0]->format('Y-m-d'),3,7,'Vierteljährlich zum 15.2., 15.5., 15.8., 15.11. – Betrag laut Bescheid eintragen.'],
 ];
 $ins=$pdo->prepare('INSERT INTO company_deadlines(category,title,due_on,repeat_months,remind_days,note) VALUES(?,?,?,?,?,?)');foreach($rows as $r)$ins->execute($r);
 gszAudit($pdo,null,'deadlines_seeded',['count'=>count($rows)]);return count($rows);
}
