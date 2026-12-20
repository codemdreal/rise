<?php
require __DIR__.'/../Libraries/Store.php';
require __DIR__.'/../Libraries/Widget.php';
use InternRoadmap\Libraries\Store;
use InternRoadmap\Libraries\Widget;
$fail=0;function check($n,$c){global $fail;echo($c?"PASS":"FAIL")." $n\n";if(!$c)$fail++;}
$seed=Store::seedData();
check('3 departments seeded',count($seed)===3);
check('devops 12 topics',count($seed[0][4])===12);
check('se 12 topics',count($seed[1][4])===12);
check('dm 12 topics',count($seed[2][4])===12);
check('week1 dates',Store::weekDates(1)===array('2026-12-15','2026-12-21'));
check('week12 ends cohort end',Store::weekDates(12)[1]==='2027-03-14');
check('auto completed',Store::effectiveStatus(array('status'=>'auto','start_date'=>'2026-12-15','end_date'=>'2026-12-21'),'2026-12-22')==='completed');
check('auto current',Store::effectiveStatus(array('status'=>'auto','start_date'=>'2026-12-15','end_date'=>'2026-12-21'),'2026-12-20')==='current');
check('auto upcoming',Store::effectiveStatus(array('status'=>'auto','start_date'=>'2026-12-22','end_date'=>'2026-12-28'),'2026-12-20')==='upcoming');
check('manual override wins',Store::effectiveStatus(array('status'=>'completed','start_date'=>'2027-01-01','end_date'=>'2027-01-07'),'2026-12-20')==='completed');
$dept=(object)array('id'=>1,'name'=>'DevOps','color'=>'#0B7285','total'=>2,'completed'=>1,'progress'=>50,'topics'=>array(
    (object)array('title'=>'Week 1 — Linux','description'=>'Basics','start_date'=>'2026-12-15','end_date'=>'2026-12-21','effective_status'=>'current'),
    (object)array('title'=>'Week 2 — Docker','description'=>'','start_date'=>'2026-12-22','end_date'=>'2026-12-28','effective_status'=>'upcoming')));
$html=Widget::render(array($dept),'https://intern.digi5.net/intern_roadmap');
check('widget shows now running',strpos($html,'NOW RUNNING')!==false);
check('widget shows upcoming',strpos($html,'UPCOMING')!==false);
check('widget no gradient',stripos($html,'gradient')===false);
check('widget svg icons',strpos($html,'<svg')!==false);
exit($fail?1:0);
