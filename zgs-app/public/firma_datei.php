<?php
declare(strict_types=1);
// Dokument zu einer Frist (nur angemeldet).
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id'])){http_response_code(403);exit('Nicht angemeldet.');}
require_once dirname(__DIR__).'/private/company.php';
try{$d=gszDeadline($pdo,(int)($_GET['id']??0));$f=$d['file_stored']?gszDlFileDir().'/'.basename((string)$d['file_stored']):'';if($f===''||!is_file($f))throw new RuntimeException('Kein Dokument.');}
catch(Throwable $e){http_response_code(404);exit('Kein Dokument.');}
while(ob_get_level())ob_end_clean();header('Content-Type: '.(in_array($d['file_mime'],['application/pdf','image/jpeg','image/png'],true)?$d['file_mime']:'application/octet-stream'));
header('Content-Disposition: inline; filename="'.preg_replace('/[^A-Za-z0-9._-]+/','_',(string)$d['file_name']).'"');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');readfile($f);
