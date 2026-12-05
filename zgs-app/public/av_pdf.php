<?php
declare(strict_types=1);
// AV-Vertrag als PDF – für einen Kunden oder als leeres Muster.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id'])){http_response_code(403);exit('Nicht angemeldet.');}
require_once dirname(__DIR__).'/private/company.php';
$id=(int)($_GET['kunde']??0);$c=['name'=>'______________________________','billing_address'=>''];
if($id){$q=$pdo->prepare('SELECT * FROM customers WHERE id=?');$q->execute([$id]);$c=$q->fetch(PDO::FETCH_ASSOC);if(!$c){http_response_code(404);exit('Kunde nicht gefunden.');}}
try{$pdf=gszDpaPdf($pdo,$c);}catch(Throwable $e){http_response_code(500);exit('PDF konnte nicht erzeugt werden.');}
while(ob_get_level())ob_end_clean();header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="AV-Vertrag.pdf"');header('Cache-Control: no-store');echo $pdf;
