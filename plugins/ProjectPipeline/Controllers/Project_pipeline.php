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
    private function back(){return redirect()->to(get_uri('project_pipeline'));}
    private function guardPlugin(){
        if($this->store->canAccessPlugin($this->login_user))return true;
        $this->flash('You do not have access to Project Pipeline. Ask an admin.');
        return false;
    }
    private function guardProject($projectId){
        $p=$this->store->project($projectId);
        if($p&&$this->store->canAccessProject($p,$this->login_user))return $p;
        $this->flash('You do not have access to that project.');
        return null;
    }
    public function index(){
        if(!$this->guardPlugin())return $this->template->rander('ProjectPipeline\Views\index',array(
            'denied'=>true,'projects'=>array(),'is_admin'=>$this->isAdmin(),
            'message'=>session()->getFlashdata('project_pipeline_message'),'login_user'=>$this->login_user));
        $projects=$this->store->projects($this->login_user);
        $staff=array();foreach($this->store->staff() as $u)$staff[(int)$u->id]=trim($u->first_name.' '.$u->last_name);
        $grants=array();foreach($projects as $p)$grants[(int)$p->id]=$this->store->grants($p->id);
        return $this->template->rander('ProjectPipeline\Views\index',array(
            'denied'=>false,'projects'=>$projects,'staff'=>$staff,'staff_list'=>$this->store->staff(),
            'roles'=>$this->store->roles(),'grants'=>$grants,
            'plugin_grants'=>$this->store->grants(0),'rise_projects'=>$this->store->riseProjects(),
            'access_mode'=>$this->store->setting('access_mode','all_staff'),
            'stages'=>Store::$stages,'statuses'=>Store::$statuses,
            'is_admin'=>$this->isAdmin(),
            'message'=>session()->getFlashdata('project_pipeline_message'),
            'login_user'=>$this->login_user));
    }
    public function save_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can manage projects.');return $this->back();}
        $name=trim((string)$this->request->getPost('name'));
        if($name===''){$this->flash('Project name is required.');return $this->back();}
        $id=$this->store->saveProject((int)$this->request->getPost('id'),clean_data($name),
            clean_data(trim((string)$this->request->getPost('description'))),
            clean_data(trim((string)$this->request->getPost('color'))),
            trim((string)$this->request->getPost('visibility')),(int)$this->request->getPost('linked_project_id'));
        $this->store->setGrants($id,$this->request->getPost('role_ids')?:array(),$this->request->getPost('user_ids')?:array());
        $this->flash('Project saved.');return $this->back();
    }
    // Tab inside the RISE project page (app_filter_team_members_project_details_tab)
    public function tab($riseProjectId=0){
        $riseProjectId=(int)$riseProjectId;
        $staff=array();foreach($this->store->staff() as $u)$staff[(int)$u->id]=trim($u->first_name.' '.$u->last_name);
        $data=array('rise_project'=>$this->store->riseProject($riseProjectId),'pipeline'=>null,
            'staff'=>$staff,'stages'=>Store::$stages,'statuses'=>Store::$statuses,'is_admin'=>$this->isAdmin());
        if($this->store->canAccessPlugin($this->login_user)){
            $pp=$this->store->projectByLinked($riseProjectId);
            if($pp&&$this->store->canAccessProject($pp,$this->login_user))$data['pipeline']=$this->store->withItems($pp);
        }
        return view('ProjectPipeline\Views\tab',$data);
    }
    public function delete_project(){
        if(!$this->isAdmin()){$this->flash('Only an admin can delete projects.');return $this->back();}
        $this->store->deleteProject((int)$this->request->getPost('id'));
        $this->flash('Project deleted.');return $this->back();
    }
    public function save_item(){
        if(!$this->guardPlugin())return $this->back();
        $projectId=(int)$this->request->getPost('project_id');
        if(!$this->guardProject($projectId))return $this->back();
        $title=trim((string)$this->request->getPost('title'));
        if($title===''){$this->flash('Item title is required.');return $this->back();}
        $this->store->saveItem((int)$this->request->getPost('id'),$projectId,
            trim((string)$this->request->getPost('stage')),clean_data($title),
            clean_data(trim((string)$this->request->getPost('description'))),
            trim((string)$this->request->getPost('version')),
            $this->request->getPost('selected')?1:0,
            (int)$this->request->getPost('assignee_id'),
            trim((string)$this->request->getPost('status')),
            (int)$this->request->getPost('sort_order'));
        $this->flash('Item saved.');return $this->back();
    }
    public function delete_item(){
        if(!$this->isAdmin()){$this->flash('Only an admin can delete items.');return $this->back();}
        $this->store->deleteItem((int)$this->request->getPost('id'));
        $this->flash('Item deleted.');return $this->back();
    }
    public function save_permissions(){
        if(!$this->isAdmin()){$this->flash('Only an admin can manage permissions.');return $this->back();}
        $mode=trim((string)$this->request->getPost('access_mode'));
        if(!in_array($mode,array('all_staff','restricted'),true))$mode='all_staff';
        $this->store->setSetting('access_mode',$mode);
        $this->store->setGrants(0,$this->request->getPost('role_ids')?:array(),$this->request->getPost('user_ids')?:array());
        $this->flash('Plugin permissions saved.');return $this->back();
    }
}
