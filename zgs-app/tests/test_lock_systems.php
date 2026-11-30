<?php
declare(strict_types=1);
// Schema 500: Schließanlagen – Anlage (BKS), Zylinder, Schlüssel, Schließplan, Nachbestellung mit Berechtigung, Mieterwechsel, Rundum-Angebot. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/lock_systems.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_locksys_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function ls(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
function lsBad(callable $f,string $s):void{$ok=false;try{$f();}catch(RuntimeException|InvalidArgumentException $e){$ok=true;}ls($ok,$s);}
$r=gszInstallFresh($p);ls($r['schema']==='530'&&$r['tables']===110&&gszLockSystemsReady($p)&&gszSchemaCurrent($p),'fresh install 500, 97 tables');
$p->exec("INSERT INTO admins(email,password_hash) VALUES('owner@example.invalid','x')");$a=(int)$p->lastInsertId();
$p->exec("INSERT INTO customers(name,email) VALUES('HV Alpha GmbH','hv@example.invalid')");$p->exec("INSERT INTO properties(customer_id,name,address) VALUES(1,'Haus A','A-Str. 1'),(1,'Haus B','B-Str. 2')");
$sid=gszLockSystemSave($p,$a,1,['manufacturer'=>'','system_no'=>'12345-AB','card_holder'=>'hv','card_note'=>'Original bei HV']);$s=gszLockSystem($p,1);
ls($s['manufacturer']==='BKS'&&$s['system_no']==='12345-AB'&&$s['customer_name']==='HV Alpha GmbH','system saved, BKS default');ls(gszLockSystemSave($p,$a,1,['system_no'=>'12345-AB','manufacturer'=>'BKS'])===$sid,'one system per property');
lsBad(fn()=>gszLockSystemSave($p,$a,999,[]),'unknown property');
$c1=gszLockCylinderSave($p,$a,$sid,['door'=>'Haustür','cyl_type'=>'doppel','size_a'=>'30','size_i'=>'35']);$c2=gszLockCylinderSave($p,$a,$sid,['door'=>'Keller','cyl_type'=>'halb']);$c3=gszLockCylinderSave($p,$a,$sid,['door'=>'Whg. 3','unit_label'=>'Whg. 3']);
ls(array_column(gszLockCylinders($p,$sid),'pos_no')===['Z1','Z2','Z3'],'auto positions');lsBad(fn()=>gszLockCylinderSave($p,$a,$sid,['door'=>'X','size_a'=>'5']),'size validated');lsBad(fn()=>gszLockCylinderSave($p,$a,$sid,['door'=>'']),'door required');
$k1=gszLockKeySave($p,$a,$sid,['key_no'=>'GHS','label'=>'Hausmeister','quantity'=>'2']);$k2=gszLockKeySave($p,$a,$sid,['key_no'=>'W3','label'=>'Whg. 3','quantity'=>'3']);lsBad(fn()=>gszLockKeySave($p,$a,$sid,['key_no'=>'W3']),'duplicate key number');
ls(gszLockMatrixSave($p,$a,$sid,[$k1=>[$c1,$c2,$c3],$k2=>[$c1,$c3,99999]])===5,'matrix saved, foreign cylinder ignored');$keys=array_column(gszLockKeys($p,$sid),null,'id');ls(count($keys[$k1]['opens'])===3&&isset($keys[$k2]['opens'][$c3])&&!isset($keys[$k2]['opens'][$c2]),'opens map');
$s2=gszLockSystemSave($p,$a,2,[]);ls(gszLockMatrixSave($p,$a,$s2,[$k1=>[$c1]])===0,'other system cannot touch keys');
// Nachbestellung
lsBad(fn()=>gszLockOrderCreate($p,$a,$sid,['key_qty'=>[$k2=>2],'ordered_by'=>'HV Alpha']),'card check required');lsBad(fn()=>gszLockOrderCreate($p,$a,$sid,['key_qty'=>[$k2=>0],'ordered_by'=>'HV','card_checked'=>'1']),'items required');
lsBad(fn()=>gszLockOrderCreate($p,$a,$sid,['key_qty'=>[$k2=>1],'card_checked'=>'1']),'ordered_by required');
$o=gszLockOrderCreate($p,$a,$sid,['key_qty'=>[$k2=>2,'999'=>3],'cyl_qty'=>[$c3=>1],'ordered_by'=>'HV Alpha, Frau Muster','card_checked'=>'1','order_ref'=>'A-77']);$O=gszLockOrder($p,$o);
ls(count($O['items'])===2&&$O['items'][0]['label']==='Schlüssel W3 (Whg. 3)'&&$O['status']==='entwurf','order with items');
lsBad(fn()=>gszLockOrderStatus($p,$a,$o,'uebergeben',['handed_to'=>'x']),'no skipping steps');gszLockOrderStatus($p,$a,$o,'bestellt');gszLockOrderStatus($p,$a,$o,'geliefert');
ls(str_contains(json_encode(gszLockOrderAttention($p),JSON_UNESCAPED_UNICODE),'ist da – übergeben'),'attention delivered');lsBad(fn()=>gszLockOrderStatus($p,$a,$o,'uebergeben'),'handed_to required');
gszLockOrderStatus($p,$a,$o,'uebergeben',['handed_to'=>'Mieter Whg. 3']);ls((int)array_column(gszLockKeys($p,$sid),null,'id')[$k2]['quantity']===5&&gszLockOrder($p,$o)['status']==='uebergeben','handed: key count +2');
// PDFs
ls(str_starts_with(gszLockPlanPdf($p,gszLockSystem($p,1)),'%PDF'),'plan pdf');ls(str_starts_with(gszLockOrderPdf($p,gszLockSystem($p,1),gszLockOrder($p,$o)),'%PDF'),'order pdf');ls(str_starts_with(gszHandoverPdf($p,gszLockSystem($p,1),'Whg. 3','2026-12-15'),'%PDF'),'handover pdf');
// Mieterwechsel
gszSettingSet($p,'mw_price_cleaning','24000');gszSettingSet($p,'mw_price_cylinder','8900');
lsBad(fn()=>gszMoveOutCreate($p,$a,1,['unit'=>'Whg. 3','parts'=>[]]),'parts required');
$m=gszMoveOutCreate($p,$a,1,['unit'=>'Whg. 3','day'=>'2026-12-15','parts'=>['cleaning','cylinder','handover'],'tasks'=>'1']);$off=gszOfferGet($p,$m['offer']);$it=gszOfferItems($off);
ls($m['tasks']===3&&count($it)===3&&$it[0]['p']===24000&&$it[1]['p']===8900&&$it[2]['p']===5900&&$off['client_name']==='HV Alpha GmbH'&&$off['starts_on']==='2026-12-15','move-out offer + tasks');
ls((int)$p->query("SELECT COUNT(*) FROM tasks WHERE due_date='2026-12-15' AND title LIKE '%Whg. 3%'")->fetchColumn()===3,'tasks planned');
// Rundum
$ru=gszOfferRundum($p,$a,2);$ri=gszOfferItems(gszOfferGet($p,$ru));ls(count($ri)===count(GSZ_RUNDUM_ITEMS)&&str_contains($ri[3]['t'],'bis 06:00')&&gszOfferGet($p,$ru)['client_name']==='HV Alpha GmbH','rundum template');
gszLockRemove($p,$a,$sid,'cylinder',$c2);ls(count(gszLockCylinders($p,$sid))===2,'cylinder removed');lsBad(fn()=>gszLockRemove($p,$a,$s2,'cylinder',$c1),'foreign remove rejected');
ls((int)$p->query("SELECT COUNT(*) FROM app_audit WHERE action LIKE 'lock_%' OR action IN('move_out_created','offer_rundum')")->fetchColumn()>=10,'audited');
echo "Lock systems PASS ($n checks; synthetic data).\n";
