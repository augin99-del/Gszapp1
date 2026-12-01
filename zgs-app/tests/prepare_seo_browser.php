<?php
declare(strict_types=1);
// Browser-Fixture 540: Gebiet, vier Suchbegriffe, zwei synthetische Messungen (nachgestellter Anbieter, kein Netzwerk), eigener Eintrag noch NICHT gewählt.
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Local test DSN required.');
$pdo=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($pdo->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty test database required.');
require dirname(__DIR__).'/private/install_core.php';require_once dirname(__DIR__).'/private/seo_grid.php';require_once __DIR__.'/dev/seo_fake.php';gszInstallFresh($pdo);
$pdo->prepare('INSERT INTO admins(email,password_hash) VALUES(?,?)')->execute(['owner@example.invalid',password_hash('Local-Test-Only-2026!',PASSWORD_DEFAULT)]);$a=(int)$pdo->lastInsertId();
$gid=seoSetupDefaults($pdo,$a,'Gütersloh','51.90693, 8.37854');
$fk=new FakeSeo();
foreach([[time()-8*86400,fn($t)=>abs($t['lat']-51.90693)<0.001&&abs($t['lon']-8.37854)<0.001?2:(abs($t['lat']-51.90693)<0.005?7:0)],[time()-600,fn($t)=>abs($t['lat']-51.90693)<0.012&&abs($t['lon']-8.37854)<0.018?(abs($t['lat']-51.90693)<0.001?1:3):(abs($t['lat']-51.90693)<0.02?8:0)]] as [$when,$rank]){
 $fk->readyIds=[];$fk->results=[];
 seoMeasure($pdo,$fk,$gid,$a,null,$when);$fk->finishAll($rank);for($i=0;$i<5;$i++)seoCollect($pdo,$fk,60,$when+300);}
$pdo->prepare("INSERT INTO lock_jobs(job_date,place,kind,customer,phone) VALUES(?,?,?,?,?)")->execute([date('Y-m-d',time()-2*86400),'Gütersloh-Spexard','zugefallen','Frau Beispiel','0171 2345678']);
echo "SEO browser fixture ready.\n";
