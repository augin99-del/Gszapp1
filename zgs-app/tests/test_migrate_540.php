<?php
declare(strict_types=1);
// Update 530 → 540 über die geschützte Update-Funktion: Sicherung Pflicht, Altbestand inkl. importierter SEO-Messungen unverändert,
// neue Tabellen/Spalten vorhanden (utf8mb4), Wiederholung ohne Wirkung, strenge Schemaprüfung „aktuell“. Synthetische Daten.
set_error_handler(static function($s,$m,$f,$l){if(error_reporting()&$s)throw new ErrorException($m,0,$s,$f,$l);return false;});
require dirname(__DIR__).'/private/install_core.php';require dirname(__DIR__).'/private/web_update.php';require_once dirname(__DIR__).'/private/seo.php';require_once dirname(__DIR__).'/private/migrate_gesamt.php';
$dsn=getenv('GSZ_TEST_DSN')?:'';if(!preg_match('/^mysql:unix_socket=[^;]+;dbname=gsz_test_mig540_[a-z0-9_]+$/D',$dsn))throw new RuntimeException('Empty local test DB required.');
$p=new PDO($dsn,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($p->query('SHOW TABLES')->fetchAll())throw new RuntimeException('Empty DB required.');
$n=0;function mg(bool $v,string $s):void{global $n;$n++;if(!$v)throw new RuntimeException($s);}
// Stand 530 wie auf STRATO: 370-Kette, dann Migrationen 380 bis 530
$p->exec(file_get_contents(dirname(__DIR__).'/private/fresh_install_v192.sql'));$p->exec(file_get_contents(dirname(__DIR__).'/private/migration_v200.sql'));gszMigratePhase2($p);gszMigratePhase3($p);
foreach([230,240,250,260,270,280,290,300,310,320,330,340,350,360,370] as $v)$p->exec(file_get_contents(dirname(__DIR__).'/private/migration_v'.$v.'.sql'));
$pass='Synthetic-540-Only!';$p->prepare('INSERT INTO admins(email,password_hash) VALUES(?,?)')->execute(['upgrade@example.invalid',password_hash($pass,PASSWORD_DEFAULT)]);gszMigrate380($p);foreach([390,400,410,420,430,440,450,460,470,480,490,500,510,520,530] as $v)('gszMigrate'.$v)($p);
mg(count($p->query('SHOW TABLES')->fetchAll())===110&&!gszSchemaCurrent($p)&&!$p->query("SHOW TABLES LIKE 'seo_grids'")->fetchAll(),'530: 110 tables, not current');
$i=gszSetupInspect($p);mg($i['status']==='upgrade'&&$i['version']===530&&$i['steps']===[540],'530 offers step 540: '.json_encode([$i['status'],$i['version'],$i['steps']]));
// importierte Altmessung
$kid=seoKeyword($p,'Gebäudeservice','Gütersloh');$tok=seoPreview($p,1,$kid,"punkt;breitengrad;laengengrad;position;wettbewerber;wettbewerber_position\np1;51.9;8.3;2;Beispiel GmbH;1\np2;51.91;8.3;0;;\n",gmdate('Y-m-d\TH:i',time()-3600),'Handmessung',20);$rid=seoApply($p,1,$tok);
$before=['runs'=>$p->query('SELECT id,keyword_id,measured_at,source,search_depth,run_hash FROM seo_runs ORDER BY id')->fetchAll(),'points'=>$p->query('SELECT * FROM seo_points ORDER BY run_id,point_key')->fetchAll(),'kw'=>$p->query('SELECT * FROM seo_keywords ORDER BY id')->fetchAll()];
$b=gszDatabaseBackup($p,'test');$e=['backup_kept'=>1,'backup_sha256'=>$b['sha256']];
try{
 $r=gszWebUpgrade($p,[],1,$pass,$e,'127.0.0.54');mg($r['status']==='current'&&gszSchemaCurrent($p),'530 → 540 without server flag');
 mg(count($p->query('SHOW TABLES')->fetchAll())===115,'115 tables');foreach(['seo_settings','seo_grids','seo_tasks','seo_point_results','seo_usage'] as $t)mg((bool)$p->query("SHOW TABLES LIKE '$t'")->fetchAll(),'table '.$t);
 $cols=array_column($p->query("SELECT COLUMN_NAME,CHARACTER_SET_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='seo_runs' AND COLUMN_NAME IN('provider','batch_key','schedule_key')")->fetchAll(),'CHARACTER_SET_NAME','COLUMN_NAME');
 mg(count($cols)===3&&!array_diff(array_values($cols),['utf8mb4']),'new varchar columns utf8mb4');
 mg($p->query('SELECT id,keyword_id,measured_at,source,search_depth,run_hash FROM seo_runs ORDER BY id')->fetchAll()===$before['runs']&&$p->query('SELECT * FROM seo_points ORDER BY run_id,point_key')->fetchAll()===$before['points']&&$p->query('SELECT * FROM seo_keywords ORDER BY id')->fetchAll()===$before['kw'],'imported measurements unchanged');
 mg($p->query("SELECT provider,run_status FROM seo_runs WHERE id=$rid")->fetch()===['provider'=>'import','run_status'=>null],'old run marked as import');
 mg((int)$p->query('SELECT monthly_cap FROM seo_settings WHERE id=1')->fetchColumn()===2000,'default cap 2000');
 mg(gszWebUpgrade($p,[],1,$pass,$e,'127.0.0.54')['status']==='current','repeat is a no-op');gszMigrate540($p);gszMigrate540($p);mg(count($p->query('SHOW TABLES')->fetchAll())===115&&(int)$p->query("SELECT COUNT(*) FROM app_migrations WHERE version='540_geogrid'")->fetchColumn()===1,'migration repeatable');
 $i=gszSetupInspect($p);mg($i['status']==='current'&&$i['version']===540,'strict schema check: current 540');
 mg(gszAuditVerify($p)['valid'],'audit chain valid');
}finally{@unlink(gszBackupPath($b['file']));}
echo "PASS test_migrate_540 :: $n checks (530 → 540, synthetic)\n";
