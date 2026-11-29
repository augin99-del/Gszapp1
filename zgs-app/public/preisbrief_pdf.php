<?php
declare(strict_types=1);
// Schreiben zur Preisanpassung: alle (nicht ausgenommenen) Verträge eines Laufs oder ein einzelner Vertrag.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id'])){http_response_code(403);exit('Nicht angemeldet.');}
require_once dirname(__DIR__).'/private/sales.php';
try{$run=gszPriceRun($pdo,(int)($_GET['run']??0));if(!$run)throw new RuntimeException('Preis-Lauf nicht gefunden.');$c=(int)($_GET['contract']??0);
 $items=array_values(array_filter($run['items'],fn($i)=>$c?(int)$i['contract_id']===$c:!(int)$i['skipped']));if(!$items)throw new RuntimeException('Keine Schreiben.');$pdf=gszPriceLetterPdf($pdo,$run,$items);}
catch(Throwable $e){http_response_code(400);exit($e instanceof RuntimeException?$e->getMessage():'PDF konnte nicht erzeugt werden.');}
while(ob_get_level())ob_end_clean();header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="Preisanpassung-'.$run['effective_on'].'.pdf"');header('Cache-Control: no-store');echo $pdf;
