<?php
namespace ApplyLeave\Libraries;
class Store {
    private $db; private $prefix; private $ensured=false;
    public function __construct($db=null){$this->db=$db?:db_connect('default');$this->prefix=$this->db->getPrefix();}
    public function settingsTable(){return $this->prefix.'apply_leave_settings';}
    public function leaveTable(){return $this->prefix.'leave_applications';}
    public function typesTable(){return $this->prefix.'leave_types';}
    public function ensureInstalled(){if($this->ensured)return;$this->ensured=true;if(!$this->db->tableExists($this->settingsTable()))$this->install();else $this->ensureColumn();}
    public function install(){
        $s=$this->settingsTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (`setting_key` VARCHAR(80) NOT NULL,`setting_value` TEXT NULL,PRIMARY KEY(`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumn(); $this->seedTypes();
    }
    public function ensureColumn(){
        // Approval message (built-in only stores rejection_reason).
        try{
            if($this->db->tableExists($this->leaveTable())){
                $cols=array_map(function($c){return $c->name;},$this->db->getFieldData($this->leaveTable()));
                if(!in_array('approval_message',$cols,true))
                    $this->db->query("ALTER TABLE `".$this->leaveTable()."` ADD `approval_message` MEDIUMTEXT NULL");
            }
        }catch(\Throwable $e){}
    }
    public function seedTypes(){
        try{
            if(!$this->db->tableExists($this->typesTable()))return;
            $defaults=array(array('Casual Leave','#83c340'),array('Sick Leave','#e74c3c'),array('Earned Leave','#2d9cdb'));
            foreach($defaults as $d){
                $exists=$this->db->table($this->typesTable())->where('title',$d[0])->where('deleted',0)->countAllResults()>0;
                if(!$exists)$this->db->table($this->typesTable())->insert(array('title'=>$d[0],'status'=>'active','color'=>$d[1],'description'=>'','deleted'=>0));
            }
        }catch(\Throwable $e){}
    }
    public function uninstall(){$this->db->query("DROP TABLE IF EXISTS `".$this->settingsTable()."`");}
    public function get($k,$d=''){$this->ensureInstalled();$r=$this->db->table($this->settingsTable())->where('setting_key',$k)->get()->getRow();return $r?(string)$r->setting_value:$d;}
    public function set($k,$v){$this->ensureInstalled();$e=$this->db->table($this->settingsTable())->where('setting_key',$k)->countAllResults()>0;
        if($e)$this->db->table($this->settingsTable())->where('setting_key',$k)->update(array('setting_value'=>(string)$v));
        else $this->db->table($this->settingsTable())->insert(array('setting_key'=>$k,'setting_value'=>(string)$v));}
    public function enabled(){return $this->get('enabled','1')==='1';}
    public function requireRejectMessage(){return $this->get('require_reject_message','1')==='1';}
    public static function validateDecision($status,$message,$requireReject){
        if(!in_array($status,array('approved','rejected'),true))return 'Invalid decision.';
        if($status==='rejected'&&$requireReject&&trim((string)$message)==='')return 'A message is required when rejecting.';
        return '';
    }
    public static function daysBetween($start,$end){
        $s=strtotime($start);$e=strtotime($end);if(!$s||!$e||$e<$s)return 0;
        return (int)floor(($e-$s)/86400)+1;
    }
}
