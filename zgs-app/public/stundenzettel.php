<?php
declare(strict_types=1);
// Stundenzettel eines Mitarbeiters für einen Monat (PDF, Grundlage für das Lohnbüro).
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id'])){http_response_code(403);exit('Nicht angemeldet.');}
require_once dirname(__DIR__).'/private/team.php';
try{$s=gszTimesheet($pdo,(int)($_GET['id']??0),(string)($_GET['monat']??''));$pdf=gszTimesheetPdf($pdo,$s);gszAudit($pdo,(int)$_SESSION['admin_id'],'timesheet_pdf',['worker'=>(int)$s['worker']['id'],'month'=>$s['month']]);}
catch(Throwable $e){http_response_code(400);exit($e instanceof InvalidArgumentException||$e instanceof RuntimeException?$e->getMessage():'PDF konnte nicht erzeugt werden.');}
$fn='Stundenzettel-'.preg_replace('/[^A-Za-z0-9]+/','-',iconv('UTF-8','ASCII//TRANSLIT',(string)$s['worker']['name'])?:'Mitarbeiter').'-'.$s['month'].'.pdf';
while(ob_get_level())ob_end_clean();header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="'.$fn.'"');header('Cache-Control: no-store');echo $pdf;
