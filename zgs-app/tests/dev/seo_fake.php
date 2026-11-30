<?php
declare(strict_types=1);
// Nur Tests: nachgestellter DataForSEO-Anbieter mit synthetischen Antworten (kein Netzwerk).
/** Nachgestellter Anbieter: merkt sich Aufträge, liefert synthetische Ergebnisse. */
final class FakeSeo implements GszSeoQueueProvider {
 public array $posted=[];public array $readyIds=[];public array $results=[];public int $posts=0;public ?Throwable $fail=null;private int $seq=0;
 public function collect(array $k):array{return [];}
 public function post(array $tasks):array{if($this->fail)throw $this->fail;$this->posts++;$o=[];foreach($tasks as $t){$id='11111111-0000-0000-0000-'.str_pad((string)++$this->seq,12,'0',STR_PAD_LEFT);$this->posted[$id]=$t;$o[$t['tag']]=$id;}return $o;}
 public function ready():array{return $this->readyIds;}
 public function get(array $ids):array{$o=[];foreach($ids as $id)if(isset($this->results[$id]))$o[$id]=$this->results[$id];return $o;}
 public function test():array{return ['balance'=>1.0];}
 /** Alle offenen Aufträge fertig melden; $own = Position des eigenen Betriebs (0 = nicht gefunden). */
 public function finishAll(callable $ownRank):void{foreach($this->posted as $id=>$t){$r=$ownRank($t);$items=[];for($i=1;$i<=20;$i++){$items[]=$i===$r?['type'=>'maps_search','rank_group'=>$i,'title'=>'Gebäudeservice Zentrum','place_id'=>'ChIJ_OWN','cid'=>'999','rating'=>['value'=>4.9,'votes_count'=>31]]
   :['type'=>'maps_search','rank_group'=>$i,'title'=>'Mitbewerber '.chr(64+($i>3?4:$i)).($i>3?$i:''),'place_id'=>'ChIJ_C'.$i,'cid'=>(string)(100+$i),'rating'=>null];}$this->results[$id]=['status'=>20000,'message'=>'Ok.','items'=>$items];$this->readyIds[]=$id;}}
}
