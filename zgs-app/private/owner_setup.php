<?php
declare(strict_types=1);
/**
 * Einmalige Übernahme der Inhaber-Angaben vom 30.11.2026 (läuft beim ersten Öffnen von „Heute“ nach dem Update, danach nie wieder).
 * Überschreibt nur Werte, die noch leer sind oder auf dem alten Standard stehen – selbst geänderte Einstellungen bleiben.
 * Angaben des Inhabers: Firmenname, USt 19 % (netto + USt), Google-Unternehmensprofil, BKS direkt, Anfahrt 15 km inkl. + 1 €/km,
 * Bürozeiten Mo–Fr 8–17, Sa 9–12. Festpreise Mieterwechsel und Fristen-Daten: Vorschlag (vom Inhaber freigegeben), änderbar.
 */
require_once __DIR__.'/leads.php';
const GSZ_OWNER_SETUP_VERSION='2026-11-30';
const GSZ_OWNER_VALUES=[
 'company'=>['Gebäudeservice Zentrum',['','Zentrum Gebäudeservice']],
 'contract_vat'=>['zzgl',['']],'calc_vat'=>['zzgl',['']],
 'google_profile_url'=>['https://maps.app.goo.gl/Hij2GyRu8QrQTALj7',['']],
 'lock_dealer'=>['BKS direkt (Hersteller)',['']],
 'lock_free_km'=>['15',['']],'lock_km_cents'=>['100',['']],
 'mw_price_cleaning'=>['24900',['']],'mw_price_cylinder'=>['11900',['']],'mw_price_handover'=>['5900',['']],
 'oncall_office_from'=>['08:00',['','07:00']],'oncall_office_to'=>['17:00',['','18:00']],'oncall_sat_from'=>['09:00',['']],'oncall_sat_to'=>['12:00',['']],
];
/** Rückgabe: Liste der geänderten Schlüssel (leer, wenn schon gelaufen). */
function gszOwnerSetupApply(PDO $pdo,?DateTimeImmutable $today=null):array {
 if(gszSetting($pdo,'owner_setup_done')===GSZ_OWNER_SETUP_VERSION)return [];$changed=[];
 $q=$pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?');
 foreach(GSZ_OWNER_VALUES as $k=>[$v,$replaceable]){$q->execute([$k]);$cur=$q->fetchColumn();if($cur===false||in_array((string)$cur,$replaceable,true)){gszSettingSet($pdo,$k,$v);$changed[]=$k;}}
 try{require_once __DIR__.'/company.php';if(gszCompanyReady($pdo)&&gszDeadlineSeed($pdo,$today))$changed[]='fristen';}catch(Throwable $e){error_log('GSZ owner setup deadlines: '.$e->getMessage());}
 gszSettingSet($pdo,'owner_setup_done',GSZ_OWNER_SETUP_VERSION);gszAudit($pdo,null,'owner_setup_applied',['changed'=>$changed]);return $changed;
}
