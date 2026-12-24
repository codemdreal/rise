<?php
namespace Brainstorming\Libraries;
class Store {
    private $db; private $prefix; private $ensured=false;
    public function __construct($db=null){$this->db=$db?:db_connect('default');$this->prefix=$this->db->getPrefix();}
    public function bTable(){return $this->prefix.'brainstorming_boards';}
    public function sTable(){return $this->prefix.'brainstorming_settings';}
    public function ensureInstalled(){if($this->ensured)return;$this->ensured=true;
        if(!$this->db->tableExists($this->bTable()))$this->install();}
    public function install(){
        $b=$this->bTable();$s=$this->sTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$b` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`project_id` INT UNSIGNED NOT NULL,`title` VARCHAR(255) NOT NULL,`content` LONGTEXT NULL,`created_by` INT UNSIGNED NOT NULL DEFAULT 0,`updated_by` INT UNSIGNED NOT NULL DEFAULT 0,`deleted` TINYINT NOT NULL DEFAULT 0,`created_at` DATETIME NULL,`updated_at` DATETIME NULL,PRIMARY KEY(`id`),KEY `proj`(`project_id`,`deleted`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (`setting_key` VARCHAR(60) NOT NULL,`setting_value` TEXT NULL,PRIMARY KEY(`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if(!$this->setting('token_secret'))$this->setSetting('token_secret',bin2hex(random_bytes(32)));
        if(!$this->setting('collab_url'))$this->setSetting('collab_url','https://brainstorm.189-31-43-169.sslip.io');
    }
    public function uninstall(){foreach(array($this->bTable(),$this->sTable()) as $t)$this->db->query("DROP TABLE IF EXISTS `$t`");}
    public function setting($k,$d=''){try{$r=$this->db->table($this->sTable())->where('setting_key',$k)->get()->getRow();return $r?$r->setting_value:$d;}catch(\Throwable $e){return $d;}}
    public function setSetting($k,$v){if($this->db->table($this->sTable())->where('setting_key',$k)->countAllResults())
        $this->db->table($this->sTable())->where('setting_key',$k)->update(array('setting_value'=>$v));
        else $this->db->table($this->sTable())->insert(array('setting_key'=>$k,'setting_value'=>$v));}
    public function project($id){try{return $this->db->table($this->prefix.'projects')->select('id,title,created_by')
        ->where('id',(int)$id)->where('deleted',0)->get()->getRow();}catch(\Throwable $e){return null;}}
    // Admin, project creator, or project member can access. Staff only (controller enforces).
    public function canAccessProject($projectId,$user){
        if(!empty($user->is_admin))return true;
        $p=$this->project($projectId);if(!$p)return false;
        if((int)$p->created_by===(int)$user->id)return true;
        try{return $this->db->table($this->prefix.'project_members')
            ->where('project_id',(int)$projectId)->where('user_id',(int)$user->id)->where('deleted',0)
            ->countAllResults()>0;}catch(\Throwable $e){return false;}
    }
    public function boards($projectId){$this->ensureInstalled();
        return $this->db->table($this->bTable())->select('id,project_id,title,created_by,updated_by,created_at,updated_at')
            ->where('project_id',(int)$projectId)->where('deleted',0)->orderBy('updated_at','DESC')->get()->getResult();}
    public function board($id){$this->ensureInstalled();
        return $this->db->table($this->bTable())->where('id',(int)$id)->where('deleted',0)->get()->getRow();}
    public function createBoard($projectId,$title,$userId){$this->ensureInstalled();
        $this->db->table($this->bTable())->insert(array('project_id'=>(int)$projectId,'title'=>$title,
            'content'=>'[]','created_by'=>(int)$userId,'updated_by'=>(int)$userId,'deleted'=>0,
            'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));
        return (int)$this->db->insertID();}
    // Autosave: board elements JSON stored in RISE DB, restored exactly on reload.
    public function saveContent($id,$contentJson,$userId){$this->ensureInstalled();
        $this->db->table($this->bTable())->where('id',(int)$id)->where('deleted',0)
            ->update(array('content'=>$contentJson,'updated_by'=>(int)$userId,'updated_at'=>date('Y-m-d H:i:s')));
        return $this->db->affectedRows()>=0;}
    public function renameBoard($id,$title){$this->db->table($this->bTable())->where('id',(int)$id)
        ->update(array('title'=>$title,'updated_at'=>date('Y-m-d H:i:s')));}
    public function deleteBoard($id){$this->db->table($this->bTable())->where('id',(int)$id)->update(array('deleted'=>1));}
    public static function signToken($payload,$secret){
        $body=rtrim(strtr(base64_encode(json_encode($payload)),'+/','-_'),'=');
        return $body.'.'.hash_hmac('sha256',$body,$secret);}
    public static function verifyToken($token,$secret){
        $parts=explode('.',$token);if(count($parts)!==2)return null;
        if(!hash_equals(hash_hmac('sha256',$parts[0],$secret),$parts[1]))return null;
        $json=base64_decode(strtr($parts[0],'-_','+/'));$p=json_decode($json,true);
        if(!$p||empty($p['exp'])||$p['exp']<time())return null;return $p;}
}
