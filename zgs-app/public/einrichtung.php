<?php
declare(strict_types=1);
// Einrichtung: „Was fehlt noch?“ – alle Einstellungen und Grunddaten auf einen Blick, mit Direkt-Link.
require __DIR__.'/bootstrap.php';if(empty($_SESSION['admin_id']))redirect('index.php');
require_once dirname(__DIR__).'/private/ui.php';require_once dirname(__DIR__).'/private/setup_check.php';$admin=(int)$_SESSION['admin_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){checkCsrf();$hide=($_POST['action']??'')==='hide';gszSettingSet($pdo,'setup_hidden',$hide?'1':'');gszAudit($pdo,$admin,'setup_hint_'.($hide?'hidden':'shown'),[]);
 $_SESSION['app_notice']=$hide?'Hinweis auf „Heute“ ausgeblendet. Diese Seite findest du unter „Einrichtung“ in der Seitenleiste.':'Hinweis auf „Heute“ wieder eingeschaltet.';redirect('einrichtung.php');}
$s=gszSetupSummary($pdo);$groups=[];foreach($s['items'] as $it)$groups[$it[1]][]=$it;$pct=$s['total']?(int)round(100*$s['done']/$s['total']):100;$csrf=csrf();
gszPageStart('Einrichtung','Was noch fehlt, damit die Zentrale alles für dich erledigen kann.');
foreach(['app_error'=>'error','app_notice'=>'notice'] as $k=>$cls)if(isset($_SESSION[$k])){echo '<p class="'.$cls.' flash" role="'.($cls==='error'?'alert':'status').'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}?>
<section class="card"><div class="section-head"><h2><?=$s['done']?> von <?=$s['total']?> erledigt</h2><span><?=$pct?> %</span></div><small class="meter" style="--p:<?=$pct?>%"><i></i></small>
<?php if($s['done']===$s['total']):?><p>✓ Alles eingerichtet. Der Hinweis auf „Heute“ verschwindet von selbst.</p><?php endif?></section>
<?php foreach($groups as $g=>$items):?><section class="card"><h2><?=e($g)?></h2><ul class="setup-list"><?php foreach($items as [$k,,$t,$ok,$hint,$url]):?>
 <li class="<?=$ok?'ok':''?>" id="s-<?=e($k)?>"><span class="st-ic" aria-hidden="true"><?=$ok?'✓':'!'?></span><div><strong><?=e($t)?></strong><?php if(!$ok&&$hint!==''):?><small><?=e(trim($hint))?></small><?php endif?></div><?php if(!$ok):?><a class="btn small primary" href="<?=e($url)?>">Erledigen</a><?php endif?></li><?php endforeach?></ul></section><?php endforeach?>
<form method="post" class="no-print"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><?php if(gszSetting($pdo,'setup_hidden')==='1'):?><input type="hidden" name="action" value="show"><button class="small ghost">Hinweis auf „Heute“ wieder anzeigen</button><?php else:?><input type="hidden" name="action" value="hide"><button class="small ghost">Hinweis auf „Heute“ ausblenden</button><?php endif?></form>
<p class="hint">Kurzanleitung zu allen Bereichen: <a href="hilfe.php">Hilfe</a>.</p>
<?php gszPageEnd();
