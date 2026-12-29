<?php
declare(strict_types=1);
// Anschreiben Türöffnung als Brief: ein Kontakt (?id=) oder alle noch nicht angeschriebenen Gerichtsvollzieher.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id'])){http_response_code(403);exit('Nicht angemeldet.');}
require_once dirname(__DIR__).'/private/lock_outreach.php';
try{$id=(int)($_GET['id']??0);$list=$id?[gszProspect($pdo,$id)]:array_values(array_filter(gszOutreachList($pdo),fn($p)=>gszOutreachGroup($p)==='Gerichtsvollzieher'&&$p['status']==='neu'));
 if(!$list)throw new RuntimeException('Keine offenen Gerichtsvollzieher in der Liste.');$pdf=gszOutreachLetterPdf($pdo,$list);}
catch(Throwable $e){http_response_code(400);exit($e instanceof RuntimeException?e($e->getMessage()):'PDF konnte nicht erzeugt werden.');}
while(ob_get_level())ob_end_clean();header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="Anschreiben-Tueroeffnung.pdf"');header('Cache-Control: no-store');echo $pdf;
