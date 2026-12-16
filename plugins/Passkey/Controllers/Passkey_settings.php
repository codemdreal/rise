<?php
namespace Passkey\Controllers;
use App\Controllers\Security_Controller;
use Passkey\Libraries\Store;
class Passkey_settings extends Security_Controller {
    private $store;
    public function __construct(){parent::__construct();if(!$this->login_user->is_admin)app_redirect('forbidden');$this->store=new Store();$this->store->ensureInstalled();}
    public function index(){
        return $this->template->rander('Passkey\Views\settings',array(
            'enabled'=>$this->store->enabled(),'require_uv'=>$this->store->requireUv(),
            'count'=>$this->store->countAll(),'rp_id'=>parse_url(base_url(),PHP_URL_HOST),
            'message'=>session()->getFlashdata('passkey_message'),'login_user'=>$this->login_user));
    }
    public function save(){
        $this->store->set('enabled',$this->request->getPost('enabled')?'1':'0');
        $this->store->set('require_uv',$this->request->getPost('require_uv')?'1':'0');
        session()->setFlashdata('passkey_message','Passkey settings saved.');
        return redirect()->to(get_uri('passkey_settings'));
    }
}
