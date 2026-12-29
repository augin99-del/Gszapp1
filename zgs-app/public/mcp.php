<?php
declare(strict_types=1);
// Claude-Verbindung: nur mit gültigem Zugriffsschlüssel. Lesen; Neuanlegen von Aufgaben/Notizen nur mit Recht zentrale:aufgaben, Kontoauszüge nur mit zentrale:konto. Siehe private/widget_api.php, widget_write.php, widget_bank.php.
require dirname(__DIR__).'/private/web_public.php';require_once dirname(__DIR__).'/private/widget_api.php';date_default_timezone_set('Europe/Berlin');
$origin=(string)($_SERVER['HTTP_ORIGIN']??'');if($origin!==''&&!in_array($origin,GSZ_API_ORIGINS,true)){gszApiJson(['error'=>'forbidden'],403);exit;}
try{$base=gszApiBase();$pdo=gszWebPdo();if(!$pdo)throw new RuntimeException();$grant=gszApiGrant($pdo,gszApiHeader($_SERVER));$ok=$grant!==null;}catch(Throwable $e){gszApiJson(['error'=>'unavailable'],503);exit;}
if(!$ok){header('WWW-Authenticate: Bearer resource_metadata="'.$base.'/mcp_meta.php?d=resource", scope="'.implode(' ',GSZ_API_SCOPES).'"');gszApiJson(['error'=>'invalid_token'],401);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');gszApiJson(['error'=>'method_not_allowed'],405);exit;}
$raw=(string)file_get_contents('php://input',false,null,0,524289);
if(strlen($raw)>524288){gszApiJson(['error'=>'too_large'],413);exit;}
$msg=json_decode($raw,true,32);
if($msg===null){gszApiJson(['jsonrpc'=>'2.0','id'=>null,'error'=>['code'=>-32700,'message'=>'Parse error']],400);exit;}
$write=in_array(GSZ_API_SCOPE_WRITE,$grant['scopes'],true)?function(string $tool,array $args)use($pdo,$grant,$base):array{require_once dirname(__DIR__).'/private/widget_write.php';return gszClaudeWrite($pdo,$grant,$tool,$args,$base);}:null;
$bank=in_array(GSZ_API_SCOPE_BANK,$grant['scopes'],true)?function(array $args)use($pdo,$grant,$base):array{require_once dirname(__DIR__).'/private/widget_bank.php';return gszClaudeBank($pdo,$grant,$args,$base);}:null;
$answer=gszMcpHandle($msg,fn()=>gszApiOverview($pdo,$base),$write,$bank);
if($answer===null)http_response_code(202);else gszApiJson($answer,isset($answer['error'])&&$answer['id']===null?400:200);
// Nach der Antwort nachladen (wie beim Öffnen der Zentrale, gleich gedrosselt), damit der nächste Abruf frisch ist. Ohne FastCGI übernimmt das weiter der Wecker.
if(is_array($msg)&&($msg['method']??'')==='tools/call'&&(($msg['params']['name']??'')==='tagesueberblick')&&function_exists('fastcgi_finish_request')){
 fastcgi_finish_request();ignore_user_abort(true);@set_time_limit(90);
 try{require_once dirname(__DIR__).'/private/automation.php';$config=gszLoadConfig();foreach(['mail','heute'] as $job){try{gszAutomationOnOpen($pdo,$config,$job);}catch(Throwable $e){error_log('GSZ widget '.$job.': '.get_class($e));}}}catch(Throwable $e){error_log('GSZ widget refresh: '.get_class($e));}
}
