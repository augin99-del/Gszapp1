<?php
declare(strict_types=1);
// Browser-Fixture Helfer-App: Vorführdaten (screens_fixture) + Helfer „Max Helfer“ (Zugang max / Helfer-Test-2026) mit drei
// Aufgaben für heute: eine offen, eine läuft (mit Checkliste), eine erledigt. Alles erfunden.
if(PHP_SAPI!=='cli')exit(1);$argv=[__FILE__,dirname(__DIR__)];
ob_start();require __DIR__.'/dev/screens_fixture.php';ob_end_clean();
require_once dirname(__DIR__).'/private/worker_app.php';require_once dirname(__DIR__).'/private/proof.php';
$today=(new DateTimeImmutable('today',new DateTimeZone('Europe/Berlin')))->format('Y-m-d');
$p->exec("INSERT INTO operations_workers(name,kind) VALUES('Max Helfer','employee')");$wid=(int)$p->lastInsertId();
$p->prepare('INSERT INTO worker_accounts(worker_id,login,password_hash) VALUES(?,?,?)')->execute([$wid,'max',password_hash('Helfer-Test-2026',PASSWORD_DEFAULT)]);
$props=$p->query('SELECT id FROM properties ORDER BY id LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
$ins=$p->prepare('INSERT INTO tasks(property_id,title,due_date,start_time,assigned_worker_id,notes) VALUES(?,?,?,?,?,?)');
$ins->execute([$props[0],'Treppenhaus reinigen',$today,'08:00',$wid,'']);$t1=(int)$p->lastInsertId();
$ins->execute([$props[1],'Außenanlage pflegen',$today,'10:30',$wid,'Laub vor dem Eingang zuerst.']);$t2=(int)$p->lastInsertId();
$ins->execute([$props[2],'Restmüll und Biotonne rausstellen',$today,'14:00',$wid,'']);$t3=(int)$p->lastInsertId();
if(gszProofReady($p))$p->prepare("INSERT INTO checklist_items(property_id,label,sort_order) VALUES(?,?,1),(?,?,2),(?,?,3)")->execute([$props[0],'Treppen gewischt',$props[0],'Geländer abgewischt',$props[0],'Licht im Keller geprüft']);
$l1=gszWorkerStart($p,$wid,$t1,$today);
$l3=gszWorkerStart($p,$wid,$t3,$today);gszWorkerFinish($p,$wid,$l3,'');
echo "Helfer-Fixture bereit.\n";
