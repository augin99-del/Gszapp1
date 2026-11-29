<?php
declare(strict_types=1);
// Unterschriftenliste für eine Unterweisung (Thema, Datum, ausgewählte Mitarbeiter + Leerzeilen).
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id'])){http_response_code(403);exit('Nicht angemeldet.');}
require_once dirname(__DIR__).'/private/team.php';
try{$day=(string)($_GET['day']??'');if($day==='')$day=gszTeamToday()->format('Y-m-d');$pdf=gszTrainingSheetPdf($pdo,(string)($_GET['topic']??''),$day,(array)($_GET['workers']??[]),mb_substr((string)($_GET['trainer']??''),0,120));}
catch(Throwable $e){http_response_code(400);exit($e instanceof InvalidArgumentException?$e->getMessage():'PDF konnte nicht erzeugt werden.');}
while(ob_get_level())ob_end_clean();header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="unterweisung.pdf"');header('Cache-Control: no-store');echo $pdf;
