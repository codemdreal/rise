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
    private function flash($m){session()->setFlashdata('project_pipeline_message',$m);}
    // return_to: "tab:<riseProjectId>" goes back to that project page, anything else to the board
    private function back(){
        $rt=(string)$this->request->getPost('return_to');
        if(preg_match('/^tab:(\d+)$/',$rt,$m))return redirect()->to(get_uri('projects/view/'.(int)$m[1]));
        return redirect()->to(get_uri('project_pipeline'));
    }
    private function staffMap(){
        $staff=array();foreach($this->store->staff() as $u)$staff[(int)$u->id]=trim($u->first_name.' '.$u->last_name);
        return $staff;
    }
    public function index(){
        $base=array('is_admin'=>$this->isAdmin(),'login_user'=>$this->login_user,
            'message'=>session()->getFlashdata('project_pipeline_message'));
        if(!$this->store->canAccessPlugin($this->login_user))
            return $this->template->rander('ProjectPipeline\Views\index',array_merge($base,array(
                'denied'=>true,'projects'=>array())));
        $projects=$this->store->projects($this->login_user);
        $grants=array();foreach($projects as $p)$grants[(int)$p->id]=$this->store->grants($p->id);
        return $this->template->rander('ProjectPipeline\Views\index',array_merge($base,array(
            'denied'=>false,'projects'=>$projects,'staff'=>$this->staffMap(),'staff_list'=>$this->store->staff(),
            'roles'=>$this->store->roles(),'grants'=>$grants,'levels'=>Store::$levels,
            'plugin_grants'=>$this->store->grants(0),'rise_projects'=>$this->store->riseProjects(),
            'access_mode'=>$this->store->setting('access_mode','all_staff'),
            'default_level'=>Store::validLevel($this->store->setting('default_level','edit'),'edit'),
            'stages'=>Store::$stages,'statuses'=>Store::$statuses)));
    }
    // Tab inside the RISE project page (app_filter_team_members_project_details_tab)
    public function tab($riseProjectId=0){
        $riseProjectId=(int)$riseProjectId;
        $data=array('rise_project'=>$this->store->riseProject($riseProjectId),'pipeline'=>null,'my_level'=>'none',
            'staff'=>$this->staffMap(),'staff_list'=>$this->store->staff(),'levels'=>Store::$levels,
            'stages'=>Store::$stages,'statuses'=>Store::$statuses,'is_admin'=>$this->isAdmin(),
            'login_user'=>$this->login_user,'message'=>session()->getFlashdata('project_pipeline_message'));
        $pp=$this->store->projectByLinked($riseProjectId);
        if($pp){
            $level=$this->store->levelFor($pp,$this->login_user);
            $data['my_level']=$level;
            if($level!=='none'){$data['pipeline']=$this->store->withItems($pp);$data['pipeline']->my_level=$level;}
        }
        return view('ProjectPipeline\Views\tab',$data);
    }
    public function save_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can manage projects.');return $this->back();}
        $name=trim((string)$this->request->getPost('name'));
        if($name===''){$this->flash('Project name is required.');return $this->back();}
        $this->store->saveProject((int)$this->request->getPost('id'),clean_data($name),
            clean_data(trim((string)$this->request->getPost('description'))),
            clean_data(trim((string)$this->request->getPost('color'))),
            trim((string)$this->request->getPost('visibility')),(int)$this->request->getPost('linked_project_id'));
        // permission levels are saved separately so editing a project never wipes them
        $this->flash('Project saved.');return $this->back();
    }
    public function delete_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can delete projects.');return $this->back();}
        $this->store->deleteProject((int)$this->request->getPost('id'));
        $this->flash('Project deleted.');return $this->back();
    }
    // Level for a posted project, or null (with flash) when the user may not even view it
    private function projectAndLevel($projectId){
        $p=$this->store->project($projectId);
        if(!$p){$this->flash('Project not found.');return null;}
        $level=$this->store->levelFor($p,$this->login_user);
        if($level==='none'){$this->flash('You do not have access to that project. Ask an admin.');return null;}
        return array($p,$level);
    }
    public function save_item(){
        $found=$this->projectAndLevel((int)$this->request->getPost('project_id'));
        if(!$found)return $this->back();
        list($project,$level)=$found;
        if(!Store::canDo($level,'add')){
            $this->flash('You have View only access on this project, so you cannot add or edit items.');
            return $this->back();
        }
        $title=trim((string)$this->request->getPost('title'));
        if($title===''){$this->flash('Item title is required.');return $this->back();}
        $id=(int)$this->request->getPost('id');
        $existing=$id?$this->store->item($id):null;
        if($id&&(!$existing||(int)$existing->project_id!==(int)$project->id)){
            $this->flash('Item not found in this project.');return $this->back();
        }
        if(Store::canDo($level,'status')){
            // Supervise/admin: status, assignee and selection are theirs to change
            $status=trim((string)$this->request->getPost('status'));
            $assignee=(int)$this->request->getPost('assignee_id');
            $selected=$this->request->getPost('selected')?1:0;
        }else{
            // Edit: content only. Status/assignee/selection are preserved (new items start
            // as To Do, assigned to the person who added them, included in the plan).
            $status=$existing?$existing->status:'todo';
            $assignee=$existing?(int)$existing->assignee_id:(int)$this->login_user->id;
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
    // Idea -> Feature and Feature -> RISE Task. Convert permission = Edit or above.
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
            elseif($r['result']==='no_linked_project')$this->flash('Link this pipeline to a RISE project first, then convert to Task.');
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
    public function save_permissions(){
        if(!$this->isAdmin()){$this->flash('Only an admin can manage permissions.');return $this->back();}
        $mode=trim((string)$this->request->getPost('access_mode'));
        if(!in_array($mode,array('all_staff','restricted'),true))$mode='all_staff';
        $this->store->setSetting('access_mode',$mode);
        $default=Store::validLevel(trim((string)$this->request->getPost('default_level')),'edit');
        if($default==='none')$default='view';
        $this->store->setSetting('default_level',$default);
        $this->store->setGrantLevels(0,$this->postedLevels('role_level'),$this->postedLevels('user_level'));
        $this->flash('Plugin permissions saved.');return $this->back();
    }
    public function save_project_permissions(){
        if(!$this->isAdmin()){$this->flash('Only an admin can manage permissions.');return $this->back();}
        $project=$this->store->project((int)$this->request->getPost('project_id'));
        if(!$project){$this->flash('Project not found.');return $this->back();}
        $visibility=trim((string)$this->request->getPost('visibility'));
        if(!in_array($visibility,array('inherit','restricted'),true))$visibility='inherit';
        $this->store->saveProject((int)$project->id,$project->name,$project->description,
            $project->color,$visibility,(int)$project->linked_project_id);
        $this->store->setGrantLevels((int)$project->id,$this->postedLevels('role_level'),$this->postedLevels('user_level'));
        $this->flash('Permissions saved for '.$project->name.'.');return $this->back();
    }
}
