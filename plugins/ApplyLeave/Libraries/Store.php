<?php
namespace ApplyLeave\Libraries;
class Store {
    private $db; private $prefix; private $ensured=false;
    public function __construct($db=null){$this->db=$db?:db_connect('default');$this->prefix=$this->db->getPrefix();}
    public function settingsTable(){return $this->prefix.'apply_leave_settings';}
    public function leaveTable(){return $this->prefix.'leave_applications';}
    public function typesTable(){return $this->prefix.'leave_types';}
    public function ensureInstalled(){
        if($this->ensured)return;$this->ensured=true;
        if(!$this->db->tableExists($this->settingsTable()))$this->install();
        else{$this->ensureColumn();if($this->getRaw('types_seeded_v2')!=='1'){$this->seedTypes();$this->setRaw('types_seeded_v2','1');}}
    }
    public function install(){
        $s=$this->settingsTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (`setting_key` VARCHAR(80) NOT NULL,`setting_value` TEXT NULL,PRIMARY KEY(`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumn(); $this->seedTypes(); $this->setRaw('types_seeded_v2','1');
    }
    public function ensureColumn(){
        try{
            if($this->db->tableExists($this->leaveTable())){
                $cols=array_map(function($c){return $c->name;},$this->db->getFieldData($this->leaveTable()));
                if(!in_array('approval_message',$cols,true))
                    $this->db->query("ALTER TABLE `".$this->leaveTable()."` ADD `approval_message` MEDIUMTEXT NULL");
            }
        }catch(\Throwable $e){}
    }
    public static function defaultTypes(){
        return array(
            array('Casual Leave','#83c340'),array('Sick Leave','#e74c3c'),array('Earned Leave','#2d9cdb'),
            array('Personal Leave','#9b59b6'),array('Family Leave','#e67e22'),array('Emergency Leave','#c0392b'),
            array('Maternity Leave','#fd79a8'),array('Paternity Leave','#0984e3'),array('Bereavement Leave','#636e72'),
            array('Unpaid Leave','#b2bec3'),array('Study/Exam Leave','#00b894'),array('Other Leave','#fdcb6e'));
    }
    public function seedTypes(){
        try{
            if(!$this->db->tableExists($this->typesTable()))return;
            foreach(self::defaultTypes() as $d){
                $exists=$this->db->table($this->typesTable())->where('title',$d[0])->where('deleted',0)->countAllResults()>0;
                if(!$exists)$this->db->table($this->typesTable())->insert(array('title'=>$d[0],'status'=>'active','color'=>$d[1],'description'=>'','deleted'=>0));
            }
        }catch(\Throwable $e){}
    }
    public function uninstall(){$this->db->query("DROP TABLE IF EXISTS `".$this->settingsTable()."`");}
    private function getRaw($k,$d=''){$r=$this->db->table($this->settingsTable())->where('setting_key',$k)->get()->getRow();return $r?(string)$r->setting_value:$d;}
    private function setRaw($k,$v){$e=$this->db->table($this->settingsTable())->where('setting_key',$k)->countAllResults()>0;
        if($e)$this->db->table($this->settingsTable())->where('setting_key',$k)->update(array('setting_value'=>(string)$v));
        else $this->db->table($this->settingsTable())->insert(array('setting_key'=>$k,'setting_value'=>(string)$v));}
    public function get($k,$d=''){$this->ensureInstalled();return $this->getRaw($k,$d);}
    public function set($k,$v){$this->ensureInstalled();$this->setRaw($k,$v);}
    public function enabled(){return $this->get('enabled','1')==='1';}
    public function requireRejectMessage(){return $this->get('require_reject_message','1')==='1';}
    public function period(){return $this->get('allowance_period','year')==='month'?'month':'year';}
    public function mode(){return $this->get('allowance_mode','block')==='warn'?'warn':'block';}
    private function jsonMap($k){$v=json_decode($this->get($k,'{}'),true);return is_array($v)?$v:array();}
    public function roleAllowance(){return $this->jsonMap('role_allowance');}
    public function typeAllowance(){return $this->jsonMap('type_allowance');}
    public function userAllowance(){return $this->jsonMap('user_allowance');}
    public function saveAllowance($period,$mode,$role,$type,$user){
        $clean=function($m){$o=array();foreach((array)$m as $k=>$v){if($v===''||$v===null)continue;$o[(string)(int)$k]=max(0,(float)$v);}return $o;};
        $this->set('allowance_period',$period==='month'?'month':'year');
        $this->set('allowance_mode',$mode==='warn'?'warn':'block');
        $this->set('role_allowance',json_encode($clean($role)));
        $this->set('type_allowance',json_encode($clean($type)));
        $this->set('user_allowance',json_encode($clean($user)));
    }
    public function allowanceFor($userId,$roleId){
        $u=$this->userAllowance(); if(isset($u[(string)(int)$userId]))return (float)$u[(string)(int)$userId];
        $r=$this->roleAllowance(); if($roleId&&isset($r[(string)(int)$roleId]))return (float)$r[(string)(int)$roleId];
        return null;
    }
    public function typeAllowanceFor($typeId){$t=$this->typeAllowance();return isset($t[(string)(int)$typeId])?(float)$t[(string)(int)$typeId]:null;}
    public static function periodRange($period,$date){
        $ts=strtotime($date)?:time();
        if($period==='month')return array(date('Y-m-01',$ts),date('Y-m-t',$ts));
        return array(date('Y-01-01',$ts),date('Y-12-31',$ts));
    }
    public function usedDays($userId,$date,$typeId=null,$status='approved',$excludeId=0){
        list($from,$to)=self::periodRange($this->period(),$date);
        $q=$this->db->table($this->leaveTable())->selectSum('total_days','d')
            ->where('applicant_id',(int)$userId)->where('status',$status)->where('deleted',0)
            ->where('start_date >=',$from)->where('start_date <=',$to);
        if($typeId)$q->where('leave_type_id',(int)$typeId);
        if($excludeId)$q->where('id !=',(int)$excludeId);
        $r=$q->get()->getRow(); return $r?(float)$r->d:0.0;
    }
    public function balance($userId,$roleId,$date=null){
        $date=$date?:date('Y-m-d');
        $allow=$this->allowanceFor($userId,$roleId);
        $used=$this->usedDays($userId,$date);
        $pending=$this->usedDays($userId,$date,null,'pending');
        return array('allowance'=>$allow,'used'=>$used,'pending'=>$pending,
            'remaining'=>$allow===null?null:max(0,$allow-$used),'period'=>$this->period());
    }
    public function checkAllowance($userId,$roleId,$typeId,$days,$startDate,$excludeId=0){
        $msgs=array();
        $allow=$this->allowanceFor($userId,$roleId);
        if($allow!==null){
            $used=$this->usedDays($userId,$startDate,null,'approved',$excludeId);
            if($used+$days>$allow)
                $msgs[]=sprintf('Leave allowance exceeded: %s of %s day(s) already used this %s, this request is %s day(s).',
                    self::num($used),self::num($allow),$this->period(),self::num($days));
        }
        $tAllow=$this->typeAllowanceFor($typeId);
        if($tAllow!==null){
            $tUsed=$this->usedDays($userId,$startDate,$typeId,'approved',$excludeId);
            if($tUsed+$days>$tAllow)
                $msgs[]=sprintf('Allowance for this leave type exceeded: %s of %s day(s) already used this %s.',
                    self::num($tUsed),self::num($tAllow),$this->period());
        }
        return implode(' ',$msgs);
    }
    public static function num($v){return rtrim(rtrim(number_format((float)$v,1,'.',''),'0'),'.');}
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
