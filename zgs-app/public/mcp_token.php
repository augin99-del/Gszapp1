<?php
declare(strict_types=1);
// Tauscht den einmaligen Code gegen Schlüssel und erneuert sie. Nur Hash-Werte werden gespeichert.
require dirname(__DIR__).'/private/web_public.php';require_once dirname(__DIR__).'/private/widget_api.php';
header('Pragma: no-cache');if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');gszApiJson(['error'=>'invalid_request'],405);exit;}
try{gszApiJson(gszApiToken($_POST,gszApiBase()));}
catch(GszApiError $e){gszApiJson(['error'=>$e->oauth,'error_description'=>$e->getMessage()],$e->http);}
catch(Throwable $e){error_log('GSZ widget token: '.get_class($e));gszApiJson(['error'=>'temporarily_unavailable'],503);}
