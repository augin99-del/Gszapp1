<?php
declare(strict_types=1);
// Öffentliche Beschreibung des Lese-Zugangs (keine Daten, keine Schlüssel). /.well-known/… wird per .htaccess hierher geleitet.
require dirname(__DIR__).'/private/web_public.php';require_once dirname(__DIR__).'/private/widget_api.php';
try{$base=gszApiBase();}catch(Throwable $e){gszApiJson(['error'=>'invalid_host'],400);exit;}
$d=$_GET['d']??'';if($d==='resource')gszApiJson(gszApiResourceMeta($base));elseif($d==='server')gszApiJson(gszApiServerMeta($base));else gszApiJson(['error'=>'not_found'],404);
