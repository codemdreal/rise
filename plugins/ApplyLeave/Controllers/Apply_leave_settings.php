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
        return $this->template->rander('ApplyLeave\Views\settings',array(
            'enabled'=>$this->store->enabled(),'require_reject'=>$this->store->requireRejectMessage(),
            'types'=>$types,'pending'=>$pending,
            'message'=>session()->getFlashdata('apply_leave_message'),'login_user'=>$this->login_user));
    }
    public function save(){
        $this->store->set('enabled',$this->request->getPost('enabled')?'1':'0');
        $this->store->set('require_reject_message',$this->request->getPost('require_reject_message')?'1':'0');
        if($this->request->getPost('seed_types'))$this->store->seedTypes();
        session()->setFlashdata('apply_leave_message','Apply for Leave settings saved.');
        return redirect()->to(get_uri('leave_apply_settings'));
    }
}
