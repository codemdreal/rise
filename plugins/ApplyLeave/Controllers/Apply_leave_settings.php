<?php
namespace ApplyLeave\Controllers;
use App\Controllers\Security_Controller;
use ApplyLeave\Libraries\Store;
class Apply_leave_settings extends Security_Controller {
    private $store;
    public function __construct(){parent::__construct();if(!$this->login_user->is_admin)app_redirect('forbidden');$this->store=new Store();$this->store->ensureInstalled();}
    public function index(){
        $db=db_connect('default');$p=$db->getPrefix();
        $types=$db->table($p.'leave_types')->where('deleted',0)->orderBy('title')->get()->getResult();
        $pending=$db->table($p.'leave_applications')->where('status','pending')->where('deleted',0)->countAllResults();
        $roles=array(); $users=array();
        try{$roles=$db->table($p.'roles')->where('deleted',0)->orderBy('title')->get()->getResult();}catch(\Throwable $e){}
        try{$users=$db->table($p.'users')->select('id,first_name,last_name,role_id')
            ->where('deleted',0)->where('user_type','staff')->where('status','active')
            ->orderBy('first_name')->get()->getResult();}catch(\Throwable $e){}
        return $this->template->rander('ApplyLeave\Views\settings',array(
            'enabled'=>$this->store->enabled(),'require_reject'=>$this->store->requireRejectMessage(),
            'types'=>$types,'pending'=>$pending,'roles'=>$roles,'users'=>$users,
            'period'=>$this->store->period(),'mode'=>$this->store->mode(),
            'role_allowance'=>$this->store->roleAllowance(),'type_allowance'=>$this->store->typeAllowance(),
            'user_allowance'=>$this->store->userAllowance(),
            'message'=>session()->getFlashdata('apply_leave_message'),'login_user'=>$this->login_user));
    }
    public function save(){
        $this->store->set('enabled',$this->request->getPost('enabled')?'1':'0');
        $this->store->set('require_reject_message',$this->request->getPost('require_reject_message')?'1':'0');
        if($this->request->getPost('seed_types'))$this->store->seedTypes();
        session()->setFlashdata('apply_leave_message','Apply for Leave settings saved.');
        return redirect()->to(get_uri('leave_apply_settings'));
    }
    public function save_allowance(){
        $this->store->saveAllowance(
            (string)$this->request->getPost('period'),(string)$this->request->getPost('mode'),
            (array)$this->request->getPost('role_allowance'),(array)$this->request->getPost('type_allowance'),
            (array)$this->request->getPost('user_allowance'));
        session()->setFlashdata('apply_leave_message','Leave allowance settings saved. Blank means no limit.');
        return redirect()->to(get_uri('leave_apply_settings'));
    }
    public function save_type(){
        $db=db_connect('default');$p=$db->getPrefix();
        $id=(int)$this->request->getPost('id');
        $title=trim((string)$this->request->getPost('title'));
        $color=trim((string)$this->request->getPost('color'))?:'#83c340';
        $status=$this->request->getPost('status')==='inactive'?'inactive':'active';
        if($title===''){session()->setFlashdata('apply_leave_message','Leave type name is required.');return redirect()->to(get_uri('leave_apply_settings'));}
        $data=array('title'=>clean_data($title),'color'=>clean_data($color),'status'=>$status);
        if($id)$db->table($p.'leave_types')->where('id',$id)->update($data);
        else{$data['description']='';$data['deleted']=0;$db->table($p.'leave_types')->insert($data);}
        session()->setFlashdata('apply_leave_message','Leave type saved.');
        return redirect()->to(get_uri('leave_apply_settings'));
    }
    public function delete_type(){
        $db=db_connect('default');$p=$db->getPrefix();
        $id=(int)$this->request->getPost('id');
        if($id)$db->table($p.'leave_types')->where('id',$id)->update(array('deleted'=>1));
        session()->setFlashdata('apply_leave_message','Leave type deleted.');
        return redirect()->to(get_uri('leave_apply_settings'));
    }
}
