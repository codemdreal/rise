<?php
require __DIR__.'/../Libraries/Store.php';
use ApplyLeave\Libraries\Store;
$fail=0;function check($n,$c){global $fail;echo($c?"PASS":"FAIL")." $n\n";if(!$c)$fail++;}
check('reject needs message',Store::validateDecision('rejected','',true)!=='');
check('reject with message ok',Store::validateDecision('rejected','No cover',true)==='');
check('approve no message ok',Store::validateDecision('approved','',true)==='');
check('bad status',Store::validateDecision('pending','x',true)!=='');
check('days same',Store::daysBetween('2026-12-20','2026-12-20')===1);
check('days range',Store::daysBetween('2026-12-20','2026-12-22')===3);
check('days invalid',Store::daysBetween('2026-12-22','2026-12-20')===0);
check('12 default types',count(Store::defaultTypes())===12);
check('period year',Store::periodRange('year','2026-12-20')===array('2026-01-01','2026-12-31'));
check('period month',Store::periodRange('month','2026-02-10')===array('2026-02-01','2026-02-28'));
check('num trim',Store::num(2.50)==='2.5'&&Store::num(3)==='3');
exit($fail?1:0);
