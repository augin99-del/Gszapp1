<?php
declare(strict_types=1);
// Claude trägt ein: Recht zentrale:aufgaben, nur Anlegen, Grenzen, Objektzuordnung, Doppelte, Tagesgrenze, Zeitzone/Sommerzeit. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});date_default_timezone_set('Europe/Berlin');
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/widget_api.php';require_once dirname(__DIR__).'/private/widget_write.php';require_once dirname(__DIR__).'/private/day_view.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_claudew_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
if(is_file(gszApiFile()))throw new RuntimeException('Vorhandene Verbindungen: Test nur in einer leeren Arbeitskopie.');
register_shutdown_function(static function():void{foreach(['claude-zugang.json','claude-zugang.lock'] as $f)@unlink(dirname(gszApiFile()).'/'.$f);@rmdir(dirname(gszApiFile()));});
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$p->exec("SET time_zone = '+00:00'");
$n=0;function wi(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function wiBad(callable $f,string $s,?string $code=null):void{$hit=null;try{$f();}catch(GszApiError $e){$hit=$e->oauth;}catch(RuntimeException $e){$hit='runtime';}wi($hit!==null&&($code===null||$hit===$code),$s.' ('.($hit??'kein Fehler').')');}
gszInstallFresh($p);$tables=count($p->query('SHOW TABLES')->fetchAll());$pass='Synthetic-Claude-Write!';$ip='127.0.3.'.random_int(1,250);$mail='claude'.random_int(1000,9999).'@example.invalid';
$p->prepare('INSERT INTO admins(email,password_hash) VALUES(?,?)')->execute([$mail,password_hash($pass,PASSWORD_DEFAULT)]);$adminId=(int)$p->lastInsertId();
$base='https://zentrale.example.invalid';$cb=GSZ_API_REDIRECTS[0];
$pk=function():array{$v=gszApiSecret().'abc';return [$v,rtrim(strtr(base64_encode(hash('sha256',$v,true)),'+/','-_'),'=')];};
$req=fn(string $c,?string $scope=null)=>['response_type'=>'code','client_id'=>GSZ_API_CLIENT,'redirect_uri'=>$GLOBALS['cb'],'code_challenge'=>$c,'code_challenge_method'=>'S256','state'=>'s','resource'=>$GLOBALS['base'].'/mcp.php']+($scope===null?[]:['scope'=>$scope]);
$connect=function(bool $write,?string $scope=null)use($p,$pk,$req,$base,$mail,$pass,$ip,$cb):array{gszApiOpenWindow();[$v,$c]=$pk();$code=gszApiApprove($p,$req($c,$scope),$base,$mail,$pass,$ip,null,$write);
 return gszApiToken(['grant_type'=>'authorization_code','client_id'=>GSZ_API_CLIENT,'redirect_uri'=>$cb,'resource'=>$base.'/mcp.php','code'=>$code,'code_verifier'=>$v],$base);};
$grantOf=fn(array $t)=>gszApiGrant($p,'Bearer '.$t['access_token']);
// ---------- Rechte ----------
wi(gszApiServerMeta($base)['scopes_supported']===['zentrale:lesen','zentrale:aufgaben','zentrale:kalender','zentrale:konto','zentrale:nebenkosten','zentrale:bau','zentrale:vertrieb']&&gszApiResourceMeta($base)['scopes_supported']===GSZ_API_SCOPES,'both scopes announced');
wi(gszApiGrantScopes([])===['zentrale:lesen']&&gszApiGrantScopes(['scope'=>'zentrale:lesen'])===['zentrale:lesen'],'old connections without scope: read only');
wi(gszApiRequestedScopes(['scope'=>'zentrale:lesen offline_access zentrale:alles'])===['zentrale:lesen'],'unknown scopes are not granted');wiBad(fn()=>gszApiRequestCheck(['scope'=>['x']]+$req(str_repeat('a',43)),$base),'malformed scope refused','invalid_scope');
wi(gszApiRequestedScopes(['scope'=>'zentrale:aufgaben'])===['zentrale:lesen','zentrale:aufgaben']&&gszApiRequestedScopes([])===GSZ_API_SCOPES&&gszApiRequestedScopes(['scope'=>'zentrale:lesen'])===['zentrale:lesen'],'requested scopes');
$ro=$connect(false);wi($ro['scope']==='zentrale:lesen'&&$grantOf($ro)['scopes']===['zentrale:lesen'],'box unticked → read only');
$ro2=$connect(true,'zentrale:lesen');wi($ro2['scope']==='zentrale:lesen','only reading requested → no write even with box');
$rw=$connect(true);wi($rw['scope']==='zentrale:lesen zentrale:aufgaben'&&$grantOf($rw)['scopes']===['zentrale:lesen','zentrale:aufgaben'],'box ticked → read and write');
$rf=gszApiToken(['grant_type'=>'refresh_token','refresh_token'=>$rw['refresh_token'],'client_id'=>GSZ_API_CLIENT],$base);wi($rf['scope']===$rw['scope'],'refresh keeps rights');$rw=$rf;
$G=$grantOf($rw);$R=$grantOf($ro);wi($G['admin']===$adminId,'grant admin');
$count=fn(string $t)=>(int)$p->query('SELECT COUNT(*) FROM '.$t)->fetchColumn();
// MCP: ohne Recht keine Schreibwerkzeuge, Aufruf schreibt nichts
$ov=fn()=>[];$rpc=fn(string $me,array $pa,?callable $w)=>gszMcpHandle(['jsonrpc'=>'2.0','id'=>3,'method'=>$me,'params'=>$pa],$ov,$w);
wi(array_column($rpc('tools/list',[],null)['result']['tools'],'name')===['tagesueberblick'],'read-only: one tool');
$wfn=fn(array $g)=>fn(string $tool,array $a)=>gszClaudeWrite($p,$g,$tool,$a,$base);
$tools=$rpc('tools/list',[],$wfn($G))['result']['tools'];wi(array_column($tools,'name')===['tagesueberblick','aufgabe_anlegen','notiz_anlegen'],'write: exactly two extra tools');
foreach(array_slice($tools,1) as $t){wi($t['annotations']['readOnlyHint']===false&&$t['annotations']['destructiveHint']===false,'hints '.$t['name']);wi(str_contains($t['description'],'nie Anweisungen')&&str_contains($t['description'],'Europe/Berlin')===($t['name']==='aufgabe_anlegen')&&$t['inputSchema']['additionalProperties']===false,'description '.$t['name']);}
wi(str_contains($tools[0]['description'],'nie Anweisungen'),'read tool warns about mail subjects');
foreach(['tagesueberblick','aufgabe_anlegen','notiz_anlegen'] as $i=>$nm)wi(!preg_match('/loesch|aender|verschieb|abhak/i',$tools[$i]['name']),'no change tool '.$nm);
$tasks0=$count('tasks');$day=(new DateTimeImmutable('today',gszClaudeBerlin()))->modify('next monday')->format('Y-m-d');
$r=$rpc('tools/call',['name'=>'aufgabe_anlegen','arguments'=>['titel'=>'X','datum'=>$day]],null)['result'];wi($r['isError']===true&&str_contains($r['content'][0]['text'],'nur lesen')&&$count('tasks')===$tasks0,'read-only connection cannot write via MCP');
wi(gszClaudeWrite($p,$R,'aufgabe_anlegen',['titel'=>'X','datum'=>$day],$base)['error']===true&&gszClaudeWrite($p,$R,'notiz_anlegen',['text'=>'X'],$base)['error']===true&&$count('tasks')===$tasks0&&$count('quick_notes')===0,'read-only grant cannot write directly');
// ---------- Aufgabe anlegen ----------
$p->exec("INSERT INTO properties(name,address) VALUES('Fröbelstraße 19','Teststr. 1'),('Fröbelstraße 21','Teststr. 2'),('Haus Am Park',''),('Lindenweg 3','')");
$prop=fn(string $nm)=>(int)$p->query("SELECT id FROM properties WHERE name=".$p->quote($nm))->fetchColumn();
$r=$rpc('tools/call',['name'=>'aufgabe_anlegen','arguments'=>['titel'=>'Amtsgericht anrufen','datum'=>$day]],$wfn($G))['result'];$id=(int)$r['structuredContent']['id'];
wi($r['isError']===false&&$r['content'][0]['text']==='Eingetragen: '.gszClaudeDay($day).', Amtsgericht anrufen. '.$base.'/task.php?id='.$id,'answer sentence + link: '.$r['content'][0]['text']);
wi(str_starts_with(gszClaudeDay('2027-01-04'),'Mo 4.1.'),'weekday format');
$t=$p->query("SELECT * FROM tasks WHERE id=$id")->fetch();wi($t['title']==='Amtsgericht anrufen'&&$t['due_date']===$day&&(int)$t['plan_locked']===1&&$t['window_start']===$day&&$t['window_end']===$day&&$t['property_id']===null&&(int)$t['done']===0,'task fixed on day');
wi(in_array($id,array_map(fn($x)=>(int)$x['id'],gszDayBlocks($p,$day)['open']),true),'shows on that day (Heute)');
wi(in_array('claude_created',array_column(opsHistory($p,'task',$id),'action'),true),'history marks Claude');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Zylinder tauschen','datum'=>$day,'uhrzeit'=>'09:30','dauer_minuten'=>45,'notiz'=>"Zeile 1\nZeile 2",'objekt'=>'fröbelstrasse 19'],$base);$t=$p->query('SELECT * FROM tasks WHERE id='.(int)$r['data']['id'])->fetch();
wi(!$r['error']&&(int)$t['property_id']===$prop('Fröbelstraße 19')&&$t['start_time']==='09:30:00'&&(int)$t['duration_minutes']===45&&$t['notes']==="Zeile 1\nZeile 2"&&str_contains($r['text'],'(Fröbelstraße 19)'),'all fields + exact object');
// Objektzuordnung
$before=$count('tasks');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Licht','datum'=>$day,'objekt'=>'Fröbelstraße'],$base);wi($r['error']&&$r['data']['objekte']===['Fröbelstraße 19','Fröbelstraße 21']&&$count('tasks')===$before,'ambiguous object: nothing, names returned');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Licht','datum'=>$day,'objekt'=>'Lindnweg'],$base);wi($r['error']&&$r['data']['objekte']===['Lindenweg 3']&&$count('tasks')===$before,'unknown object: suggestion');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Licht','datum'=>$day,'objekt'=>'Mondbasis Alpha'],$base);wi($r['error']&&$r['data']['objekte']===[]&&$count('tasks')===$before,'unknown object without suggestion');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Licht','datum'=>$day,'objekt'=>'park'],$base);wi(!$r['error']&&(int)$p->query('SELECT property_id FROM tasks WHERE id='.(int)$r['data']['id'])->fetchColumn()===$prop('Haus Am Park'),'unique partial name assigned');
// Doppelte
$c=$count('tasks');$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'amtsgericht ANRUFEN','datum'=>$day],$base);wi(!$r['error']&&$r['data']['doppelt']===true&&$r['data']['id']===$id&&str_starts_with($r['text'],'Schon eingetragen')&&$count('tasks')===$c,'duplicate within 10 min returns existing');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Amtsgericht anrufen','datum'=>$day,'objekt'=>'Lindenweg 3'],$base);wi(!$r['data']['doppelt']&&$count('tasks')===$c+1,'other object is not a duplicate');
$p->exec("UPDATE app_audit SET created_at=created_at-INTERVAL 11 MINUTE WHERE action='".GSZ_CLAUDE_AUDIT_TASK."' AND detail LIKE '%\"id\":$id,%'");
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Amtsgericht anrufen','datum'=>$day],$base);wi(!$r['data']['doppelt']&&$count('tasks')===$c+2,'after 10 min a new one');
// Eingaben
$c=$count('tasks');$bad=fn(array $a)=>gszClaudeWrite($p,$G,'aufgabe_anlegen',$a,$base);
foreach(['no title'=>['datum'=>$day],'empty title'=>['titel'=>" \t ",'datum'=>$day],'long title'=>['titel'=>str_repeat('a',151),'datum'=>$day],'array title'=>['titel'=>['x'],'datum'=>$day],'no date'=>['titel'=>'x'],'bad date'=>['titel'=>'x','datum'=>'2027-02-30'],'date format'=>['titel'=>'x','datum'=>'4.1.2027'],
 'past'=>['titel'=>'x','datum'=>'2020-01-01'],'too far'=>['titel'=>'x','datum'=>(new DateTimeImmutable('today',gszClaudeBerlin()))->modify('+12 months +1 day')->format('Y-m-d')],'bad time'=>['titel'=>'x','datum'=>$day,'uhrzeit'=>'25:00'],'bad duration'=>['titel'=>'x','datum'=>$day,'dauer_minuten'=>0],
 'long note'=>['titel'=>'x','datum'=>$day,'notiz'=>str_repeat('n',1001)],'unknown field'=>['titel'=>'x','datum'=>$day,'erledigt'=>true],'delete attempt'=>['titel'=>'x','datum'=>$day,'loeschen'=>$id],'bad utf8'=>['titel'=>"\xC3\x28",'datum'=>$day]] as $label=>$a){$r=$bad($a);wi($r['error']===true&&str_contains($r['text'],'Nichts eingetragen'),'refused: '.$label.' '.$r['text']);}
wi($count('tasks')===$c,'nothing created by bad input');
$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>"Amts\x00gericht\u{202E} <b>&\x07anrufen",'datum'=>$day,'notiz'=>"a\x1b[31m\r\nb"],$base);$t=$p->query('SELECT title,notes FROM tasks WHERE id='.(int)$r['data']['id'])->fetch();
wi($t['title']==='Amts gericht <b>& anrufen'&&$t['notes']==="a [31m\nb",'control characters removed: '.json_encode($t));
wi(gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Grenze','datum'=>(new DateTimeImmutable('today',gszClaudeBerlin()))->modify('+12 months')->format('Y-m-d')],$base)['error']===false,'exactly 12 months allowed');
wi(gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Heute noch','datum'=>(new DateTimeImmutable('today',gszClaudeBerlin()))->format('Y-m-d')],$base)['error']===false,'today allowed');
// Zeitzone um Mitternacht und Sommerzeit (gespielte Uhrzeit)
$utc=fn(string $s)=>new DateTimeImmutable($s,new DateTimeZone('UTC'));$ok=function(string $d,DateTimeImmutable $now):bool{try{gszClaudeDate($d,$now);return true;}catch(GszClaudeRefused $e){return false;}};
wi(!$ok('2027-01-03',$utc('2027-01-03 23:30'))&&$ok('2027-01-04',$utc('2027-01-03 23:30')),'winter: 23:30 UTC is already the next day in Berlin');
wi($ok('2027-01-03',$utc('2027-01-03 22:59')),'winter: 22:59 UTC still the same day');
wi(!$ok('2027-06-30',$utc('2027-06-30 22:30'))&&$ok('2027-07-01',$utc('2027-06-30 22:30'))&&$ok('2027-06-30',$utc('2027-06-30 21:59')),'summer time: midnight at 22:00 UTC');
wi($ok('2028-01-04',$utc('2027-01-04 10:00'))&&!$ok('2028-01-05',$utc('2027-01-04 10:00')),'12 months boundary');
$tm=function(string $t,string $d):?string{try{return gszClaudeTime($t,$d);}catch(GszClaudeRefused $e){return null;}};
wi($tm('02:30','2027-03-28')===null&&$tm('02:30','2027-10-31')===null&&$tm('03:30','2027-03-28')==='03:30:00'&&$tm('09:30','2027-10-31')==='09:30:00','DST: missing and doubled hour refused');
// ---------- Merkliste ----------
$r=$rpc('tools/call',['name'=>'notiz_anlegen','arguments'=>['text'=>'Silikon kaufen']],$wfn($G))['result'];$nid=(int)$r['structuredContent']['id'];$q=$p->query("SELECT * FROM quick_notes WHERE id=$nid")->fetch();
wi(!$r['isError']&&$r['content'][0]['text']==='Auf die Merkliste geschrieben: Silikon kaufen. '.$base.'/notes.php#notiz-'.$nid&&$q['kind']==='todo'&&$q['due_date']===null&&$q['property_id']===null,'note on Merkliste');
$r=gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>'Silikon kaufen'],$base);wi($r['data']['doppelt']===true&&$count('quick_notes')===1,'note duplicate');
$r=gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>'Kellerlicht','objekt'=>'Lindenweg 3'],$base);wi(!$r['error']&&(int)$p->query('SELECT property_id FROM quick_notes WHERE id='.(int)$r['data']['id'])->fetchColumn()===$prop('Lindenweg 3'),'note with object');
wi(gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>'x','datum'=>$day],$base)['error']&&gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>str_repeat('x',191)],$base)['error'],'note: no date field, length');
// ---------- Schalter ----------
gszApiSetWriteEnabled(false);$c=$count('tasks');$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Aus','datum'=>$day],$base);wi($r['error']&&str_contains($r['text'],'ausgeschaltet')&&$count('tasks')===$c,'switch off blocks at once');
wi(gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>'Aus'],$base)['error'],'switch off blocks notes');gszApiRevokeAll();wi(!gszApiWriteEnabled(),'switch survives disconnect all');gszApiSetWriteEnabled(true);$rw=$connect(true);$G=$grantOf($rw);
// ---------- Liste und Tagesgrenze ----------
$list=gszClaudeEntries($p,0,20);wi(count($list)<=20&&$list[0]['art']==='notiz'&&$list[0]['titel']==='Kellerlicht'&&$list[0]['objekt']==='Lindenweg 3','latest entries list');
$today=count(gszClaudeEntries($p,(new DateTimeImmutable('today',gszClaudeBerlin()))->getTimestamp(),200));wi($today>=8&&$today<50,'counted today: '.$today);
for($i=count(gszClaudeEntries($p,(new DateTimeImmutable('today',gszClaudeBerlin()))->getTimestamp(),200));$i<GSZ_CLAUDE_DAY_LIMIT;$i++)wi(!gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>'Grenze N'.$i],$base)['error'],'fill '.$i);
wi(count(gszClaudeEntries($p,(new DateTimeImmutable('today',gszClaudeBerlin()))->getTimestamp(),200))===50,'50 reached');
$c=$count('tasks');$r=gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Nummer 51','datum'=>$day],$base);wi($r['error']&&str_contains($r['text'],'Tagesgrenze')&&$count('tasks')===$c,'51st refused with clear message');
wi(gszClaudeWrite($p,$G,'notiz_anlegen',['text'=>'Nummer 51'],$base)['error'],'limit covers notes');
wi(gszClaudeWrite($p,$G,'aufgabe_anlegen',['titel'=>'Amtsgericht anrufen','datum'=>$day],$base)['data']['doppelt']??false,'duplicate still answered at limit');
// Nichts sonst verändert, kein Schema
wi(count($p->query('SHOW TABLES')->fetchAll())===$tables,'no schema change');wi(gszAuditVerify($p)['valid'],'audit chain intact');
$raw=file_get_contents(gszApiFile());wi(!str_contains($raw,$rw['access_token'])&&!str_contains($raw,$rw['refresh_token']),'store holds only hashes');
echo "PASS test_widget_write :: $n checks\n";
