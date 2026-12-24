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
foreach(array('view','add','edit_item','convert','status','assign','select','delete_item','create_pipeline','manage_permissions') as $a)
    check("none cannot $a",Store::canDo('none',$a),false);
check('view can view',Store::canDo('view','view'),true);
foreach(array('add','edit_item','convert','status','assign','select','delete_item','create_pipeline','manage_permissions') as $a)
    check("view cannot $a",Store::canDo('view',$a),false);
foreach(array('view','add','edit_item','convert','create_pipeline') as $a)
    check("edit can $a",Store::canDo('edit',$a),true);
foreach(array('status','assign','select','delete_item','manage_permissions') as $a)
    check("edit cannot $a",Store::canDo('edit',$a),false);
foreach(array('view','add','edit_item','convert','status','assign','select','delete_item','create_pipeline','manage_permissions') as $a)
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

// v1.3 project-dependent creation: no project = no pipeline, ever
check('create without project rejected (supervise)',Store::creationPlan(0,'supervise'),'no_project');
check('create without project rejected (edit)',Store::creationPlan(0,'edit'),'no_project');
check('create in project edit',Store::creationPlan(4,'edit'),'create');
check('create in project supervise',Store::creationPlan(4,'supervise'),'create');
check('create in project view forbidden',Store::creationPlan(4,'view'),'forbidden');
check('create in project none forbidden',Store::creationPlan(4,'none'),'forbidden');
check('create negative project rejected',Store::creationPlan(-3,'supervise'),'no_project');

// v1.3 structure: no sidebar menu, tab-only entry, status labels clear
$index=file_get_contents(__DIR__.'/../index.php');
check('sidebar menu removed',strpos($index,'app_filter_staff_left_menu'),false);
check('project tab hook kept',strpos($index,'app_filter_team_members_project_details_tab')!==false,true);
$tab=file_get_contents(__DIR__.'/../Views/tab.php');
check('tab has New Pipeline',strpos($tab,'New Pipeline')!==false,true);
check('tab has Permissions popup',strpos($tab,'pp-permissions-modal')!==false,true);
check('tab has no standalone link',strpos($tab,"get_uri('project_pipeline')"),false);
check('status label complete',Store::$statuses['done'],'Complete');
check('status label todo',Store::$statuses['todo'],'To Do');
check('status label in progress',Store::$statuses['in_progress'],'In Progress');
check('status label review',Store::$statuses['review'],'In Review');
$board=file_get_contents(__DIR__.'/../Views/board.php');
check('board shows assignee avatar',strpos($board,'initials($assigneeName)')!==false,true);
check('board shows status badge',strpos($board,'statusBg')!==false,true);

// assignee: project members only
check('assignee member allowed',Store::assigneeAllowed(7,array(7,9)),true);
check('assignee outsider rejected',Store::assigneeAllowed(42,array(7,9)),false);
check('assignee unassigned allowed',Store::assigneeAllowed(0,array(7)),true);
check('assignee no members rejects all',Store::assigneeAllowed(7,array()),false);
check('board members json',strpos($board,'data-members')!==false,true);
check('three-dot menu',strpos($board,'pp-menu-btn')!==false,true);

// v1.3.1 accidental-delete recovery: type-the-name confirm + soft restore
check('delete confirm exact name',Store::deleteConfirmMatches('AI Tutor — Student + Parents App','AI Tutor — Student + Parents App'),true);
check('delete confirm trimmed',Store::deleteConfirmMatches('  AI Tutor  ','AI Tutor'),true);
check('delete confirm wrong name',Store::deleteConfirmMatches('AI','AI Tutor'),false);
check('delete confirm empty',Store::deleteConfirmMatches('','AI Tutor'),false);
check('delete confirm case differs',Store::deleteConfirmMatches('ai tutor','AI Tutor'),false);
$store=file_get_contents(__DIR__.'/../Libraries/Store.php');
check('delete is soft',strpos($store,"'deleted'=>1,'updated_at'")!==false,true);
check('delete keeps grants',strpos($store,"aTable())->where('project_id',(int)\$id)->delete()"),false);
check('restore exists',strpos($store,'function restoreProject')!==false,true);
check('one-time ai tutor recovery',strpos($store,'ai_tutor_recovery_v131')!==false,true);
check('tab restore list',strpos($tab,'Deleted pipelines for this project')!==false,true);
check('tab type-name confirm',strpos($tab,'data-confirm-name')!==false,true);

echo $fail? "$fail/$n FAILED\n" : "all $n tests passed\n";
exit($fail?1:0);
