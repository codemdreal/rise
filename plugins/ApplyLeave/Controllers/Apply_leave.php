<?php
namespace ApplyLeave\Controllers;
use App\Controllers\Security_Controller;
use ApplyLeave\Libraries\Store;
class Apply_leave extends Security_Controller {
    private $store;
    public function __construct(){
        parent::__construct();
        $this->access_only_team_members();
        $this->init_permission_checker("leave");
        $this->store=new Store(); $this->store->ensureInstalled();
    }
    private function canApprove($applicantId){
        if($this->login_user->is_admin || $this->access_type==="all") return (int)$applicantId!==(int)$this->login_user->id || $this->login_user->is_admin;
        return in_array((int)$applicantId,array_map('intval',(array)$this->allowed_members),true) && (int)$applicantId!==(int)$this->login_user->id;
    }
    private function isApprover(){
        return $this->login_user->is_admin || $this->access_type==="all" || !empty($this->allowed_members);
    }
    public function index(){
        if(!$this->store->enabled() && !$this->login_user->is_admin) app_redirect("forbidden");
        $db=db_connect('default'); $p=$db->getPrefix();
        $types=$db->table($p.'leave_types')->where('status','active')->where('deleted',0)->orderBy('title')->get()->getResult();
        $base=function() use($db,$p){
            return $db->table($p.'leave_applications la')
                ->select('la.*, lt.title AS leave_type_title, lt.color AS leave_type_color, CONCAT(u.first_name," ",u.last_name) AS applicant_name, CONCAT(c.first_name," ",c.last_name) AS checked_by_name')
                ->join($p.'leave_types lt','lt.id=la.leave_type_id','left')
                ->join($p.'users u','u.id=la.applicant_id','left')
                ->join($p.'users c','c.id=la.checked_by','left')
                ->where('la.deleted',0);
        };
        $mine=$base()->where('la.applicant_id',$this->login_user->id)->orderBy('la.id','DESC')->limit(50)->get()->getResult();
        $pending=array();
        if($this->isApprover()){
            $q=$base()->where('la.status','pending');
            if(!($this->login_user->is_admin || $this->access_type==="all"))
                $q->whereIn('la.applicant_id',array_map('intval',(array)$this->allowed_members));
            $pending=$q->orderBy('la.id','ASC')->limit(100)->get()->getResult();
            // Approvers never decide their own application (admin excepted above in canApprove for sole-admin teams).
            if(!$this->login_user->is_admin)
                $pending=array_values(array_filter($pending,function($r){return (int)$r->applicant_id!==(int)$this->login_user->id;}));
        }
        foreach($pending as $r){
            $u=$db->table($p.'users')->select('role_id')->where('id',$r->applicant_id)->get()->getRow();
            $r->balance=$this->store->balance($r->applicant_id,$u?$u->role_id:null,$r->start_date);
            $r->allowance_warning=$this->store->checkAllowance($r->applicant_id,$u?$u->role_id:null,$r->leave_type_id,(float)$r->total_days,$r->start_date,$r->id);
        }
        return $this->template->rander('ApplyLeave\Views\index',array(
            'types'=>$types,'mine'=>$mine,'pending'=>$pending,'is_approver'=>$this->isApprover(),
            'require_reject'=>$this->store->requireRejectMessage(),
            'balance'=>$this->store->balance($this->login_user->id,$this->login_user->role_id??null),
            'type_allowance'=>$this->store->typeAllowance(),
            'message'=>session()->getFlashdata('apply_leave_message'),'login_user'=>$this->login_user));
    }
    public function apply(){
        $typeId=(int)$this->request->getPost('leave_type_id');
        $start=trim((string)$this->request->getPost('start_date'));
        $end=trim((string)$this->request->getPost('end_date'))?:$start;
        $reason=trim((string)$this->request->getPost('reason'));
        $days=Store::daysBetween($start,$end);
        if(!$typeId||!$days||$reason===''){
            session()->setFlashdata('apply_leave_message','Please choose a leave type, valid dates and a reason.');
            return redirect()->to(get_uri('leave_apply'));
        }
        $warn=$this->store->checkAllowance($this->login_user->id,$this->login_user->role_id??null,$typeId,$days,$start);
        if($warn&&$this->store->mode()==='block'){
            session()->setFlashdata('apply_leave_message',$warn);
            return redirect()->to(get_uri('leave_apply'));
        }
        $db=db_connect('default'); $p=$db->getPrefix();
        $db->table($p.'leave_applications')->insert(array(
            'leave_type_id'=>$typeId,'start_date'=>$start,'end_date'=>$end,
            'total_hours'=>$days*8,'total_days'=>$days,'applicant_id'=>$this->login_user->id,
            'reason'=>clean_data($reason),'status'=>'pending','created_at'=>get_current_utc_time(),
            'created_by'=>0,'checked_at'=>null,'checked_by'=>0,'files'=>serialize(array()),'deleted'=>0));
        $id=$db->insertID();
        if(function_exists('log_notification')) log_notification("leave_application_submitted",array("leave_id"=>$id));
        session()->setFlashdata('apply_leave_message','Leave application submitted. Your approver has been notified.'.($warn?' Warning: '.$warn:''));
        return redirect()->to(get_uri('leave_apply'));
    }
    public function decide(){
        $id=(int)$this->request->getPost('id');
        $status=trim((string)$this->request->getPost('status'));
        $message=trim((string)$this->request->getPost('message'));
        $err=Store::validateDecision($status,$message,$this->store->requireRejectMessage());
        $db=db_connect('default'); $p=$db->getPrefix();
        $app=$db->table($p.'leave_applications')->where('id',$id)->where('deleted',0)->get()->getRow();
        if($err||!$app||$app->status!=='pending'||!$this->canApprove($app->applicant_id)){
            session()->setFlashdata('apply_leave_message',$err?:'You cannot decide this application.');
            return redirect()->to(get_uri('leave_apply'));
        }
        $warn='';
        if($status==='approved'){
            $u=$db->table($p.'users')->select('role_id')->where('id',$app->applicant_id)->get()->getRow();
            $warn=$this->store->checkAllowance($app->applicant_id,$u?$u->role_id:null,$app->leave_type_id,(float)$app->total_days,$app->start_date,$app->id);
            if($warn&&$this->store->mode()==='block'){
                session()->setFlashdata('apply_leave_message',$warn.' Approval blocked by allowance settings.');
                return redirect()->to(get_uri('leave_apply'));
            }
        }
        $data=array('status'=>$status,'checked_by'=>$this->login_user->id,'checked_at'=>get_current_utc_time());
        if($status==='rejected')$data['rejection_reason']=clean_data($message);
        else $data['approval_message']=clean_data($message);
        $db->table($p.'leave_applications')->where('id',$id)->update($data);
        if(function_exists('log_notification'))
            log_notification($status==='approved'?"leave_approved":"leave_rejected",array("leave_id"=>$id,"to_user_id"=>$app->applicant_id));
        session()->setFlashdata('apply_leave_message','Application '.$status.'. The applicant has been notified.'.($warn?' Warning: '.$warn:''));
        return redirect()->to(get_uri('leave_apply'));
    }
    public function cancel(){
        $id=(int)$this->request->getPost('id');
        $db=db_connect('default'); $p=$db->getPrefix();
        $db->table($p.'leave_applications')->where('id',$id)->where('applicant_id',$this->login_user->id)
           ->where('status','pending')->update(array('status'=>'canceled','checked_by'=>$this->login_user->id,'checked_at'=>get_current_utc_time()));
        session()->setFlashdata('apply_leave_message','Application canceled.');
        return redirect()->to(get_uri('leave_apply'));
    }
}
