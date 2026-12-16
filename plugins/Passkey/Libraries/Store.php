<?php
namespace Passkey\Libraries;
class Store {
    private $db; private $prefix; private $ensured=false;
    public function __construct($db=null){$this->db=$db?:db_connect('default');$this->prefix=$this->db->getPrefix();}
    public function credTable(){return $this->prefix.'passkey_credentials';}
    public function settingsTable(){return $this->prefix.'passkey_settings';}
    public function ensureInstalled(){if($this->ensured)return;$this->ensured=true;if(!$this->db->tableExists($this->credTable()))$this->install();}
    public function install(){
        $c=$this->credTable();$s=$this->settingsTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$c` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`user_id` INT UNSIGNED NOT NULL,`credential_id` VARCHAR(512) NOT NULL,`public_key_pem` TEXT NOT NULL,`alg` INT NOT NULL DEFAULT -7,`sign_count` BIGINT NOT NULL DEFAULT 0,`name` VARCHAR(120) NOT NULL DEFAULT 'Passkey',`transports` VARCHAR(255) NOT NULL DEFAULT '',`created_at` DATETIME NOT NULL,`last_used_at` DATETIME NULL,PRIMARY KEY(`id`),UNIQUE KEY `credential_id`(`credential_id`(191)),KEY `user_id`(`user_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (`setting_key` VARCHAR(80) NOT NULL,`setting_value` TEXT NULL,PRIMARY KEY(`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function uninstall(){$this->db->query("DROP TABLE IF EXISTS `".$this->credTable()."`");$this->db->query("DROP TABLE IF EXISTS `".$this->settingsTable()."`");}
    public function get($k,$d=''){$this->ensureInstalled();$r=$this->db->table($this->settingsTable())->where('setting_key',$k)->get()->getRow();return $r?(string)$r->setting_value:$d;}
    public function set($k,$v){$this->ensureInstalled();$e=$this->db->table($this->settingsTable())->where('setting_key',$k)->countAllResults()>0;
        if($e)$this->db->table($this->settingsTable())->where('setting_key',$k)->update(array('setting_value'=>(string)$v));
        else $this->db->table($this->settingsTable())->insert(array('setting_key'=>$k,'setting_value'=>(string)$v));}
    public function enabled(){return $this->get('enabled','1')==='1';}
    public function requireUv(){return $this->get('require_uv','0')==='1';}
    public function forUser($uid){$this->ensureInstalled();return $this->db->table($this->credTable())->where('user_id',(int)$uid)->orderBy('id','DESC')->get()->getResult();}
    public function findByCredentialId($cid){$this->ensureInstalled();return $this->db->table($this->credTable())->where('credential_id',(string)$cid)->get()->getRow();}
    public function add($uid,$cred,$name,$transports){
        $this->ensureInstalled();
        if($this->findByCredentialId($cred['credential_id'])) throw new \Exception('This passkey is already registered.');
        $this->db->table($this->credTable())->insert(array('user_id'=>(int)$uid,'credential_id'=>$cred['credential_id'],'public_key_pem'=>$cred['public_key_pem'],'alg'=>(int)$cred['alg'],'sign_count'=>(int)$cred['sign_count'],'name'=>$name?:'Passkey','transports'=>$transports,'created_at'=>date('Y-m-d H:i:s')));
        return $this->db->insertID();
    }
    public function delete($uid,$id){$this->ensureInstalled();return $this->db->table($this->credTable())->where('user_id',(int)$uid)->where('id',(int)$id)->delete();}
    public function rename($uid,$id,$name){$this->ensureInstalled();return $this->db->table($this->credTable())->where('user_id',(int)$uid)->where('id',(int)$id)->update(array('name'=>substr($name,0,120)));}
    public function touch($id,$signCount){$this->ensureInstalled();$this->db->table($this->credTable())->where('id',(int)$id)->update(array('sign_count'=>(int)$signCount,'last_used_at'=>date('Y-m-d H:i:s')));}
    public function countAll(){$this->ensureInstalled();return $this->db->table($this->credTable())->countAllResults();}
}
