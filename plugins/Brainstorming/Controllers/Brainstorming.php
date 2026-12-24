<?php
namespace Brainstorming\Controllers;
use App\Controllers\Security_Controller;
use Brainstorming\Libraries\Store;
class Brainstorming extends Security_Controller {
    private $store; private $public=false;
    public function __construct(){
        $uri=uri_string();
        $this->public=(strpos($uri,'brainstorming/verify_token')!==false);
        parent::__construct(!$this->public);
        $this->store=new Store();$this->store->ensureInstalled();
        if(!$this->public)$this->access_only_team_members();
    }
    private function json($data,$code=200){return $this->response->setStatusCode($code)
        ->setHeader('Content-Type','application/json')->setBody(json_encode($data));}
    private function userName(){return trim(($this->login_user->first_name??'').' '.($this->login_user->last_name??''))?:'Team member';}
    // Tab inside RISE project page
    public function tab($projectId=0){
        $projectId=(int)$projectId;$project=$this->store->project($projectId);
        $allowed=$project&&$this->store->canAccessProject($projectId,$this->login_user);
        return view('Brainstorming\Views\tab',array('project'=>$project,'allowed'=>$allowed,
            'boards'=>$allowed?$this->store->boards($projectId):array(),'is_admin'=>!empty($this->login_user->is_admin)));
    }
    public function index(){
        return $this->template->rander('Brainstorming\Views\index',array());
    }
    public function create_board(){
        $projectId=(int)$this->request->getPost('project_id');
        $title=trim((string)$this->request->getPost('title'))?:'Untitled board';
        if(!$this->store->canAccessProject($projectId,$this->login_user))return $this->json(array('error'=>'No access to this project'),403);
        $id=$this->store->createBoard($projectId,clean_data($title),(int)$this->login_user->id);
        return $this->json(array('id'=>$id,'url'=>get_uri('brainstorming/board/'.$id)));
    }
    public function rename_board(){
        $b=$this->store->board((int)$this->request->getPost('id'));
        if(!$b||!$this->store->canAccessProject($b->project_id,$this->login_user))return $this->json(array('error'=>'No access'),403);
        $this->store->renameBoard($b->id,clean_data(trim((string)$this->request->getPost('title'))?:$b->title));
        return $this->json(array('ok'=>true));
    }
    public function delete_board(){
        $b=$this->store->board((int)$this->request->getPost('id'));
        if(!$b||!$this->store->canAccessProject($b->project_id,$this->login_user))return $this->json(array('error'=>'No access'),403);
        if(empty($this->login_user->is_admin)&&(int)$b->created_by!==(int)$this->login_user->id)
            return $this->json(array('error'=>'Only the board creator or an admin can delete this board'),403);
        $this->store->deleteBoard($b->id);return $this->json(array('ok'=>true));
    }
    public function board($id=0){
        $b=$this->store->board((int)$id);
        if(!$b||!$this->store->canAccessProject($b->project_id,$this->login_user))
            return $this->response->setStatusCode(403)->setBody('You do not have access to this board.');
        $project=$this->store->project($b->project_id);
        $token=Store::signToken(array('board'=>(int)$b->id,'user'=>(int)$this->login_user->id,
            'name'=>$this->userName(),'exp'=>time()+8*3600),$this->store->setting('token_secret'));
        return view('Brainstorming\Views\board',array('board'=>$b,'project'=>$project,
            'collab_url'=>rtrim($this->store->setting('collab_url'),' /'),'token'=>$token,
            'user_name'=>$this->userName(),'user_id'=>(int)$this->login_user->id,
            'elements'=>$b->content?:'[]'));
    }
    // Autosave to RISE DB (debounced in the browser)
    public function save(){
        $b=$this->store->board((int)$this->request->getPost('id'));
        if(!$b||!$this->store->canAccessProject($b->project_id,$this->login_user))return $this->json(array('error'=>'No access'),403);
        $content=(string)$this->request->getPost('content');
        $decoded=json_decode($content,true);
        if(!is_array($decoded))return $this->json(array('error'=>'Invalid board data'),422);
        $this->store->saveContent($b->id,json_encode($decoded),(int)$this->login_user->id);
        return $this->json(array('ok'=>true,'saved_at'=>date('H:i:s')));
    }
    // Called by the collaboration server to verify a signed join token (no session).
    public function verify_token(){
        $token=(string)$this->request->getGet('token');
        $p=Store::verifyToken($token,$this->store->setting('token_secret'));
        if(!$p)return $this->json(array('ok'=>false),401);
        $b=$this->store->board((int)$p['board']);
        if(!$b)return $this->json(array('ok'=>false),404);
        return $this->json(array('ok'=>true,'board'=>(int)$p['board'],'user'=>(int)$p['user'],'name'=>$p['name']));
    }
}
