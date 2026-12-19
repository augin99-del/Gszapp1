<?php
declare(strict_types=1);
// Lese-Zugang für Claude (iPhone-Widget): nur mit gültigem Zugriffsschlüssel, nur lesen. Siehe private/widget_api.php.
require dirname(__DIR__).'/private/web_public.php';require_once dirname(__DIR__).'/private/widget_api.php';date_default_timezone_set('Europe/Berlin');
$origin=(string)($_SERVER['HTTP_ORIGIN']??'');if($origin!==''&&!in_array($origin,GSZ_API_ORIGINS,true)){gszApiJson(['error'=>'forbidden'],403);exit;}
try{$base=gszApiBase();$pdo=gszWebPdo();if(!$pdo)throw new RuntimeException();$ok=gszApiAuthorized($pdo,gszApiHeader($_SERVER));}catch(Throwable $e){gszApiJson(['error'=>'unavailable'],503);exit;}
if(!$ok){header('WWW-Authenticate: Bearer resource_metadata="'.$base.'/mcp_meta.php?d=resource", scope="'.GSZ_API_SCOPE.'"');gszApiJson(['error'=>'invalid_token'],401);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');gszApiJson(['error'=>'method_not_allowed'],405);exit;}
$raw=(string)file_get_contents('php://input',false,null,0,65537);
if(strlen($raw)>65536){gszApiJson(['error'=>'too_large'],413);exit;}
$msg=json_decode($raw,true,32);
if($msg===null){gszApiJson(['jsonrpc'=>'2.0','id'=>null,'error'=>['code'=>-32700,'message'=>'Parse error']],400);exit;}
$answer=gszMcpHandle($msg,fn()=>gszApiOverview($pdo,$base));
if($answer===null)http_response_code(202);else gszApiJson($answer,isset($answer['error'])&&$answer['id']===null?400:200);
// Nach der Antwort nachladen (wie beim Öffnen der Zentrale, gleich gedrosselt), damit der nächste Abruf frisch ist. Ohne FastCGI übernimmt das weiter der Wecker.
if(is_array($msg)&&($msg['method']??'')==='tools/call'&&function_exists('fastcgi_finish_request')){
 fastcgi_finish_request();ignore_user_abort(true);@set_time_limit(90);
 try{require_once dirname(__DIR__).'/private/automation.php';$config=gszLoadConfig();foreach(['mail','heute'] as $job){try{gszAutomationOnOpen($pdo,$config,$job);}catch(Throwable $e){error_log('GSZ widget '.$job.': '.get_class($e));}}}catch(Throwable $e){error_log('GSZ widget refresh: '.get_class($e));}
}
