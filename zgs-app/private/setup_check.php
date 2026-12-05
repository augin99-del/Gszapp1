<?php
declare(strict_types=1);
/**
 * Einrichtungs-Checkliste „Was fehlt noch?“ und Ordnung der Hinweise auf „Heute“ (Jetzt / Diese Woche / Zur Info).
 * Nur Lesen – nichts wird automatisch geändert. Jeder Punkt: [key, Gruppe, Titel, erledigt?, Hinweis, Link].
 */
require_once __DIR__.'/leads.php';
function gszSetupCount(PDO $pdo,string $sql):int {try{return (int)$pdo->query($sql)->fetchColumn();}catch(Throwable $e){return -1;}}
function gszSetupMarker(PDO $pdo,string $v):bool {try{$q=$pdo->prepare('SELECT COUNT(*) FROM app_migrations WHERE version=?');$q->execute([$v]);return (bool)$q->fetchColumn();}catch(Throwable $e){return false;}}
function gszSetupItems(PDO $pdo):array {
 $s=fn(string $k)=>trim(gszSetting($pdo,$k));$o=[];
 $add=function(string $k,string $g,string $t,bool $ok,string $hint,string $url)use(&$o){$o[]=[$k,$g,$t,$ok,$hint,$url];};
 // Firma
 $add('firma','Firma','Firmendaten für Verträge und Briefe',$s('company')!==''&&$s('company_address')!==''&&$s('company_email')!=='',($s('company_address')===''?'Anschrift fehlt. ':'').($s('company_email')===''?'E-Mail fehlt.':'').($s('company_taxid')===''?' Steuernummer/USt-ID fehlt (für Rechnungen in Lexware ohnehin nötig).':''),'vertraege.php#firma');
 $add('telefon','Firma','Telefon für Aushang, Karten und Mails',$s('company_phone')!=='','','leads.php');
 $add('bewertung','Firma','Google-Bewertungslink',$s('review_url')!=='','Für die Bewertungsbitte nach Türöffnung und 4 Wochen nach Vertragsbeginn.','leads.php');
 $dl=gszSetupMarker($pdo,'530_firma')?gszSetupCount($pdo,"SELECT COUNT(*) FROM company_deadlines WHERE active=1 AND row_version=0 AND note LIKE 'Datum geschätzt%'"):0;
 $add('fristen','Firma','Fristen mit echten Daten',$dl<=0,$dl>0?$dl.' Fristen haben noch ein geschätztes Datum – mit Police/Plakette abgleichen und einmal speichern.':'','firma.php');
 // Technik
 $tick=$s('tick_last');$add('wecker','Technik','Wecker läuft (alle 15 Minuten)',$tick!==''&&strtotime($tick.' UTC')>time()-3600,'Ohne Wecker keine Sicherung, kein Mail-Abruf im Hintergrund, keine Push-Erinnerungen. Einrichten bei cron-job.org mit dem Link unter Benachrichtigungen.','benachrichtigungen.php');
 $add('push','Technik','Push auf dem iPhone eingeschaltet',gszSetupCount($pdo,'SELECT COUNT(*) FROM push_subscriptions WHERE fail_count<20')>0,'Benachrichtigungen → „Dieses Gerät anmelden“ (iPhone: Zentrale zuerst zum Home-Bildschirm hinzufügen).','benachrichtigungen.php');
 $add('mail','Technik','Postfach verbunden',gszSetupCount($pdo,'SELECT COUNT(*) FROM mail_folders WHERE last_sync IS NOT NULL')>0,'','connections.php');
 $dlb=$s('backup_dl_last');$add('sicherung','Technik','Sicherung einmal im Monat herunterladen',$dlb!==''&&strtotime($dlb.' UTC')>time()-35*86400,'Eine Kopie gehört auf deinen Rechner oder USB-Stick – nicht nur auf den Server.','sicherung.php');
 // Objekte
 $props=gszSetupCount($pdo,'SELECT COUNT(*) FROM properties');
 if($props>0&&gszSetupMarker($pdo,'510_team')){$wi=gszSetupCount($pdo,"SELECT COUNT(*) FROM properties WHERE COALESCE(worker_info,'')=''");$add('helferinfo','Objekte','Infos für Helfer je Objekt',$wi===0,$wi>0?$wi.' von '.$props.' Objekten ohne „Zugang & Besonderheiten“.':'','objects.php');}
 if($props>0&&gszSetupMarker($pdo,'430_service')){$qr=gszSetupCount($pdo,'SELECT COUNT(*) FROM properties p LEFT JOIN property_links l ON l.property_id=p.id WHERE l.report_token IS NULL');$add('qr','Objekte','QR-Aushang für Mieter-Meldungen',$qr===0,$qr>0?$qr.' Objekte ohne QR-Code.':'','haeuser.php');}
 if($props>0&&gszSetupMarker($pdo,'450_vertraege')){$ct=gszSetupCount($pdo,"SELECT COUNT(*) FROM property_contracts WHERE status='entwurf'");$add('vertraege','Objekte','Verträge abgeschlossen',$ct===0,$ct>0?$ct.' Vertragsentwürfe offen – Preis eintragen, verschicken oder als unterschrieben markieren.':'','vertraege.php?f=entwurf');}
 // Team
 $wk=gszSetupCount($pdo,'SELECT COUNT(*) FROM operations_workers WHERE active=1');$add('team','Team','Mitarbeiter angelegt',$wk>0,'Auch Aushilfen und Subunternehmer – dann können Termine zugeteilt und umverteilt werden.','workers.php?new=1');
 if($wk>0&&gszSetupMarker($pdo,'430_service')){$acc=gszSetupCount($pdo,'SELECT COUNT(*) FROM operations_workers w JOIN worker_accounts a ON a.worker_id=w.id WHERE w.active=1 AND a.active=1');$add('helferapp','Team','Helfer-App-Zugänge',$acc>=$wk,$acc<$wk?($wk-$acc).' Mitarbeiter ohne Helfer-App-Zugang.':'','workers.php');}
 if($wk>0&&gszSetupMarker($pdo,'510_team')){require_once __DIR__.'/team.php';$miss=0;foreach(gszTeamWorkers($pdo) as $w)foreach(gszTrainingState($pdo,$w) as $x)if(in_array($x['state'],['fehlt','faellig'],true))$miss++;$add('unterweisung','Team','Unterweisungen eingetragen',$miss===0,$miss>0?$miss.' Pflicht-Unterweisungen fehlen oder sind fällig.':'','team.php#unterweisung');}
 // Vertrieb & Preise
 if(gszSetupMarker($pdo,'520_vertrieb'))$add('hv','Vertrieb','Hausverwaltungen in der Liste',gszSetupCount($pdo,'SELECT COUNT(*) FROM prospects')>0,'Liste aus Excel einfügen – dann zeigt „Heute“ jede Woche, wer dran ist.','vertrieb.php');
 $add('untergrenze','Vertrieb','Untergrenze €/Stunde für die Rentabilität',$s('control_min_rate')!==''||$s('calc_rate')!=='','Was eine Arbeitsstunde mindestens bringen muss (Lohn, Fahrzeug, Material, Gewinn).','steuerung.php?tab=rentabilitaet#einstellungen');
 if(gszSetupMarker($pdo,'530_firma')){$av=gszSetupCount($pdo,"SELECT COUNT(DISTINCT c.customer_id) FROM property_contracts c LEFT JOIN customer_dpa d ON d.customer_id=c.customer_id WHERE c.status='aktiv' AND c.customer_kind='business' AND c.customer_id IS NOT NULL AND d.signed_on IS NULL");$add('av','Vertrieb','AV-Verträge mit Hausverwaltungen',$av<=0,$av>0?$av.' Firmenkunden ohne unterschriebenen AV-Vertrag.':'','firma.php?tab=av');}
 return $o;
}
function gszSetupSummary(PDO $pdo):array {$i=gszSetupItems($pdo);$done=count(array_filter($i,fn($x)=>$x[3]));return ['items'=>$i,'done'=>$done,'total'=>count($i)];}
function gszSetupAttention(PDO $pdo):array {
 if(gszSetting($pdo,'setup_hidden')==='1')return [];try{$s=gszSetupSummary($pdo);}catch(Throwable $e){return [];}
 return $s['done']<$s['total']?[['einrichtung.php','Einrichtung: '.$s['done'].' von '.$s['total'].' erledigt – '.($s['total']-$s['done']).' Punkt'.($s['total']-$s['done']===1?'':'e').' offen']]:[];
}
/** Hinweise auf „Heute“ ordnen: jetzt erledigen · diese Woche · zur Info. Reihenfolge innerhalb einer Gruppe bleibt. */
function gszAttentionGroups(array $items):array {
 $g=['now'=>[],'week'=>[],'info'=>[]];
 foreach($items as $it){$t=mb_strtolower((string)$it[1]);
  $k=preg_match('/(abgelaufen|problem|stimmt nicht|neue anfrage|neue mieter-meldung|neue bewerbung|rückruf fällig|heute|ist abwesend|vortag|nicht abgeschlossen|niemand eingetragen|überbucht|probetag .* morgen|unter deiner untergrenze|fehlt oder ist|fehlen oder sind|noch keine datensicherung|mail-passwort)/u',$t)?'now'
   :(preg_match('/(neue mails?$|^\d+ neue mails|bewertung|danke|empfehlung|vertrieb diese woche|einrichtung:|ranking|zur info)/u',$t)?'info':'week');
  $g[$k][]=$it;}
 return $g;
}
