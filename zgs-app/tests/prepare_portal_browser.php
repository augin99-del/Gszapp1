<?php
declare(strict_types=1);
// Browser-Fixture Portal: Vorführdaten (screens_fixture) + erstes Haus mit QR-Meldelink und Hausverwaltungs-Portal,
// zwei offenen und einer erledigten Mieter-Meldung; zweites Haus mit Portal ohne Meldungen (leerer Zustand). Alles erfunden.
if(PHP_SAPI!=='cli')exit(1);$argv=[__FILE__,dirname(__DIR__)];
ob_start();require __DIR__.'/dev/screens_fixture.php';ob_end_clean();
const GSZ_T_REPORT='MeldenTestLink0000000000000000AA';const GSZ_T_PORTAL='PortalTestLink0000000000000000BB';const GSZ_T_EMPTY='PortalLeerLink00000000000000000C';
$props=$p->query('SELECT id FROM properties ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
$p->prepare('INSERT INTO property_links(property_id,report_token,portal_token,report_since,portal_since) VALUES(?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()),(?,NULL,?,NULL,UTC_TIMESTAMP())')->execute([$props[0],GSZ_T_REPORT,GSZ_T_PORTAL,$props[1],GSZ_T_EMPTY]);
$d=$p->prepare("INSERT INTO defect_reports(property_id,location,message,contact,status,created_at,handled_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP()-INTERVAL ? HOUR,?)");
$d->execute([$props[0],'Treppenhaus','Licht defekt: 2. OG, Licht flackert','Frau Beispiel · 0176 1112223','neu',3,null]);
$d->execute([$props[0],'Eingang / Haustür','Tür / Schloss: Haustür schließt nicht richtig','Herr Muster · 0151 4445556','neu',26,null]);
$d->execute([$props[0],'Keller','Verschmutzung: Sperrmüll im Kellergang','Familie Test · 0170 7778889','erledigt',72,gmdate('Y-m-d H:i:s',time()-86400)]);
echo "Portal-Fixture bereit.\n";
