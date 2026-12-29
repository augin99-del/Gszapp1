<?php
declare(strict_types=1);
/**
 * Akquise Schlüsseldienst: Kontakte (Gerichtsvollzieher, Hausnotruf, Behörden …), Anschreiben und Startplan als Aufgaben.
 * Kein eigenes Schema: nutzt `prospects` (Schema 520) und erkennt den Bereich am Feld „Woher bekannt“ (source beginnt mit „Schlüsseldienst“).
 * Die Startkontakte sind öffentliche Zentralnummern von Behörden/Einrichtungen (Stand 29.12.2026), keine Personendaten.
 */
require_once __DIR__.'/sales.php';require_once __DIR__.'/operations.php';require_once __DIR__.'/lock_flow.php';
const GSZ_OUTREACH_GROUPS=['Gerichtsvollzieher','Amtsgericht','Hausnotruf','Behörde','Pflegedienst','Betreuer und Nachlasspfleger','Bestatter','Hausverwaltung'];
/** Name, Gruppe, Telefon, E-Mail, Adresse, Ort, Notiz, Nachfassen in x Tagen nach dem Start (null = nicht) */
const GSZ_OUTREACH_CONTACTS=[
 ['Amtsgericht Gütersloh','Amtsgericht','05241 103-33','','Friedrich-Ebert-Str. 30, 33330 Gütersloh','Gütersloh','Nach der Gerichtsvollzieher-Verteilerstelle fragen. Zuständig für Gütersloh, Harsewinkel, Verl.',null],
 ['Amtsgericht Rheda-Wiedenbrück','Amtsgericht','05242 9278-0','','Ostenstr. 3, 33378 Rheda-Wiedenbrück','Rheda-Wiedenbrück','Nach der Gerichtsvollzieher-Verteilerstelle fragen. Zuständig für Rheda-Wiedenbrück, Rietberg, Langenberg, Herzebrock-Clarholz.',null],
 ['DRK Hausnotruf Gütersloh','Hausnotruf','05241 9886-10','hausnotruf@drk-guetersloh.de','Verler Str. 6, 33332 Gütersloh','Gütersloh','Nach der Leitung Hausnotruf fragen.',17],
 ['Kreispolizeibehörde Gütersloh','Behörde','05241 869-0','','Herzebrocker Str. 142, 33334 Gütersloh','Gütersloh','Fragen, wer Schlüsseldienste beauftragt und ob es eine Liste gibt.',21],
 ['Feuerwehr Gütersloh (Zentrale der Stadt)','Behörde','05241 82-1','','Berliner Str. 70, 33330 Gütersloh','Gütersloh','Mit der Leitung der Feuerwehr verbinden lassen.',21],
 ['Kreis Gütersloh (Leitstelle und Betreuungsstelle)','Behörde','05241 85-0','','Herzebrocker Str. 140, 33334 Gütersloh','Gütersloh','Abteilung Bevölkerungsschutz (Leitstelle) und Betreuungsstelle (gesetzliche Betreuer) erfragen.',22],
];
/** Arbeitstag ab Start (0 = Starttag), Titel, Minuten, Notiz */
const GSZ_OUTREACH_TASKS=[
 [0,'Amtsgerichte anrufen: Namen der Gerichtsvollzieher holen',30,"Amtsgericht Gütersloh 05241 103-33\nAmtsgericht Rheda-Wiedenbrück 05242 9278-0\nNach der Gerichtsvollzieher-Verteilerstelle fragen: Namen, Bezirke, Anschrift, Sprechzeiten.\nDanach jeden unter Vertrieb → Schlüsseldienst eintragen."],
 [1,'Schließzylinder in gängigen Längen fürs Auto besorgen',45,'Das Anschreiben verspricht den Zylindertausch direkt vor Ort.'],
 [2,'Anschreiben an die Gerichtsvollzieher rausschicken',45,'Vertrieb → Schlüsseldienst: Kontakt öffnen, dann Mail oder Brief (PDF). „Alle Briefe“ druckt sie in einem Rutsch.'],
 [3,'DRK Hausnotruf anrufen',15,"05241 9886-10, nach der Leitung Hausnotruf fragen.\nAngebot: Türöffnung rund um die Uhr."],
 [5,'Polizei und Feuerwehr Gütersloh anrufen',30,"Polizei 05241 869-0 (nicht 110)\nFeuerwehr über die Stadt 05241 82-1 (nicht 112)\nFragen: Wer beauftragt Schlüsseldienste, gibt es eine Liste?"],
 [6,'Kreis Gütersloh anrufen: Leitstelle und Betreuungsstelle',20,'05241 85-0. Leitstelle: Abteilung Bevölkerungsschutz. Betreuungsstelle: Kontakt zu gesetzlichen Betreuern.'],
 [8,'Bei den Gerichtsvollziehern nachfassen',45,'Am besten in deren Sprechstunde. Uni-Zeit bis etwa 9:30 Uhr offen ansprechen.'],
];
function gszOutreachIs(array $p):bool {return str_starts_with((string)$p['source'],'Schlüsseldienst');}
function gszOutreachGroup(array $p):string {return trim(explode(':',(string)$p['source'],2)[1]??'');}
function gszOutreachList(PDO $pdo):array {return $pdo->query("SELECT * FROM prospects WHERE source LIKE 'Schlüsseldienst%' ORDER BY status IN('kunde','kein_interesse'),next_on IS NULL,next_on,name LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);}
function gszOutreachAdd(PDO $pdo,int $admin,array $in):int {
 $g=(string)($in['group']??'');if(!in_array($g,GSZ_OUTREACH_GROUPS,true))throw new InvalidArgumentException('Gruppe unbekannt.');
 return gszProspectSave($pdo,$admin,['kind'=>'sonstiges','source'=>'Schlüsseldienst: '.$g]+$in);
}
/** Nächster Montag (heute, wenn heute Montag ist). */
function gszOutreachDefaultStart(?DateTimeImmutable $today=null):string {return ($today??gszSalesToday())->modify('monday')->format('Y-m-d');}
/** n-ter Arbeitstag (Mo–Fr, ohne Feiertage NRW) ab Start. */
function gszOutreachDay(DateTimeImmutable $start,int $n):string {
 $d=$start;$free=fn(DateTimeImmutable $x)=>(int)$x->format('N')>5||gszIsNrwHoliday($x)!==null;while($free($d))$d=$d->modify('+1 day');
 while($n-->0){do{$d=$d->modify('+1 day');}while($free($d));}return $d->format('Y-m-d');
}
/** Startplan genau einmal übernehmen: Kontakte + Aufgaben, alles oder nichts. Vorhandene Kontakte bleiben unverändert. */
function gszOutreachStart(PDO $pdo,int $admin,string $start,?DateTimeImmutable $today=null):array {
 $date=gszSalesDate($start,'Start');if($date===null)throw new InvalidArgumentException('Start fehlt.');if($date<($today??gszSalesToday())->format('Y-m-d'))throw new InvalidArgumentException('Der Start liegt in der Vergangenheit.');
 $day=new DateTimeImmutable($date,new DateTimeZone('Europe/Berlin'));
 return opsTransaction($pdo,function()use($pdo,$admin,$day){
  $q=$pdo->prepare("INSERT IGNORE INTO app_settings(setting_key,setting_value) VALUES('lock_outreach_started',?)");$q->execute([$day->format('Y-m-d')]);if($q->rowCount()!==1)throw new RuntimeException('Der Startplan ist schon übernommen.');
  $has=$pdo->prepare('SELECT 1 FROM prospects WHERE name=? AND place=?');$contacts=0;
  foreach(GSZ_OUTREACH_CONTACTS as [$name,$group,$phone,$email,$address,$place,$note,$follow]){$has->execute([$name,$place]);if($has->fetchColumn())continue;
   gszOutreachAdd($pdo,$admin,['group'=>$group,'name'=>$name,'phone'=>$phone,'email'=>$email,'address'=>$address,'place'=>$place,'note'=>$note,'next_on'=>$follow===null?'':$day->modify('+'.$follow.' days')->format('Y-m-d')]);$contacts++;}
  $ins=$pdo->prepare('INSERT INTO tasks(title,due_date,notes,duration_minutes,plan_locked) VALUES(?,?,?,?,1)');
  foreach(GSZ_OUTREACH_TASKS as [$n,$title,$min,$note]){$row=['title'=>$title,'due_date'=>gszOutreachDay($day,$n),'notes'=>$note,'duration_minutes'=>$min];$ins->execute(array_values($row));opsEvent($pdo,$admin,'task',(int)$pdo->lastInsertId(),'created',[],$row);}
  return ['contacts'=>$contacts,'tasks'=>count(GSZ_OUTREACH_TASKS)];});
}
/** Brief (eine Seite je Kontakt) mit demselben Text wie die Mail-Vorlage. */
function gszOutreachLetterPdf(PDO $pdo,array $contacts):string {
 require_once __DIR__.'/service_pdf.php';$co=gszSetting($pdo,'company');$from=gszSetting($pdo,'company_address');$p=gszPdfNew($co.' · Türöffnung');
 foreach($contacts as $c){[$subject,$body]=gszProspectMailText($pdo,$c,'tueroeffnung');$p->AddPage();$p->SetFillColor(11,110,79);$p->Rect(0,0,210,10,'F');$p->SetY(16);
  $p->para(5,trim($co.' · '.str_replace("\n",' · ',$from),' ·'),8,'L',[91,107,120]);$p->Ln(4);$p->para(5.5,(string)$c['name'],11);
  foreach(array_filter(array_map('trim',preg_split('/\R|,/',(string)$c['address'])?:[])) as $l)$p->para(5.5,$l,11);
  $p->Ln(8);$p->para(5.5,gszSalesToday()->format('d.m.Y'),10,'R');$p->Ln(4);$p->para(7,$subject,13);$p->Ln(3);
  foreach(explode("\n",$body) as $l){if(trim($l)==='')$p->Ln(3);else $p->para(5.5,$l,11);}}
 return $p->Output('S');
}
