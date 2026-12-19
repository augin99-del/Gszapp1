<?php
declare(strict_types=1);
// Claude meldet sich als Programm an. Speichert nichts und gibt keinen Zugriff; den gibt erst der Inhaber auf mcp_authorize.php.
require dirname(__DIR__).'/private/web_public.php';require_once dirname(__DIR__).'/private/widget_api.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');gszApiJson(['error'=>'method_not_allowed'],405);exit;}
$in=json_decode((string)file_get_contents('php://input',false,null,0,16384),true,8);
try{gszApiJson(gszApiRegister(is_array($in)?$in:[]),201);}catch(GszApiError $e){gszApiJson(['error'=>$e->oauth,'error_description'=>$e->getMessage()],$e->http);}
