<?php
declare(strict_types=1);
// Lese-Zugang für das iPhone-Widget: Zeitfenster, Anmeldung, PKCE, einmaliger Code, Erneuern/Sperren, Passwortwechsel, Datenumfang, MCP. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});date_default_timezone_set('Europe/Berlin');
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/widget_api.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_widget_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
if(is_file(gszApiFile()))throw new RuntimeException('Vorhandene Verbindungen: Test nur in einer leeren Arbeitskopie.');
register_shutdown_function(static function():void{foreach(['claude-zugang.json','claude-zugang.lock'] as $f)@unlink(dirname(gszApiFile()).'/'.$f);@rmdir(dirname(gszApiFile()));});
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function wi(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function wiBad(callable $f,string $s,?string $code=null):void{$hit=null;try{$f();}catch(GszApiError $e){$hit=$e->oauth;}catch(RuntimeException $e){$hit='runtime';}wi($hit!==null&&($code===null||$hit===$code),$s.' ('.($hit??'kein Fehler').')');}
gszInstallFresh($p);$tables=count($p->query('SHOW TABLES')->fetchAll());$pass='Synthetic-Widget-Only!';$ip='127.0.1.'.random_int(1,250);$mail='widget'.random_int(1000,9999).'@example.invalid';
$p->prepare('INSERT INTO admins(email,password_hash) VALUES(?,?)')->execute([$mail,password_hash($pass,PASSWORD_DEFAULT)]);
$base='https://zentrale.example.invalid';$cb=GSZ_API_REDIRECTS[0];$t=time();
// Adressen
wi(gszApiBase(['HTTP_HOST'=>'Zentrale.example.invalid','SCRIPT_NAME'=>'/mcp.php'])===$base,'base at root');wi(gszApiBase(['HTTP_HOST'=>'x.invalid','SCRIPT_NAME'=>'/a/mcp.php'])==='https://x.invalid/a','base in folder');
wiBad(fn()=>gszApiBase(['HTTP_HOST'=>'x.invalid/"><script>','SCRIPT_NAME'=>'/mcp.php']),'bad host refused');
wi(gszApiResourceMeta($base)['resource']===$base.'/mcp.php'&&gszApiResourceMeta($base)['authorization_servers']===[$base]&&gszApiServerMeta($base)['issuer']===$base,'metadata');
// Registrierung: nur Claude
wi(gszApiRegister(['redirect_uris'=>[$cb]])['client_id']===GSZ_API_CLIENT,'register claude');wiBad(fn()=>gszApiRegister(['redirect_uris'=>[$cb,'https://evil.invalid/cb']]),'register foreign','invalid_redirect_uri');wiBad(fn()=>gszApiRegister([]),'register empty','invalid_redirect_uri');
wi(!is_file(gszApiFile()),'register stores nothing');
$pk=function():array{$v=gszApiSecret().'abc';return [$v,rtrim(strtr(base64_encode(hash('sha256',$v,true)),'+/','-_'),'=')];};
$req=fn(string $c)=>['response_type'=>'code','client_id'=>GSZ_API_CLIENT,'redirect_uri'=>$GLOBALS['cb'],'code_challenge'=>$c,'code_challenge_method'=>'S256','state'=>'s&1','resource'=>$GLOBALS['base'].'/mcp.php'];
[$v,$c]=$pk();
// Anfrageprüfung
wiBad(fn()=>gszApiClientCheck(['redirect_uri'=>'https://evil.invalid']+$req($c)),'foreign redirect','invalid_request');wiBad(fn()=>gszApiRequestCheck(['code_challenge_method'=>'plain']+$req($c),$base),'plain PKCE','invalid_request');wiBad(fn()=>gszApiRequestCheck(['resource'=>'https://evil.invalid/mcp.php']+$req($c),$base),'foreign resource','invalid_target');
wi(gszApiRedirect($cb,['code'=>'x'],$req($c),$base)===$cb.'?code=x&state=s%261&iss='.rawurlencode($base),'state round trip');
// Ohne Freigabe kein Verbinden, auch mit richtigem Passwort
wiBad(fn()=>gszApiApprove($p,$req($c),$base,$mail,$pass,$ip),'window closed');
gszApiOpenWindow($t);wi(gszApiWindowOpen($t+899)&&!gszApiWindowOpen($t+900),'window 15 minutes');wi((fileperms(gszApiFile())&0777)===0600,'file 0600');
wiBad(fn()=>gszApiApprove($p,$req($c),$base,$mail,'falsch',$ip),'wrong password');wiBad(fn()=>gszApiApprove($p,$req($c),$base,$mail,$pass,$ip,$t+901),'expired window');
$code=gszApiApprove($p,$req($c),$base,$mail,$pass,$ip);wi(!gszApiWindowOpen(),'window closes after connect');
$tok=fn(array $x=[])=>$x+['grant_type'=>'authorization_code','client_id'=>GSZ_API_CLIENT,'redirect_uri'=>$GLOBALS['cb'],'resource'=>$GLOBALS['base'].'/mcp.php'];
$a=gszApiToken($tok(['code'=>$code,'code_verifier'=>$v]),$base);wi(strlen($a['access_token'])===43&&$a['expires_in']===3600,'token issued');
$raw=file_get_contents(gszApiFile());wi(!str_contains($raw,$a['access_token'])&&!str_contains($raw,$a['refresh_token'])&&!str_contains($raw,$code),'only hashes stored');
wiBad(fn()=>gszApiToken($tok(['code'=>$code,'code_verifier'=>$v]),$base),'code single use','invalid_grant');
$bear=fn(string $x)=>'Bearer '.$x;wi(gszApiAuthorized($p,$bear($a['access_token'])),'access works');wi(!gszApiAuthorized($p,$bear($a['refresh_token']))&&!gszApiAuthorized($p,'')&&!gszApiAuthorized($p,$bear(gszApiSecret()))&&!gszApiAuthorized($p,'Basic abc'),'other tokens refused');wi(!gszApiAuthorized($p,$bear($a['access_token']),$t+3700),'access expires');
// Falscher Verifier verbraucht den Code
gszApiOpenWindow();[$v2,$c2]=$pk();$code2=gszApiApprove($p,$req($c2),$base,$mail,$pass,$ip);wiBad(fn()=>gszApiToken($tok(['code'=>$code2,'code_verifier'=>$v]),$base),'wrong verifier','invalid_grant');wiBad(fn()=>gszApiToken($tok(['code'=>$code2,'code_verifier'=>$v2]),$base),'code burned','invalid_grant');
// Erneuern: verlorene Antwort darf wiederholt werden, Wiederverwendung nach Nutzung sperrt
$ref=fn(string $r)=>['grant_type'=>'refresh_token','refresh_token'=>$r,'client_id'=>GSZ_API_CLIENT];
$b=gszApiToken($ref($a['refresh_token']),$base);wi(gszApiAuthorized($p,$bear($a['access_token'])),'old access valid until expiry');
$b2=gszApiToken($ref($a['refresh_token']),$base);wi($b2['refresh_token']!==$b['refresh_token'],'lost answer retry');wi(gszApiAuthorized($p,$bear($b2['access_token'])),'retried access works');
wiBad(fn()=>gszApiToken($ref($a['refresh_token']),$base),'reuse after use','invalid_grant');wi(!gszApiAuthorized($p,$bear($b2['access_token']))&&!gszApiRead()['grants'],'reuse revokes connection');wiBad(fn()=>gszApiToken($ref($b2['refresh_token']),$base),'revoked refresh','invalid_grant');
$connect=function()use($p,$pk,$req,$base,$mail,&$pass,$ip,$tok):array{gszApiOpenWindow();[$v,$c]=$pk();$code=gszApiApprove($p,$req($c),$base,$mail,$pass,$ip);return gszApiToken($tok(['code'=>$code,'code_verifier'=>$v]),$base);};
$all=[];for($i=0;$i<4;$i++)$all[]=$connect();wi(count(gszApiRead()['grants'])===3,'at most 3 connections');
wiBad(fn()=>gszApiToken($ref($all[3]['refresh_token']),$base,time()+GSZ_API_REFRESH_TTL+1),'unused 180 days','invalid_grant');wi(!gszApiRead()['grants'],'expired removed');
$x=$connect();wi(gszApiRevoke((string)array_key_first(gszApiRead()['grants']))&&!gszApiAuthorized($p,$bear($x['access_token'])),'owner revokes');
$x=$connect();$pass='Other-Synthetic-Pass!';$p->prepare('UPDATE admins SET password_hash=? WHERE email=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$mail]);wi(!gszApiAuthorized($p,$bear($x['access_token']))&&!gszApiRead()['grants'],'password change ends connection');
wiBad(fn()=>gszApiToken(['grant_type'=>'client_credentials'],$base),'grant type','unsupported_grant_type');wiBad(fn()=>gszApiToken(['grant_type'=>['x']],$base),'array input','invalid_request');
// Fehlversuche von wechselnden Adressen schließen das Fenster
gszApiOpenWindow();for($i=1;$i<=GSZ_API_MAX_FAILS;$i++)wiBad(fn()=>gszApiApprove($p,$req($c),$base,$mail,'falsch','127.2.'.random_int(0,250).'.'.$i),'guess '.$i);wi(!gszApiWindowOpen(),'window closes after guesses');
// Daten
$now=new DateTimeImmutable('2026-12-19 16:30:00',new DateTimeZone('UTC'));$d='2026-12-19';$m='2026-12-20';
$e=gszApiOverview($p,$base,$now);wi($e['heute']['eintraege']===[]&&$e['mails']['eingerichtet']===false&&$e['ueberfaellig']===0,'empty state');
$p->exec("INSERT INTO properties(name,address) VALUES('Haus Beispiel','Geheimweg 7, 33330 Gütersloh')");$o=(int)$p->lastInsertId();
$ins=$p->prepare('INSERT INTO tasks(property_id,title,due_date,done,start_time,notes) VALUES(?,?,?,?,?,?)');$ins->execute([$o,"Restmüll und Biotonne\nrausstellen",$d,0,null,'GEHEIME NOTIZ']);$ins->execute([$o,'Treppenhaus reinigen',$d,1,null,null]);$ins->execute([null,str_repeat('ü',190),$d,0,'10:30:00',null]);$ins->execute([$o,'Alt',"2026-12-18",0,null,null]);$ins->execute([$o,'Morgen',$m,0,null,null]);
$p->prepare('INSERT INTO planning_appointments(day,start_time,end_time,title,address) VALUES(?,?,?,?,?)')->execute([$d,'14:00','14:30','Besichtigung','GEHEIMADRESSE']);
$p->exec("INSERT INTO mail_folders(name,uidvalidity,last_uid,last_sync) VALUES('INBOX',1,60,'2026-12-19 16:20:00'),('Spam',1,1,NULL)");$mi=$p->prepare("INSERT INTO mail_messages(folder_id,uidvalidity,remote_uid,sender,recipients,subject,body,sent_at,seen,active) VALUES(?,1,?,?,'r@example.invalid',?,'GEHEIMER TEXT',?,?,?)");
$f=(int)$p->query("SELECT id FROM mail_folders WHERE name='INBOX'")->fetchColumn();$spam=(int)$p->query("SELECT id FROM mail_folders WHERE name='Spam'")->fetchColumn();
for($i=1;$i<=25;$i++)$mi->execute([$f,$i,'Hausverwaltung '.$i.' <geheim'.$i.'@example.invalid>','Betreff '.$i,sprintf('2026-12-18 10:%02d:00',$i),0,1]);$mi->execute([$f,26,'G <g@example.invalid>','GELESEN','2026-12-19 10:00:00',1,1]);$mi->execute([$f,27,'G <g@example.invalid>','GELOESCHT','2026-12-19 10:00:00',0,0]);$mi->execute([$spam,1,'S <s@example.invalid>','SPAMMAIL','2026-12-19 10:00:00',0,1]);
$snap=fn()=>hash('sha256',json_encode(array_map(fn($t)=>$p->query('SELECT * FROM '.$t)->fetchAll(),['tasks','mail_messages','mail_folders','planning_appointments','properties','app_audit'])));$before=$snap();
$e=gszApiOverview($p,$base,$now);$json=json_encode($e,JSON_UNESCAPED_UNICODE);wi($snap()===$before,'overview changes nothing');
wi($e['stand']==='2026-12-19T16:30:00Z'&&$e['heute']['datum']===$d&&$e['morgen']['datum']===$m,'Berlin day');wi($e['heute']['aufgaben_offen']===2&&$e['heute']['aufgaben_erledigt']===1&&$e['heute']['termine']===1&&$e['ueberfaellig']===1,'counts');
wi(array_column($e['heute']['eintraege'],'art')===['termin','aufgabe','aufgabe']&&$e['heute']['eintraege'][0]['von']==='14:00'&&$e['morgen']['eintraege'][0]['titel']==='Morgen','entries');
$titles=array_column($e['heute']['eintraege'],'titel');wi(in_array('Restmüll und Biotonne rausstellen',$titles,true)&&max(array_map('mb_strlen',$titles))===120,'clean and short titles');
wi($e['mails']['ungelesen']===25&&count($e['mails']['eintraege'])===20&&$e['mails']['eintraege'][0]['von']==='Hausverwaltung 25'&&$e['mails']['eintraege'][0]['zeit']==='2026-12-18T10:25:00Z'&&$e['mails']['stand']==='2026-12-19T16:20:00Z','mails newest first');
foreach(['GEHEIM','geheim','Geheimweg','33330','@example.invalid','GELESEN','GELOESCHT','SPAMMAIL'] as $bad)wi(!str_contains($json,$bad),'not exposed: '.$bad);
wi(gszApiOverview($p,$base,new DateTimeImmutable('2026-12-19 23:30:00',new DateTimeZone('UTC')))['heute']['datum']===$m,'after midnight in Berlin');
// MCP
$ov=fn()=>['a'=>'ü'];$rpc=fn(string $me,array $pa=[])=>gszMcpHandle(['jsonrpc'=>'2.0','id'=>7,'method'=>$me,'params'=>$pa],$ov);
wi($rpc('initialize',['protocolVersion'=>'2025-06-18'])['result']['protocolVersion']==='2025-06-18'&&$rpc('initialize',['protocolVersion'=>'1999'])['result']['protocolVersion']==='2025-11-25','version');
$tools=$rpc('tools/list')['result']['tools'];wi(count($tools)===1&&$tools[0]['annotations']['readOnlyHint']===true&&json_encode($tools[0]['inputSchema']['properties'])==='{}','one read-only tool');
$r=$rpc('tools/call',['name'=>'tagesueberblick'])['result'];wi($r['structuredContent']===['a'=>'ü']&&json_decode($r['content'][0]['text'],true)===['a'=>'ü'],'call');wi($rpc('tools/call',['name'=>'loeschen'])['error']['code']===-32602&&$rpc('x')['error']['code']===-32601,'unknown refused');
wi(gszMcpHandle(['jsonrpc'=>'2.0','method'=>'notifications/initialized'],$ov)===null&&gszMcpHandle([1],$ov)['error']['code']===-32600&&gszMcpHandle('x',$ov)['error']['code']===-32600,'notification and invalid');
$log=ini_set('error_log','/dev/null');$r=gszMcpHandle(['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>'tagesueberblick']],fn()=>throw new RuntimeException('SQL geheim'));ini_set('error_log',(string)$log);wi($r['result']['isError']===true&&!str_contains(json_encode($r),'SQL'),'error hides details');
wi(count($p->query('SHOW TABLES')->fetchAll())===$tables,'no schema change');
echo "PASS test_widget_api :: $n checks\n";
