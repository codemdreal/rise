<?php
require __DIR__.'/../Libraries/Store.php';
use ProjectPipeline\Libraries\Store;
$fail=0;$n=0;
function check($label,$got,$want){global $fail,$n;$n++;
    if($got!==$want){$fail++;echo "FAIL $label: got ".var_export($got,true)." want ".var_export($want,true)."\n";}}

// seed sanity
$seed=Store::seedItems();
check('seed idea',count($seed['idea']),11);
check('seed feature',count($seed['feature']),13);

// level resolution: admin / inherit / restricted / grants
check('admin supervise',Store::resolveLevel(true,'none','restricted',null),'supervise');
check('inherit plugin edit',Store::resolveLevel(false,'edit','inherit',null),'edit');
check('inherit plugin view',Store::resolveLevel(false,'view','inherit','supervise'),'view');
check('restricted no grant',Store::resolveLevel(false,'edit','restricted',null),'none');
check('restricted view grant',Store::resolveLevel(false,'none','restricted','view'),'view');
check('restricted supervise grant',Store::resolveLevel(false,'none','restricted','supervise'),'supervise');
check('bad level none',Store::resolveLevel(false,'bogus','inherit',null),'none');

// action matrix per level
foreach(array('view','add','edit_item','convert','status','assign','select','delete_item') as $a)
    check("none cannot $a",Store::canDo('none',$a),false);
check('view can view',Store::canDo('view','view'),true);
foreach(array('add','edit_item','convert','status','assign','select','delete_item') as $a)
    check("view cannot $a",Store::canDo('view',$a),false);
foreach(array('view','add','edit_item','convert') as $a)
    check("edit can $a",Store::canDo('edit',$a),true);
foreach(array('status','assign','select','delete_item') as $a)
    check("edit cannot $a",Store::canDo('edit',$a),false);
foreach(array('view','add','edit_item','convert','status','assign','select','delete_item') as $a)
    check("supervise can $a",Store::canDo('supervise',$a),true);
check('unknown action denied',Store::canDo('supervise','bogus'),false);

// conversion dedupe / stage rules (Edit+ gate itself is canDo convert above)
check('idea->feature create',Store::conversionPlan('idea',0,'feature'),'create');
check('idea->feature dedupe',Store::conversionPlan('idea',42,'feature'),'already');
check('feature->feature wrong',Store::conversionPlan('feature',0,'feature'),'wrong_stage');
check('feature->task create',Store::conversionPlan('feature',0,'task'),'create');
check('feature->task dedupe',Store::conversionPlan('feature',7,'task'),'already');
check('idea->task wrong',Store::conversionPlan('idea',0,'task'),'wrong_stage');
check('ui->task wrong',Store::conversionPlan('ui',0,'task'),'wrong_stage');

echo $fail? "$fail/$n FAILED\n" : "all $n tests passed\n";
exit($fail?1:0);
