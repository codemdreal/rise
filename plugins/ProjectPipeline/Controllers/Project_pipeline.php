<?php
namespace ProjectPipeline\Controllers;
use App\Controllers\Security_Controller;
use ProjectPipeline\Libraries\Store;
class Project_pipeline extends Security_Controller {
    private $store;
    public function __construct(){
        parent::__construct();
        $this->access_only_team_members();
        $this->store=new Store();$this->store->ensureInstalled();
    }
    private function isAdmin(){return !empty($this->login_user->is_admin);}
    // Toast message survives the redirect to the project page and is shown
    // (and cleared) when the Pipeline tab content loads.
    private function flash($m){session()->set('project_pipeline_message',$m);}
    private function takeMessage(){
        $m=session()->get('project_pipeline_message');
        if($m)session()->remove('project_pipeline_message');
        return $m;
    }
    // return_to: "tab:<riseProjectId>" goes back to that project page
    private function back(){
        $rt=(string)$this->request->getPost('return_to');
        if(preg_match('/^tab:(\d+)$/',$rt,$m))return redirect()->to(get_uri('projects/view/'.(int)$m[1]));
        return redirect()->to(get_uri('project_pipeline'));
    }
    private function staffMap(){
        $staff=array();foreach($this->store->staff() as $u)$staff[(int)$u->id]=trim($u->first_name.' '.$u->last_name);
        return $staff;
    }
    // Standalone page: pipelines no longer live here. Notice for everyone,
    // plus an admin rescue list for legacy pipelines with no RISE project.
    public function index(){
        return $this->template->rander('ProjectPipeline\Views\index',array(
            'is_admin'=>$this->isAdmin(),'login_user'=>$this->login_user,
            'message'=>$this->takeMessage(),
            'unlinked'=>$this->isAdmin()?$this->store->unlinkedPipelines():array(),
            'deleted_pipelines'=>$this->isAdmin()?$this->store->deletedPipelines():array(),
            'rise_projects'=>$this->isAdmin()?$this->store->riseProjects():array()));
    }
    // Tab inside the RISE project page: list this project's pipelines, open
    // one to its board. $pipelineId preselects a board.
    public function tab($riseProjectId=0,$pipelineId=0){
        $riseProjectId=(int)$riseProjectId;$pipelineId=(int)$pipelineId;
        $riseProject=$this->store->riseProject($riseProjectId);
        $pipelines=$riseProject?$this->store->pipelinesForProject($riseProjectId,$this->login_user):array();
        $pluginLevel=$this->store->pluginLevel($this->login_user);
        $grants=array();foreach($pipelines as $p)$grants[(int)$p->id]=$this->store->grants($p->id);
        $members=$riseProject?$this->store->projectMembers($riseProjectId):array();
        foreach($pipelines as $p)$p->members=$members;
        return view('ProjectPipeline\Views\tab',array(
            'rise_project'=>$riseProject,'pipelines'=>$pipelines,'selected_id'=>$pipelineId,
            'plugin_level'=>$pluginLevel,
            'can_create'=>Store::creationPlan($riseProjectId,$pluginLevel)==='create',
            'staff'=>$this->staffMap(),'staff_list'=>$this->store->staff(),
            'roles'=>$this->store->roles(),'grants'=>$grants,'levels'=>Store::$levels,
            'plugin_grants'=>$this->store->grants(0),
            'access_mode'=>$this->store->setting('access_mode','all_staff'),
            'default_level'=>Store::validLevel($this->store->setting('default_level','edit'),'edit'),
            'deleted_pipelines'=>$this->isAdmin()?array_values(array_filter(
                $this->store->deletedPipelines(),
                function($p)use($riseProjectId){return (int)$p->linked_project_id===$riseProjectId;})):array(),
            'stages'=>Store::$stages,'statuses'=>Store::$statuses,'is_admin'=>$this->isAdmin(),
            'login_user'=>$this->login_user,'message'=>$this->takeMessage()));
    }
    // Create a pipeline inside a RISE project. Without a project: impossible.
    // Who may create: Edit or above at plugin level (admin is Supervise).
    // View only cannot create.
    public function create_pipeline(){
        $riseProjectId=(int)$this->request->getPost('rise_project_id');
        $level=$this->store->pluginLevel($this->login_user);
        $plan=Store::creationPlan($riseProjectId,$level);
        if($plan==='no_project'){
            $this->flash('A pipeline belongs to a project. Open a project and create it in the Project Pipeline tab.');
            return $this->back();
        }
        if($plan==='forbidden'){
            $this->flash('You need Edit permission to create a pipeline. View only cannot create.');
            return $this->back();
        }
        if(!$this->store->riseProject($riseProjectId)){
            $this->flash('Project not found.');return $this->back();
        }
        $name=trim((string)$this->request->getPost('name'));
        if($name===''){$this->flash('Pipeline name is required.');return $this->back();}
        $id=$this->store->createPipeline($riseProjectId,clean_data($name),
            clean_data(trim((string)$this->request->getPost('description'))),
            clean_data(trim((string)$this->request->getPost('color'))));
        $this->flash($id?'Pipeline created: '.$name:'Could not create the pipeline.');
        return $this->back();
    }
    // Edit an existing pipeline (admin). Creation here is refused: pipelines
    // are created inside a project tab only. The project link never changes.
    public function save_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can edit pipelines.');return $this->back();}
        $id=(int)$this->request->getPost('id');
        if(!$id){
            $this->flash('A pipeline belongs to a project. Open a project and create it in the Project Pipeline tab.');
            return $this->back();
        }
        $existing=$this->store->project($id);
        if(!$existing){$this->flash('Pipeline not found.');return $this->back();}
        $name=trim((string)$this->request->getPost('name'));
        if($name===''){$this->flash('Pipeline name is required.');return $this->back();}
        $this->store->saveProject($id,clean_data($name),
            clean_data(trim((string)$this->request->getPost('description'))),
            clean_data(trim((string)$this->request->getPost('color'))),
            $existing->visibility,(int)$existing->linked_project_id);
        $this->flash('Pipeline saved.');return $this->back();
    }
    // Delete needs the pipeline name typed exactly (accidental-delete guard).
    // It is a soft delete: an admin can Restore it with all items/permissions.
    public function delete_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can delete pipelines.');return $this->back();}
        $pipeline=$this->store->project((int)$this->request->getPost('id'));
        if(!$pipeline){$this->flash('Pipeline not found.');return $this->back();}
        if(!Store::deleteConfirmMatches($this->request->getPost('confirm_name'),$pipeline->name)){
            $this->flash('Not deleted: type the pipeline name exactly to confirm.');return $this->back();}
        $this->store->deleteProject((int)$pipeline->id);
        $this->flash('Pipeline deleted: '.$pipeline->name.'. An admin can restore it from Deleted pipelines.');
        return $this->back();
    }
    public function restore_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can restore pipelines.');return $this->back();}
        $ok=$this->store->restoreProject((int)$this->request->getPost('id'));
        $this->flash($ok?'Pipeline restored with all its items.':'That pipeline could not be restored.');
        return $this->back();
    }
    // Admin rescue: attach a legacy unlinked pipeline to a RISE project.
    public function attach_pipeline(){
        if(!$this->isAdmin()){$this->flash('Only an admin can attach pipelines.');return $this->back();}
        $ok=$this->store->attachPipeline((int)$this->request->getPost('id'),
            (int)$this->request->getPost('rise_project_id'));
        $this->flash($ok?'Pipeline attached to the project. It now appears in that project\'s Project Pipeline tab.'
            :'Could not attach: pick a valid project.');
        return $this->back();
    }
    // Level for a posted pipeline, or null (with flash) when not even viewable
    private function projectAndLevel($projectId){
        $p=$this->store->project($projectId);
        if(!$p){$this->flash('Pipeline not found.');return null;}
        $level=$this->store->levelFor($p,$this->login_user);
        if($level==='none'){$this->flash('You do not have access to that pipeline. Ask an admin.');return null;}
        return array($p,$level);
    }
    public function save_item(){
        $found=$this->projectAndLevel((int)$this->request->getPost('project_id'));
        if(!$found)return $this->back();
        list($project,$level)=$found;
        if(!Store::canDo($level,'add')){
            $this->flash('You have View only access on this pipeline, so you cannot add or edit items.');
            return $this->back();
        }
        $title=trim((string)$this->request->getPost('title'));
        if($title===''){$this->flash('Item title is required.');return $this->back();}
        $id=(int)$this->request->getPost('id');
        $existing=$id?$this->store->item($id):null;
        if($id&&(!$existing||(int)$existing->project_id!==(int)$project->id)){
            $this->flash('Item not found in this pipeline.');return $this->back();
        }
        $memberIds=$this->store->projectMemberIds($project->linked_project_id);
        if(Store::canDo($level,'status')){
            $status=trim((string)$this->request->getPost('status'));
            $assignee=(int)$this->request->getPost('assignee_id');
            $selected=$this->request->getPost('selected')?1:0;
            if(!Store::assigneeAllowed($assignee,$memberIds)){
                $this->flash('Only members of this RISE project can be assigned. Add them to the project first.');
                return $this->back();
            }
        }else{
            $status=$existing?$existing->status:'todo';
            // New items go to the creator only when they are a project member.
            $assignee=$existing?(int)$existing->assignee_id
                :(Store::assigneeAllowed($this->login_user->id,$memberIds)?(int)$this->login_user->id:0);
            $selected=$existing?(int)$existing->selected:1;
        }
        $this->store->saveItem($id,(int)$project->id,
            trim((string)$this->request->getPost('stage')),clean_data($title),
            clean_data(trim((string)$this->request->getPost('description'))),
            trim((string)$this->request->getPost('version')),
            $selected,$assignee,$status,
            (int)$this->request->getPost('sort_order'),(int)$this->login_user->id);
        $this->flash($id?'Item saved.':'Item added.');return $this->back();
    }
    public function delete_item(){
        $item=$this->store->item((int)$this->request->getPost('id'));
        if(!$item){$this->flash('Item not found.');return $this->back();}
        $found=$this->projectAndLevel((int)$item->project_id);
        if(!$found)return $this->back();
        if(!Store::canDo($found[1],'delete_item')){
            $this->flash('Only Supervise access can delete items.');return $this->back();
        }
        $this->store->deleteItem((int)$item->id);
        $this->flash('Item deleted.');return $this->back();
    }
    // Idea -> Feature and Feature -> RISE Task (task in the same project the
    // pipeline belongs to). Convert permission = Edit or above.
    public function convert_feature(){return $this->convert('feature');}
    public function convert_task(){return $this->convert('task');}
    private function convert($target){
        $item=$this->store->item((int)$this->request->getPost('id'));
        if(!$item){$this->flash('Item not found.');return $this->back();}
        $found=$this->projectAndLevel((int)$item->project_id);
        if(!$found)return $this->back();
        list($project,$level)=$found;
        if(!Store::canDo($level,'convert')){
            $this->flash('You need Edit permission to convert. View only cannot convert.');
            return $this->back();
        }
        if($target==='feature'){
            $r=$this->store->convertIdeaToFeature($item,(int)$this->login_user->id);
            if($r['result']==='create')$this->flash('Converted to Feature: '.$r['item']->title);
            elseif($r['result']==='already')$this->flash('Already converted to Feature: '.$r['item']->title);
            else $this->flash('Only an Idea item can be converted to a Feature.');
        }else{
            $r=$this->store->convertFeatureToTask($item,$project,(int)$this->login_user->id);
            if($r['result']==='create')$this->flash('RISE Task created: #'.(int)$r['task']->id.' '.$r['task']->title);
            elseif($r['result']==='already')$this->flash('Already converted to RISE Task #'.(int)$r['task']->id.': '.$r['task']->title);
            elseif($r['result']==='no_linked_project')$this->flash('This pipeline has no project yet. An admin must attach it to a project first.');
            else $this->flash('Only a Feature item can be converted to a Task.');
        }
        return $this->back();
    }
    private function postedLevels($field){
        $out=array();
        foreach((array)$this->request->getPost($field) as $id=>$level)
            $out[(int)$id]=Store::validLevel(trim((string)$level));
        return $out;
    }
    // Plugin-wide permissions: admin only (Permissions popup, admin section).
    public function save_permissions(){
        if(!$this->isAdmin()){$this->flash('Only an admin can manage plugin permissions.');return $this->back();}
        $mode=trim((string)$this->request->getPost('access_mode'));
        if(!in_array($mode,array('all_staff','restricted'),true))$mode='all_staff';
        $this->store->setSetting('access_mode',$mode);
        $default=Store::validLevel(trim((string)$this->request->getPost('default_level')),'edit');
        if($default==='none')$default='view';
        $this->store->setSetting('default_level',$default);
        $this->store->setGrantLevels(0,$this->postedLevels('role_level'),$this->postedLevels('user_level'));
        $this->flash('Plugin permissions saved.');return $this->back();
    }
    // Per-pipeline permissions (Permissions popup): admin, or a Supervisor of
    // this pipeline (someone an admin gave Supervise). Edit/View cannot.
    public function save_project_permissions(){
        $project=$this->store->project((int)$this->request->getPost('project_id'));
        if(!$project){$this->flash('Pipeline not found.');return $this->back();}
        $level=$this->store->levelFor($project,$this->login_user);
        if(!$this->isAdmin()&&!Store::canDo($level,'manage_permissions')){
            $this->flash('Only an admin or a Supervisor of this pipeline can change permissions.');
            return $this->back();
        }
        $visibility=trim((string)$this->request->getPost('visibility'));
        if(!in_array($visibility,array('inherit','restricted'),true))$visibility='inherit';
        $roleLevels=$this->postedLevels('role_level');
        $userLevels=$this->postedLevels('user_level');
        // A non-admin Supervisor cannot lock themselves out of the pipeline.
        if(!$this->isAdmin()&&$visibility==='restricted')
            $userLevels[(int)$this->login_user->id]='supervise';
        $this->store->saveProject((int)$project->id,$project->name,$project->description,
            $project->color,$visibility,(int)$project->linked_project_id);
        $this->store->setGrantLevels((int)$project->id,$roleLevels,$userLevels);
        $this->flash('Permissions saved for '.$project->name.'.');return $this->back();
    }
}
