<?php
declare(strict_types=1);
/**
 * Premium-Rahmen (11/2026): Zähler für die Navigation, Benachrichtigungs-Glocke und die globale Suche (⌘K).
 * Jede Quelle ist einzeln abgesichert – fehlt ein Bereich (älterer Datenbankstand), bleibt er einfach leer.
 */

/** Zähler für die Seitenleiste: neue Anfragen, offene Mieter-Meldungen, ungelesene Benachrichtigungen. */
function gszShellCounts(PDO $pdo):array {
 $c=['leads'=>0,'reports'=>0,'bell'=>0,'contracts'=>0,'offers'=>0,'keys'=>0,'billing'=>0,'team'=>0,'sales'=>0,'company'=>0];
 try{require_once __DIR__.'/company.php';if(gszCompanyReady($pdo))$c['company']=count(gszDeadlineAttention($pdo));}catch(Throwable $e){}
 try{require_once __DIR__.'/sales.php';$c['sales']=count(gszSalesWeek($pdo));}catch(Throwable $e){}
 try{$c['team']=(int)$pdo->query("SELECT COUNT(*) FROM applicants WHERE status='neu'")->fetchColumn();}catch(Throwable $e){}
 try{require_once __DIR__.'/billing.php';$b=gszBillingAttention($pdo);if($b&&preg_match('/: (\d+) Rechnung/',$b[0][1],$mm))$c['billing']=(int)$mm[1];}catch(Throwable $e){}
 try{$c['offers']=(int)$pdo->query("SELECT COUNT(*) FROM offers WHERE status='versendet' AND followup_on<=CURDATE()")->fetchColumn();}catch(Throwable $e){}
 try{$c['keys']=(int)$pdo->query("SELECT COUNT(*) FROM key_items WHERE state='ausgegeben'")->fetchColumn();}catch(Throwable $e){}
 try{$c['contracts']=(int)$pdo->query("SELECT COUNT(*) FROM property_contracts WHERE status='entwurf'")->fetchColumn();}catch(Throwable $e){}
 try{$c['leads']=(int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status='neu' AND note<>'[gelöscht]'")->fetchColumn();}catch(Throwable $e){}
 try{$c['reports']=(int)$pdo->query("SELECT COUNT(*) FROM defect_reports d LEFT JOIN quick_notes n ON n.id=d.note_id WHERE d.status='neu' OR (d.status='uebernommen' AND n.done_at IS NULL)")->fetchColumn();}catch(Throwable $e){}
 try{$seen=(string)$pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='bell_seen'")->fetchColumn();$q=$pdo->prepare("SELECT COUNT(*) FROM push_events WHERE kind<>'test' AND created_at>? AND created_at>NOW()-INTERVAL 7 DAY");$q->execute([$seen!==''?$seen:'1970-01-01']);$c['bell']=(int)$q->fetchColumn();}catch(Throwable $e){}
 return $c;
}
function gszBellSeen(PDO $pdo):void {try{$pdo->prepare("INSERT INTO app_settings(setting_key,setting_value) VALUES('bell_seen',NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")->execute();}catch(Throwable $e){}}

/** Befehle und Seiten, die die Suche ohne Datenbanktreffer anbietet. */
const GSZ_COMMANDS=[
 ['Neuer Kunde mit Objekt','objects.php?neu=kunde#neu','Anlegen','kunde neu neukunde objekt hausverwaltung'],
 ['Neues Objekt','objects.php?neu=objekt#neu','Anlegen','objekt haus neu anlegen'],
 ['Anfrage erfassen','leads.php#neu','Anlegen','anfrage lead telefon whatsapp'],
 ['Schlüsseldienst-Einsatz erfassen','einsaetze.php#neu','Anlegen','einsatz schlüssel tür öffnung umsatz'],
 ['Termin anlegen','appointments.php','Anlegen','termin besichtigung kalender'],
 ['To-do notieren','notes.php#neu','Anlegen','todo notiz merkliste rechnung'],
 ['Heute','index.php','Seite','start cockpit tag'],['Woche planen','planner.php?view=week','Seite','woche plan route'],
 ['Objekte','objects.php','Seite','objekte häuser'],['Kunden','customers.php','Seite','kunden hausverwaltung'],
 ['Anfragen','leads.php','Seite','anfragen leads'],['Mieter-Meldungen','meldungen.php','Seite','meldung schaden mieter'],
 ['Häuser: QR & Portal','haeuser.php','Seite','qr aushang portal'],['Schlüsseldienst','einsaetze.php','Seite','einsätze umsatz'],
 ['Merkliste','notes.php','Seite','todo rechnungen einkauf'],['Abfallkalender','waste.php','Seite','tonnen müll abfuhr'],
 ['Helfer','workers.php','Seite','mitarbeiter helfer app'],['Website-Zahlen & Preisrechner','website.php','Seite','website aufrufe preisrechner'],
 ['Benachrichtigungen','benachrichtigungen.php','Seite','push glätte winterdienst wecker'],['Mail','mail.php','Seite','posteingang'],
 ['Immobilien','immobilien.php','Seite','miete konto häuser haus'],['Mieten & Kontoauszug','estate_bank.php','Seite','kontoauszug bank buchung zuordnen'],['Jahresübersicht Immobilien','jahresuebersicht.php','Seite','steuer steuerberater anlage v jahr'],['Türöffnung (Anruf → Quittung)','tuer.php','Seite','schlüsseldienst tür preis notdienst quittung'],['Schließanlagen','schliessanlage.php','Seite','schließplan zylinder bks nachbestellung mieterwechsel'],['Streuprotokoll','streuprotokoll.php','Seite','winterdienst streuen glätte nachweis'],['Leistungsnachweise','leistungsnachweis.php','Seite','nachweis monatsbericht hausverwaltung'],['Abrechnung','abrechnung.php','Seite','rechnung lexware abrechnen monat'],['Einrichtung','einrichtung.php','Seite','einrichten checkliste was fehlt setup'],['Hilfe','hilfe.php','Seite','hilfe anleitung so geht handbuch helfer anleitung'],['Firma & Fristen','firma.php','Seite','frist versicherung tüv hu leasing prüfung dguv police kfz haftpflicht'],['AV-Vertrag','firma.php?tab=av','Seite','datenschutz dsgvo auftragsverarbeitung av vertrag'],['Systemstatus','firma.php?tab=status','Seite','status wecker sicherung speicher mail push ampel'],['Vertrieb','vertrieb.php','Seite','hausverwaltung akquise kaltakquise interessent wiedervorlage vertrieb'],['Preisanpassung','vertrieb.php?tab=preise','Seite','preiserhöhung preis anpassen mindestlohn'],['Empfehlungen','vertrieb.php?tab=empfehlungen','Seite','empfehlung weiterempfehlung danke'],['Team','team.php','Seite','mitarbeiter helfer bewerbung bewerber einarbeitung unterweisung urlaub krank abwesenheit bereitschaft notdienst stundenzettel'],['Bewerbungen','team.php?tab=bewerbungen','Seite','bewerbung karriere probetag'],['Steuerung','steuerung.php','Seite','kennzahlen rentabilität stundenlohn kapazität auslastung reaktionszeit preis rechner umsatz'],['Angebote','angebote.php','Seite','angebot nachfassen preis'],['Schlüssel','schluessel.php','Seite','schlüssel quittung ausgabe'],['Verträge','vertraege.php','Seite','vertrag kündigung frist dienstleistungsvertrag'],['Bauprojekte','projects.php','Seite','bau sanierung'],
 ['Datensicherung','sicherung.php','Seite','backup sicherung herunterladen'],['Update','update.php','Seite','update version'],['Einstellungen','settings.php','Seite','einstellungen'],
];
/** Globale Suche. Rückgabe: Liste [title, sub, url, group]. Max. 6 je Gruppe. */
function gszSearch(PDO $pdo,string $q):array {
 $q=trim(mb_substr($q,0,80));$out=[];$norm=mb_strtolower($q);
 foreach(GSZ_COMMANDS as [$t,$u,$g,$k])if($norm===''?$g==='Anlegen':(str_contains(mb_strtolower($t),$norm)||str_contains($k,$norm)))$out[]=['title'=>$t,'sub'=>$g==='Anlegen'?'Neu anlegen':'Seite öffnen','url'=>$u,'group'=>$g==='Anlegen'?'Aktionen':'Seiten'];
 if(mb_strlen($q)<2)return array_slice($out,0,12);
 $like='%'.str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$q).'%';
 $run=function(string $sql,int $n,callable $map,string $group)use($pdo,$like,&$out){try{$s=$pdo->prepare($sql.' LIMIT 6');$s->execute(array_fill(0,$n,$like));foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r)$out[]=$map($r)+['group'=>$group];}catch(Throwable $e){}};
 $run('SELECT p.id,p.name,p.address,c.name cname FROM properties p LEFT JOIN customers c ON c.id=p.customer_id WHERE p.name LIKE ? OR p.address LIKE ? OR c.name LIKE ? ORDER BY p.name',3,fn($r)=>['title'=>$r['name'],'sub'=>trim($r['address'].($r['cname']?' · '.$r['cname']:''),' ·'),'url'=>'property.php?id='.(int)$r['id']],'Objekte');
 $run('SELECT id,name,email,phone FROM customers WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY name',3,fn($r)=>['title'=>$r['name'],'sub'=>trim($r['phone'].' '.$r['email']),'url'=>'customers.php?id='.(int)$r['id']],'Kunden');
 $run("SELECT id,name,company,service,place,status FROM leads WHERE note<>'[gelöscht]' AND (name LIKE ? OR company LIKE ? OR phone LIKE ? OR email LIKE ? OR place LIKE ?) ORDER BY created_at DESC",5,fn($r)=>['title'=>($r['name']?:$r['company'])?:'Anfrage','sub'=>trim(($r['service']?:'Anfrage').' · '.$r['place'].' · '.$r['status'],' ·'),'url'=>'leads.php'.($r['status']==='auftrag'||$r['status']==='abgesagt'?'?status='.$r['status']:'').'#anfrage-'.(int)$r['id']],'Anfragen');
 $run("SELECT t.id,t.title,t.due_date,p.name pname FROM tasks t LEFT JOIN properties p ON p.id=t.property_id WHERE t.done=0 AND (t.title LIKE ? OR p.name LIKE ?) ORDER BY t.due_date IS NULL,t.due_date",2,fn($r)=>['title'=>$r['title'],'sub'=>trim(($r['pname']??'').($r['due_date']?' · '.(new DateTimeImmutable($r['due_date']))->format('d.m.'):''),' ·'),'url'=>'task.php?id='.(int)$r['id']],'Aufgaben');
 $run('SELECT d.id,d.location,d.message,p.name pname FROM defect_reports d JOIN properties p ON p.id=d.property_id WHERE d.message LIKE ? OR d.contact LIKE ? OR p.name LIKE ? ORDER BY d.created_at DESC',3,fn($r)=>['title'=>mb_strimwidth(($r['location']?$r['location'].': ':'').$r['message'],0,70,'…'),'sub'=>$r['pname'],'url'=>'meldungen.php?filter=alle#meldung-'.(int)$r['id']],'Mieter-Meldungen');
 $run("SELECT id,job_date,place,customer,amount_cents FROM lock_jobs WHERE place LIKE ? OR customer LIKE ? OR phone LIKE ? ORDER BY job_date DESC",3,fn($r)=>['title'=>'Einsatz '.$r['place'].($r['customer']?' · '.$r['customer']:''),'sub'=>(new DateTimeImmutable($r['job_date']))->format('d.m.Y').($r['amount_cents']?' · '.number_format($r['amount_cents']/100,0,',','.').' €':''),'url'=>'einsaetze.php?m='.substr($r['job_date'],0,7).'#einsatz-'.(int)$r['id']],'Schlüsseldienst');
 return $out;
}

/** Rechte Spalte auf „Heute“ (Computer): die wichtigsten Zahlen und Listen aus allen Bereichen. */
/** Kleines Säulendiagramm als SVG (eine Reihe, ohne Bibliothek). $pts: [[Beschriftung, Wert, Anzeigetext, hervorheben], …].
 *  Werte stehen auf den Säulen (außer 0), eine versteckte Tabelle trägt alle Werte für Screenreader. */
function gszColumnsSvg(array $pts,string $caption):string {
 $n=max(1,count($pts));$W=320;$H=128;$top=18;$base=100;$band=$W/$n;$bw=min(24,$band*.56);$max=max(1,max(array_map(fn($p)=>(float)$p[1],$pts)));
 $svg='<svg class="mc" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="'.e($caption).'" preserveAspectRatio="xMidYMid meet"><line class="mc-base" x1="0" y1="'.$base.'" x2="'.$W.'" y2="'.$base.'"/>';
 $rows='';
 foreach(array_values($pts) as $i=>[$label,$val,$shown,$hi]){
  $cx=$band*$i+$band/2;$x=$cx-$bw/2;$h=$val>0?max(4,($base-$top)*(float)$val/$max):0;$y=$base-$h;$r=min(4,$h/2,$bw/2);
  if($h>0)$svg.='<path class="mc-bar'.($hi?' is-hi':'').'" d="M'.round($x,1).' '.$base.'V'.round($y+$r,1).'Q'.round($x,1).' '.round($y,1).' '.round($x+$r,1).' '.round($y,1).'H'.round($x+$bw-$r,1).'Q'.round($x+$bw,1).' '.round($y,1).' '.round($x+$bw,1).' '.round($y+$r,1).'V'.$base.'Z"><title>'.e($label.': '.$shown).'</title></path>';
  if($val>0)$svg.='<text class="mc-val'.($hi?' is-hi':'').'" x="'.round($cx,1).'" y="'.round($y-5,1).'" text-anchor="middle">'.e($shown).'</text>';
  $svg.='<text class="mc-lab'.($hi?' is-hi':'').'" x="'.round($cx,1).'" y="'.($base+18).'" text-anchor="middle">'.e($label).'</text>';
  $rows.='<tr><th scope="row">'.e($label).'</th><td>'.e($shown).'</td></tr>';
 }
 return '<div class="mc-wrap">'.$svg.'</svg><table class="sr-only"><caption>'.e($caption).'</caption>'.$rows.'</table></div>';
}
/** Erledigte Aufgaben je Tag dieser Woche (Mo–So) und Summe der Vorwoche bis zum gleichen Wochentag (fairer Vergleich). Erledigt-Tag: completed_on, sonst Fälligkeitstag. */
function gszWeekDone(PDO $pdo,DateTimeZone $tz):array {
 $today=new DateTimeImmutable('today',$tz);$mon=$today->modify('monday this week');$prev=$mon->modify('-7 days');
 $q=$pdo->prepare('SELECT COALESCE(completed_on,due_date) d,COUNT(*) n FROM tasks WHERE done=1 AND COALESCE(completed_on,due_date) BETWEEN ? AND ? GROUP BY d');$q->execute([$prev->format('Y-m-d'),$mon->modify('+6 days')->format('Y-m-d')]);
 $by=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$by[$r['d']]=(int)$r['n'];
 $days=[];$sum=0;$last=0;for($i=0;$i<7;$i++){$d=$mon->modify("+$i days")->format('Y-m-d');$days[]=[$d,$by[$d]??0];$sum+=$by[$d]??0;if($mon->modify("+$i days")<=$today)$last+=$by[$prev->modify("+$i days")->format('Y-m-d')]??0;}
 return ['days'=>$days,'sum'=>$sum,'last'=>$last,'today'=>$today->format('Y-m-d')];
}
/** Schlüsseldienst-Umsatz der letzten $n Monate (ältester zuerst), in Cent. */
function gszLockMonths(PDO $pdo,DateTimeZone $tz,int $n=6):array {
 $first=(new DateTimeImmutable('first day of this month',$tz))->modify('-'.($n-1).' months');
 $q=$pdo->prepare("SELECT DATE_FORMAT(job_date,'%Y-%m') m,COALESCE(SUM(amount_cents),0) c FROM lock_jobs WHERE job_date>=? GROUP BY m");$q->execute([$first->format('Y-m-01')]);
 $by=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$by[$r['m']]=(int)$r['c'];
 $out=[];for($i=0;$i<$n;$i++){$m=$first->modify("+$i months")->format('Y-m');$out[]=[$m,$by[$m]??0];}return $out;
}
function gszCockpitRail(PDO $pdo):string {
 $h='';$w=function(string $title,string $link,string $linkText,string $body)use(&$h){$h.='<section class="widget"><div class="w-head"><h2>'.e($title).'</h2><a href="'.e($link).'">'.e($linkText).'</a></div>'.$body.'</section>';};
 $tz=new DateTimeZone('Europe/Berlin');$ago=function(string $ts)use($tz):string{$d=(new DateTimeImmutable($ts.' UTC'))->setTimezone($tz);$m=(int)round((time()-$d->getTimestamp())/60);return $m<60?'vor '.max(1,$m).' Min.':($m<1440?'vor '.intdiv($m,60).' Std.':$d->format('d.m.'));};
 try{$wd=gszWeekDone($pdo,$tz);$short=['Mo','Di','Mi','Do','Fr','Sa','So'];$pts=[];foreach($wd['days'] as $i=>[$d,$v])$pts[]=[$short[$i],$v,(string)$v,$d===$wd['today']];
  $diff=$wd['sum']-$wd['last'];$wdName=['Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag','Sonntag'][(int)(new DateTimeImmutable($wd['today']))->format('N')-1];
  $cmp=$wd['last']===0&&$wd['sum']===0?'Diese Woche noch nichts erledigt.':($wd['sum']===1?'1 Aufgabe erledigt':$wd['sum'].' Aufgaben erledigt').($diff===0?', so viele wie letzte Woche bis '.$wdName.'.':', '.abs($diff).($diff>0?' mehr':' weniger').' als letzte Woche bis '.$wdName.'.');
  $w('Erledigt diese Woche','planner.php?view=week','Woche','<p class="w-lead">'.e($cmp).'</p>'.gszColumnsSvg($pts,'Erledigte Aufgaben je Tag dieser Woche'));}catch(Throwable $e){}
 try{$rows=$pdo->query("SELECT id,name,company,service,place,status,created_at FROM leads WHERE note<>'[gelöscht]' AND status IN ('neu','kontaktiert','angebot') ORDER BY FIELD(status,'neu','kontaktiert','angebot'),created_at DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
  $b='';foreach($rows as $r)$b.='<a class="w-row" href="leads.php#anfrage-'.(int)$r['id'].'"><span class="w-main"><strong>'.e(($r['name']?:$r['company'])?:'Anfrage').'</strong><small>'.e(trim(($r['service']?:'Anfrage').' · '.$r['place'],' ·')).'</small></span><span class="w-side"><span class="st st-'.e($r['status']).'">'.e(['neu'=>'Neu','kontaktiert'=>'Kontaktiert','angebot'=>'Angebot'][$r['status']]).'</span><small>'.e($ago((string)$r['created_at'])).'</small></span></a>';
  $w('Offene Anfragen','leads.php','Alle',$b?:'<p class="w-empty">Keine offenen Anfragen.</p>');}catch(Throwable $e){}
 try{$rows=$pdo->query("SELECT d.id,d.location,d.message,d.status,d.created_at,p.name pname FROM defect_reports d JOIN properties p ON p.id=d.property_id LEFT JOIN quick_notes n ON n.id=d.note_id WHERE d.status='neu' OR (d.status='uebernommen' AND n.done_at IS NULL) ORDER BY d.status='neu' DESC,d.created_at DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
  $b='';foreach($rows as $r)$b.='<a class="w-row" href="meldungen.php#meldung-'.(int)$r['id'].'"><span class="w-main"><strong>'.e($r['pname']).'</strong><small>'.e(mb_strimwidth(($r['location']?$r['location'].': ':'').$r['message'],0,60,'…')).'</small></span><span class="w-side"><span class="st st-'.($r['status']==='neu'?'neu':'kontaktiert').'">'.($r['status']==='neu'?'Neu':'In Arbeit').'</span><small>'.e($ago((string)$r['created_at'])).'</small></span></a>';
  $w('Mieter-Meldungen','meldungen.php','Alle',$b?:'<p class="w-empty">Keine offenen Meldungen.</p>');}catch(Throwable $e){}
 try{$m=(new DateTimeImmutable('first day of this month',$tz))->format('Y-m-01');$pm=(new DateTimeImmutable('first day of last month',$tz))->format('Y-m-01');
  $q=$pdo->prepare('SELECT COUNT(*) n,COALESCE(SUM(amount_cents),0) c FROM lock_jobs WHERE job_date BETWEEN ? AND LAST_DAY(?)');$q->execute([$m,$m]);$a=$q->fetch(PDO::FETCH_ASSOC);$q->execute([$pm,$pm]);$b2=$q->fetch(PDO::FETCH_ASSOC);
  $diff=(int)$b2['c']?(int)round(((int)$a['c']-(int)$b2['c'])/(int)$b2['c']*100):null;
  $mon=['','Jan','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'];$lm=gszLockMonths($pdo,$tz);$lpts=[];foreach($lm as $k=>[$ym,$c])$lpts[]=[$mon[(int)substr($ym,5,2)],$c,number_format($c/100,0,',','.').' €',$k===count($lm)-1];
  $w('Schlüsseldienst · '.['','Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'][(int)substr($m,5,2)],'einsaetze.php','Details','<div class="w-kpis"><div><strong>'.number_format((int)$a['c']/100,0,',','.').' €</strong><small>Umsatz'.($diff!==null?' · <span class="'.($diff>=0?'up':'down').'">'.($diff>=0?'+':'').$diff.' % zum Vormonat</span>':'').'</small></div><div><strong>'.(int)$a['n'].'</strong><small>Einsätze</small></div></div>'.gszColumnsSvg($lpts,'Schlüsseldienst-Umsatz der letzten 6 Monate'));}catch(Throwable $e){}
 try{require_once __DIR__.'/leads.php';$s=gszWebStats($pdo,7);$t=$s['totals'];$k=$t['call']+$t['whatsapp']+$t['form'];
  $w('Website · 7 Tage','website.php','Details','<div class="w-kpis"><div><strong>'.number_format($t['view'],0,',','.').'</strong><small>Aufrufe</small></div><div><strong>'.$k.'</strong><small>Kontakte (Anruf, WhatsApp, Formular)</small></div></div>');}catch(Throwable $e){}
 try{$rows=$pdo->query("SELECT * FROM push_events WHERE kind NOT IN ('test','day') ORDER BY created_at DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);if($rows){require_once __DIR__.'/push.php';
  $b='';foreach($rows as $r)$b.='<a class="w-row" href="'.e($r['url']).'"><span class="w-ico" aria-hidden="true">'.e(GSZ_PUSH_KINDS[$r['kind']][2]??'•').'</span><span class="w-main"><strong>'.e($r['title']).'</strong><small>'.e(mb_strimwidth((string)$r['body'],0,60,'…')).'</small></span><span class="w-side"><small>'.e($ago((string)$r['created_at'])).'</small></span></a>';
  $w('Zuletzt benachrichtigt','benachrichtigungen.php#verlauf','Alle',$b);}}catch(Throwable $e){}
 // Letzte 3 Mails aus dem Posteingang (nur lesen, öffnet die Mail in der Zentrale; ungelesene fett)
 try{require_once __DIR__.'/mail_ui.php';$rows=$pdo->query("SELECT m.id,m.sender,m.subject,m.sent_at,m.seen FROM mail_messages m JOIN mail_folders f ON f.id=m.folder_id WHERE f.name='INBOX' AND m.active=1 ORDER BY COALESCE(m.sent_at,m.created_at) DESC,m.id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
  $b='';foreach($rows as $r)$b.='<a class="w-row w-mail'.($r['seen']?'':' is-unread').'" href="mail.php?id='.(int)$r['id'].'"><span class="w-main"><strong>'.($r['seen']?'':'<span class="sr-only">Ungelesen: </span>').e(gszMailName((string)$r['sender'])).'</strong><small>'.e(mb_strimwidth((string)$r['subject']!==''?(string)$r['subject']:'(ohne Betreff)',0,60,'…')).'</small></span><span class="w-side"><small>'.e(gszMailWhen($r['sent_at'])).'</small></span></a>';
  $w('Letzte Mails','mail.php','Alle',$b?:'<p class="w-empty">Noch keine Mails im Posteingang.</p>');}catch(Throwable $e){}
 return $h;
}
