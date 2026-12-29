<?php
declare(strict_types=1);
// Claude reicht Kontoauszüge ein: eigenes Recht, Prüfsumme, Hauszuordnung, direkte Übernahme nur bei bestätigter IBAN, sonst Vorschau. Synthetische Daten und IBANs.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});date_default_timezone_set('Europe/Berlin');
require __DIR__.'/fixtures_final.php';require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/widget_api.php';require_once dirname(__DIR__).'/private/widget_tools.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_claudeb_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
if(is_file(gszApiFile()))throw new RuntimeException('Vorhandene Verbindungen: Test nur in einer leeren Arbeitskopie.');
register_shutdown_function(static function():void{foreach(['claude-zugang.json','claude-zugang.lock'] as $f)@unlink(dirname(gszApiFile()).'/'.$f);@rmdir(dirname(gszApiFile()));});
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$p->exec("SET time_zone = '+00:00'");$n=0;function wb(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
gszInstallFresh($p);$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$admin=(int)$p->lastInsertId();$base='https://zentrale.example.invalid';
$G=['id'=>'abcdef123456','admin'=>$admin,'scopes'=>['zentrale:lesen','zentrale:konto']];
$send=fn(string $t,array $more=[],?array $g=null)=>gszClaudeExtra($p,$g??$G,'kontoauszug_einreichen',['text'=>$t,'sha256'=>hash('sha256',$t)]+$more,$base);
$rows=fn(int $a=0)=>(int)$p->query('SELECT COUNT(*) FROM estate_bank_transactions'.($a?" WHERE account_id=$a":''))->fetchColumn();
$i1=finalIban(11);$i2=finalIban(12);$hdr='IBAN Auftragskonto;Buchungstag;Valutadatum;Name Zahlungsbeteiligter;Buchungstext;Verwendungszweck;Betrag;Waehrung;Saldo nach Buchung';
$line=fn(string $iban,string $day,string $name,string $amount,string $saldo)=>"$iban;$day;$day;$name;Gutschrift;Miete geheim;$amount;EUR;$saldo";
$csv=fn(string ...$l)=>$hdr."\r\n".implode("\r\n",$l)."\r\n";
$a1=$line($i1,'02.11.2026','Änna Beispiel','650,00','1.650,00');$a2=$line($i1,'03.11.2026','B. Muster','780,00','2.430,00');$a3=$line($i1,'10.11.2026','Stadt','-80,00','2.350,00');$A=$csv($a1,$a2);
// Rechte
wb($send($A,[],['scopes'=>['zentrale:lesen','zentrale:aufgaben']]+$G)['error']===true,'task right is not enough');
$rpc=fn(string $me,array $pa,?callable $b)=>gszMcpHandle(['jsonrpc'=>'2.0','id'=>1,'method'=>$me,'params'=>$pa],fn()=>[],null,$b,$b?['zentrale:lesen','zentrale:konto']:['zentrale:lesen'])['result'];
wb(array_column($rpc('tools/list',[],null)['tools'],'name')===['tagesueberblick']&&array_column($rpc('tools/list',[],fn($t,$a)=>[])['tools'],'name')===['tagesueberblick','kontoauszug_einreichen'],'tool only with right');
wb($rpc('tools/call',['name'=>'kontoauszug_einreichen','arguments'=>[]],null)['isError']===true,'call without right refused');
wb(gszApiGrantScopes(['scope'=>'zentrale:lesen zentrale:aufgaben'])===['zentrale:lesen','zentrale:aufgaben'],'existing connections do not gain the bank right');
// Ohne Haus-Zuordnung
$r=$send($A);wb($r['error']&&str_contains($r['text'],'kein Konto einem Haus')&&$rows()===0,'no linked account');
$p->exec("INSERT INTO estate_buildings(name,address) VALUES('Haus Lindenweg','S 1'),('Haus Bergstraße','S 2')");estateLinkAccount($p,$admin,1,1);estateLinkAccount($p,$admin,2,2);
// Eingaben
wb(gszClaudeExtra($p,$G,'kontoauszug_einreichen',['text'=>$A,'sha256'=>str_repeat('0',64)],$base)['error']===true,'checksum mismatch');wb(gszClaudeExtra($p,$G,'kontoauszug_einreichen',['text'=>$A],$base)['error']===true,'checksum required');
wb($send($A,['x'=>1])['error']===true&&$send("%PDF-1.7 abc")['error']===true&&$send("Datum;Wert\n1;2\n")['error']===true&&$send(str_repeat('x',GSZ_CLAUDE_BANK_BYTES+1))['error']===true&&$send("\xff\xfe")['error']===true,'bad input refused');
$r=$send($A);wb($r['error']&&$r['data']['haeuser']===['Haus Lindenweg','Haus Bergstraße'],'unknown IBAN without house: ask');$r=$send($A,['haus'=>'Haus']);wb($r['error'],'ambiguous house');wb($rows()===0,'nothing stored so far');
// Erster Auszug: nur Vorschau, Inhaber bestätigt
$r=$send($A,['haus'=>'lindenweg']);wb(!$r['error']&&$r['data']['uebernommen']===false&&$rows()===0&&str_contains($r['data']['url'],'&proposal='),'first statement is preview only');
preg_match('/proposal=([a-f0-9]{64})#pruefen/',$r['data']['url'],$m);wb(estateBankApply($p,$admin,$m[1])===2&&$rows(1)===2,'owner confirms preview');
// Danach direkt, ohne Hausangabe, Überschneidung ohne Doppelte
$r=$send($csv($a2,$a3));wb(!$r['error']&&$r['data']['uebernommen']&&$r['data']['neu']===1&&$r['data']['bekannt']===1&&$rows(1)===3,'direct import, overlap recognised: '.json_encode($r,JSON_UNESCAPED_UNICODE));
wb(!preg_match('/Beispiel|Muster|geheim|DE\d\d|780/',json_encode($r,JSON_UNESCAPED_UNICODE)),'answer carries no movements');
$r=$send($csv($a2,$a3));wb(!$r['error']&&$r['data']['neu']===0&&$rows(1)===3,'same file again: nothing new');
// Windows-1252 im Browser und UTF-8 über Claude ergeben dieselben Umsätze
$t=estateStatementPreview($p,$admin,1,mb_convert_encoding($A,'Windows-1252','UTF-8'));wb(estateBankApply($p,$admin,$t)===0,'manual upload of the same file adds nothing');
// Falsches Haus, fremde IBAN
$r=$send($csv($a3),['haus'=>'Bergstraße']);wb($r['error']&&str_contains($r['text'],'nicht zu')&&$rows(2)===0,'wrong house refused');
$r=$send($csv($line($i2,'02.11.2026','X','1,00','1,00')),['haus'=>'Lindenweg']);wb($r['error']&&$rows()===3,'other IBAN on confirmed account refused: '.$r['text']);
// Ähnlicher Umsatz (gleicher Tag/Betrag): nur Vorschau
$r=$send($csv($line($i1,'03.11.2026','B. Muster neu','780,00','9,00')));wb(!$r['error']&&!$r['data']['uebernommen']&&$rows(1)===3,'possible duplicate: preview');
// Schalter und Tagesgrenze
gszApiSetWriteEnabled(false);wb($send($csv($a3))['error']===true,'main switch blocks');gszApiSetWriteEnabled(true);
for($i=0;$i<GSZ_CLAUDE_CHANGE_LIMIT;$i++)gszAudit($p,$admin,GSZ_CLAUDE_CHANGE_AUDIT,[]);$r=$send($csv($a3));wb($r['error']&&str_contains($r['text'],'Tagesgrenze'),'daily limit');
wb(gszAuditVerify($p)!==[],'audit readable');
echo "PASS test_widget_bank :: $n checks (synthetic data)\n";
