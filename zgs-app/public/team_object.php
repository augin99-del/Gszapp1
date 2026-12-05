<?php
declare(strict_types=1);
// Speichert die Objektinfo für Helfer (Zugang & Besonderheiten) und springt zurück zum Objekt.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/team.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Nur POST.');}checkCsrf();$id=(int)($_POST['property']??0);
try{$q=$pdo->prepare('SELECT id FROM properties WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn())throw new RuntimeException('Objekt nicht gefunden.');gszWorkerInfoSave($pdo,(int)$_SESSION['admin_id'],$id,(string)($_POST['worker_info']??''));$_SESSION['app_notice']='Infos für Helfer gespeichert.';}
catch(Throwable $e){$_SESSION['app_error']=$e instanceof RuntimeException?$e->getMessage():'Speichern fehlgeschlagen.';}
redirect('property.php?id='.$id.'#helfer');
