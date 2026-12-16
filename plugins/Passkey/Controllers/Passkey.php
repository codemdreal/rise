<?php
namespace Passkey\Controllers;
use App\Controllers\App_Controller;
use Passkey\Libraries\Store;
use Passkey\Libraries\WebAuthn;

class Passkey extends App_Controller {
    private $store;
    public function __construct(){parent::__construct();$this->store=new Store();$this->store->ensureInstalled();}
    private function rpId(){return parse_url(base_url(),PHP_URL_HOST);}
    private function origin(){return rtrim(base_url(),'/');}
    private function json($data,$status=200){return $this->response->setStatusCode($status)->setJSON($data);}
    private function body(){$b=json_decode((string)$this->request->getBody(),true);return is_array($b)?$b:array();}
    private function challenge($key){
        $c=WebAuthn::b64uEncode(random_bytes(32));
        \Config\Services::session()->set($key,array('challenge'=>$c,'time'=>time()));
        return $c;
    }
    private function takeChallenge($key){
        $s=\Config\Services::session();$v=$s->get($key);$s->remove($key);
        if(!$v||empty($v['challenge'])||time()-($v['time']??0)>300) throw new \Exception('Session expired. Please try again.');
        return $v['challenge'];
    }
    private function requireLogin(){ $uid=$this->Users_model->login_user_id(); if(!$uid) throw new \Exception('Please sign in first.'); return $uid; }

    public function manage(){
        $uid=$this->Users_model->login_user_id();
        if(!$uid) app_redirect('signin?redirect='.get_uri('passkey/manage'));
        $user=$this->Users_model->get_one($uid);
        return view('Passkey\Views\manage',array('user'=>$user,'credentials'=>$this->store->forUser($uid),'enabled'=>$this->store->enabled()));
    }
    public function register_options(){
        try{
            if(!$this->store->enabled()) throw new \Exception('Passkey login is disabled.');
            $uid=$this->requireLogin(); $user=$this->Users_model->get_one($uid);
            $exclude=array();
            foreach($this->store->forUser($uid) as $c)$exclude[]=array('type'=>'public-key','id'=>$c->credential_id,'transports'=>$c->transports?explode(',',$c->transports):array());
            return $this->json(array('publicKey'=>array(
                'challenge'=>$this->challenge('passkey_reg_challenge'),
                'rp'=>array('name'=>get_setting('app_title')?:'RISE','id'=>$this->rpId()),
                'user'=>array('id'=>WebAuthn::b64uEncode('user-'.$uid),'name'=>$user->email,'displayName'=>trim($user->first_name.' '.$user->last_name)?:$user->email),
                'pubKeyCredParams'=>array(array('type'=>'public-key','alg'=>-7),array('type'=>'public-key','alg'=>-257)),
                'timeout'=>60000,'attestation'=>'none','excludeCredentials'=>$exclude,
                'authenticatorSelection'=>array('residentKey'=>'preferred','requireResidentKey'=>false,'userVerification'=>$this->store->requireUv()?'required':'preferred'),
            )));
        }catch(\Throwable $e){return $this->json(array('error'=>$e->getMessage()),400);}
    }
    public function register_verify(){
        try{
            if(!$this->store->enabled()) throw new \Exception('Passkey login is disabled.');
            $uid=$this->requireLogin(); $b=$this->body();
            $cred=WebAuthn::verifyAttestation($b['attestationObject']??'',base64_decode($b['clientDataJSON']??''),$this->takeChallenge('passkey_reg_challenge'),$this->origin(),$this->rpId(),$this->store->requireUv());
            $name=trim((string)($b['name']??''))?:'Passkey';
            $transports=isset($b['transports'])&&is_array($b['transports'])?implode(',',array_map('strval',$b['transports'])):'';
            $id=$this->store->add($uid,$cred,$name,$transports);
            return $this->json(array('success'=>true,'id'=>$id,'message'=>'Passkey registered. You can now sign in with it.'));
        }catch(\Throwable $e){return $this->json(array('error'=>$e->getMessage()),400);}
    }
    public function login_options(){
        try{
            if(!$this->store->enabled()) throw new \Exception('Passkey login is disabled.');
            return $this->json(array('publicKey'=>array(
                'challenge'=>$this->challenge('passkey_login_challenge'),
                'rpId'=>$this->rpId(),'timeout'=>60000,
                'userVerification'=>$this->store->requireUv()?'required':'preferred',
                'allowCredentials'=>array(),
            )));
        }catch(\Throwable $e){return $this->json(array('error'=>$e->getMessage()),400);}
    }
    public function login_verify(){
        try{
            if(!$this->store->enabled()) throw new \Exception('Passkey login is disabled.');
            $b=$this->body(); $cid=(string)($b['id']??'');
            $row=$this->store->findByCredentialId($cid);
            if(!$row) throw new \Exception('This passkey is not registered here.');
            $signCount=WebAuthn::verifyAssertion($b['authenticatorData']??'',base64_decode($b['clientDataJSON']??''),$b['signature']??'',$this->takeChallenge('passkey_login_challenge'),$this->origin(),$this->rpId(),$row->public_key_pem,(int)$row->alg,(int)$row->sign_count,$this->store->requireUv());
            $user=$this->findActiveUser((int)$row->user_id);
            if(!$user) throw new \Exception('This account cannot sign in. Ask your administrator.');
            $this->store->touch($row->id,$signCount);
            $session=\Config\Services::session();$session->regenerate(true);$session->set('user_id',(int)$row->user_id);
            try{app_hooks()->do_action('app_hook_after_signin');}catch(\Throwable $ex){log_message('error','[ERROR] {exception}',array('exception'=>$ex));}
            $redirect=isset($b['redirect'])?(string)$b['redirect']:'';
            $target=(strpos($redirect,$this->origin())===0)?$redirect:get_uri('dashboard/view');
            return $this->json(array('success'=>true,'redirect'=>$target));
        }catch(\Throwable $e){return $this->json(array('error'=>$e->getMessage()),400);}
    }
    private function findActiveUser($id){
        $db=db_connect('default');
        $u=$db->table($db->getPrefix().'users')->select('id,user_type,client_id')->where('id',$id)->where('status','active')->where('deleted',0)->where('disable_login',0)->get()->getRow();
        if(!$u)return null;
        if($u->user_type==='client'){
            if(get_setting('disable_client_login'))return null;
            $c=$db->table($db->getPrefix().'clients')->select('id')->where('id',(int)$u->client_id)->where('deleted',0)->get()->getRow();
            if(!$c)return null;
        }
        return $u;
    }
    public function delete(){
        try{$uid=$this->requireLogin();$b=$this->body();$this->store->delete($uid,(int)($b['id']??0));return $this->json(array('success'=>true,'message'=>'Passkey deleted.'));}
        catch(\Throwable $e){return $this->json(array('error'=>$e->getMessage()),400);}
    }
    public function rename(){
        try{$uid=$this->requireLogin();$b=$this->body();$name=trim((string)($b['name']??''));if($name==='')throw new \Exception('Name is required.');$this->store->rename($uid,(int)($b['id']??0),$name);return $this->json(array('success'=>true));}
        catch(\Throwable $e){return $this->json(array('error'=>$e->getMessage()),400);}
    }
}
