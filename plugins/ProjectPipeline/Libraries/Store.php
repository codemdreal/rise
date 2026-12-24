<?php
namespace ProjectPipeline\Libraries;
class Store {
    private $db; private $prefix; private $ensured=false;
    public static $stages=array('idea'=>'Idea','feature'=>'Features','ui'=>'UI Mockup','database'=>'Database Design','frontend'=>'Frontend','backend'=>'Backend');
    public static $statuses=array('todo'=>'To Do','in_progress'=>'In Progress','review'=>'In Review','done'=>'Complete');
    // Permission levels, lowest to highest. Admin is always supervise.
    public static $levels=array('none'=>'No access','view'=>'View only','edit'=>'Edit','supervise'=>'Supervise');
    public static function levelRank($level){$r=array('none'=>0,'view'=>1,'edit'=>2,'supervise'=>3);return $r[$level]??0;}
    public static function validLevel($level,$default='none'){return isset(self::$levels[$level])?$level:$default;}
    // Pure permission decision, unit-tested: what may a level do?
    public static function canDo($level,$action){
        $need=array('view'=>'view','add'=>'edit','edit_item'=>'edit','convert'=>'edit',
            'create_pipeline'=>'edit','manage_permissions'=>'supervise',
            'status'=>'supervise','assign'=>'supervise','select'=>'supervise','delete_item'=>'supervise');
        if(!isset($need[$action]))return false;
        return self::levelRank($level)>=self::levelRank($need[$action]);
    }
    // Pure level resolution, unit-tested. $projectGrantLevel null = no explicit grant.
    public static function resolveLevel($isAdmin,$pluginLevel,$visibility,$projectGrantLevel){
        if($isAdmin)return 'supervise';
        if($visibility==='restricted')return self::validLevel($projectGrantLevel?:'none');
        return self::validLevel($pluginLevel?:'none');
    }
    // Pure pipeline-creation decision, unit-tested. A pipeline only exists
    // inside a RISE project: no project id = no creation, ever.
    public static function creationPlan($riseProjectId,$level){
        if((int)$riseProjectId<=0)return 'no_project';
        if(!self::canDo($level,'create_pipeline'))return 'forbidden';
        return 'create';
    }
    // Pure assignee rule, unit-tested: only RISE project members (or nobody)
    // may be assigned in a pipeline. 0 = Unassigned, always allowed.
    public static function assigneeAllowed($assigneeId,$memberIds){
        $assigneeId=(int)$assigneeId;
        if($assigneeId===0)return true;
        return in_array($assigneeId,array_map('intval',(array)$memberIds),true);
    }
    // Pure conversion decision, unit-tested.
    // Pure delete-confirmation decision, unit-tested: deleting a pipeline
    // requires typing its exact name (accidental-delete protection).
    public static function deleteConfirmMatches($typed,$name){
        return trim((string)$typed)!==''&&trim((string)$typed)===trim((string)$name);
    }
    public static function conversionPlan($stage,$alreadyConvertedId,$target){
        if($target==='feature'&&$stage!=='idea')return 'wrong_stage';
        if($target==='task'&&$stage!=='feature')return 'wrong_stage';
        if((int)$alreadyConvertedId>0)return 'already';
        return 'create';
    }
    public function __construct($db=null){$this->db=$db?:db_connect('default');$this->prefix=$this->db->getPrefix();}
    public function pTable(){return $this->prefix.'project_pipeline_projects';}
    public function iTable(){return $this->prefix.'project_pipeline_items';}
    public function aTable(){return $this->prefix.'project_pipeline_access';}
    public function sTable(){return $this->prefix.'project_pipeline_settings';}
    public function ensureInstalled(){if($this->ensured)return;$this->ensured=true;
        if(!$this->db->tableExists($this->pTable())){$this->install();return;}
        $this->migrate();}
    // v1.1: link pipeline projects to RISE Projects (linked_project_id)
    public function migrate(){
        try{
            if(!$this->db->query("SHOW COLUMNS FROM `".$this->pTable()."` LIKE 'linked_project_id'")->getRow())
                $this->db->query("ALTER TABLE `".$this->pTable()."` ADD `linked_project_id` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `visibility`");
            if(!$this->db->query("SHOW COLUMNS FROM `".$this->aTable()."` LIKE 'level'")->getRow())
                $this->db->query("ALTER TABLE `".$this->aTable()."` ADD `level` VARCHAR(20) NOT NULL DEFAULT 'edit'");
            foreach(array('converted_from_id','converted_task_id','created_by') as $col)
                if(!$this->db->query("SHOW COLUMNS FROM `".$this->iTable()."` LIKE '$col'")->getRow())
                    $this->db->query("ALTER TABLE `".$this->iTable()."` ADD `$col` INT UNSIGNED NOT NULL DEFAULT 0");
            $this->autoLink();
            $this->recoverAiTutorOnce();
        }catch(\Throwable $e){}
    }
    // One-time recovery (2026-12-24): the AI Tutor pipeline was deleted by
    // accident. Delete is soft (deleted=1), so restore the pipeline and its
    // items exactly as they were, once. The flag means a later deliberate
    // delete is never resurrected; admins can still restore manually.
    public function recoverAiTutorOnce(){
        if($this->setting('ai_tutor_recovery_v131','')==='done')return;
        $row=$this->db->table($this->pTable())->where('slug','ai-tutor')->get()->getRow();
        if($row&&(int)$row->deleted===1)$this->restoreProject((int)$row->id);
        elseif(!$row){$this->seed();$this->autoLink();}
        $this->setSetting('ai_tutor_recovery_v131','done');
    }
    // Soft-deleted pipelines (admin restore list), with deleted item counts.
    public function deletedPipelines(){$this->ensureInstalled();
        $rows=$this->db->table($this->pTable())->where('deleted',1)->orderBy('id')->get()->getResult();
        foreach($rows as $p){
            $p->item_count=$this->db->table($this->iTable())->where('project_id',(int)$p->id)
                ->where('deleted',1)->countAllResults();
            $rp=!empty($p->linked_project_id)?$this->riseProject($p->linked_project_id):null;
            $p->linked_title=$rp?$rp->title:'';
        }
        return $rows;}
    // Undo a soft delete: pipeline + all its items back, exactly as before.
    // Permission grants are kept on delete, so they come back too.
    public function restoreProject($id){$this->ensureInstalled();
        $row=$this->db->table($this->pTable())->where('id',(int)$id)->where('deleted',1)->get()->getRow();
        if(!$row)return false;
        $this->db->table($this->iTable())->where('project_id',(int)$id)->update(array('deleted'=>0));
        $this->db->table($this->pTable())->where('id',(int)$id)
            ->update(array('deleted'=>0,'updated_at'=>date('Y-m-d H:i:s')));
        if(empty($row->linked_project_id))$this->autoLink();
        return true;}
    public function autoLink(){
        // AI Tutor pipeline -> RISE project 4 (created for it); generic title match for others
        $rise=$this->prefix.'projects';
        if(!$this->db->tableExists($rise))return;
        $ai=$this->db->table($this->pTable())->where('slug','ai-tutor')->where('deleted',0)->get()->getRow();
        if($ai&&empty($ai->linked_project_id)&&$this->db->table($rise)->where('id',4)->where('deleted',0)->countAllResults())
            $this->db->table($this->pTable())->where('id',$ai->id)->update(array('linked_project_id'=>4));
        foreach($this->db->table($this->pTable())->where('deleted',0)->where('linked_project_id',0)->get()->getResult() as $pp){
            $match=$this->db->table($rise)->where('title',$pp->name)->where('deleted',0)->get()->getRow();
            if($match)$this->db->table($this->pTable())->where('id',$pp->id)->update(array('linked_project_id'=>(int)$match->id));
        }
    }
    // Members of a RISE project: project_members rows + the project creator.
    public function projectMemberIds($riseProjectId){
        $ids=array();
        try{
            foreach($this->db->table($this->prefix.'project_members')
                ->where('project_id',(int)$riseProjectId)->where('deleted',0)->get()->getResult() as $r)
                $ids[]=(int)$r->user_id;
            $proj=$this->db->table($this->prefix.'projects')->select('created_by')
                ->where('id',(int)$riseProjectId)->where('deleted',0)->get()->getRow();
            if($proj&&!empty($proj->created_by))$ids[]=(int)$proj->created_by;
        }catch(\Throwable $e){}
        return array_values(array_unique(array_filter($ids)));
    }
    public function projectMembers($riseProjectId){
        $ids=$this->projectMemberIds($riseProjectId);
        if(!$ids)return array();
        try{return $this->db->table($this->prefix.'users')
            ->select('id,first_name,last_name,role_id,is_admin')
            ->whereIn('id',$ids)->where('deleted',0)->where('status','active')
            ->orderBy('first_name')->get()->getResult();}catch(\Throwable $e){return array();}
    }
    public function riseProjects(){try{return $this->db->table($this->prefix.'projects')->select('id,title')
        ->where('deleted',0)->orderBy('title')->get()->getResult();}catch(\Throwable $e){return array();}}
    public function riseProject($id){try{return $this->db->table($this->prefix.'projects')->select('id,title')
        ->where('id',(int)$id)->where('deleted',0)->get()->getRow();}catch(\Throwable $e){return null;}}
    public function projectByLinked($riseProjectId){$this->ensureInstalled();
        return $this->db->table($this->pTable())->where('linked_project_id',(int)$riseProjectId)
            ->where('deleted',0)->get()->getRow();}
    // All pipelines belonging to one RISE project (one project, many pipelines),
    // filtered to what this user may see, each with items + my_level.
    public function pipelinesForProject($riseProjectId,$user){$this->ensureInstalled();
        $rows=$this->db->table($this->pTable())->where('linked_project_id',(int)$riseProjectId)
            ->where('deleted',0)->orderBy('id')->get()->getResult();
        $rows=array_values(array_filter($rows,function($p)use($user){return $this->canAccessProject($p,$user);}));
        foreach($rows as $p){$p->my_level=$this->levelFor($p,$user);$this->withItems($p);}
        return $rows;}
    // Legacy pipelines with no RISE project (pre-v1.3). Never deleted; an admin
    // attaches each to a project from the notice page. Auto-link runs first.
    public function unlinkedPipelines(){$this->ensureInstalled();
        return $this->db->table($this->pTable())->where('linked_project_id',0)
            ->where('deleted',0)->orderBy('id')->get()->getResult();}
    // Create a pipeline inside a RISE project. Returns new id, or 0 when the
    // RISE project does not exist (creation without a project is impossible).
    public function createPipeline($riseProjectId,$name,$description,$color){
        if(!$this->riseProject($riseProjectId))return 0;
        return $this->saveProject(0,$name,$description,$color,'inherit',(int)$riseProjectId);}
    public function attachPipeline($pipelineId,$riseProjectId){
        if(!$this->riseProject($riseProjectId))return false;
        $this->ensureInstalled();
        $this->db->table($this->pTable())->where('id',(int)$pipelineId)->where('deleted',0)
            ->update(array('linked_project_id'=>(int)$riseProjectId,'updated_at'=>date('Y-m-d H:i:s')));
        return true;}
    public function withItems($p){if(!$p)return null;
        $items=$this->items($p->id);$p->items=$items;$p->total=count($items);
        $p->done=count(array_filter($items,function($x){return $x->status==='done';}));
        $p->progress=$p->total?round($p->done*100/$p->total):0;
        $p->by_stage=array();foreach(self::$stages as $k=>$label)$p->by_stage[$k]=array_values(array_filter($items,function($x)use($k){return $x->stage===$k;}));
        $byId=array();foreach($items as $x)$byId[(int)$x->id]=$x;
        foreach($items as $x){
            $x->origin_title=!empty($x->converted_from_id)&&isset($byId[(int)$x->converted_from_id])?$byId[(int)$x->converted_from_id]->title:'';
            $x->converted_feature_id=0;$x->converted_feature_title='';
        }
        foreach($items as $x)if(!empty($x->converted_from_id)&&isset($byId[(int)$x->converted_from_id])){
            $byId[(int)$x->converted_from_id]->converted_feature_id=(int)$x->id;
            $byId[(int)$x->converted_from_id]->converted_feature_title=$x->title;
        }
        $rp=!empty($p->linked_project_id)?$this->riseProject($p->linked_project_id):null;
        $p->linked_title=$rp?$rp->title:'';
        return $p;}
    public function install(){
        $p=$this->pTable();$i=$this->iTable();$a=$this->aTable();$s=$this->sTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$p` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`name` VARCHAR(190) NOT NULL,`slug` VARCHAR(190) NOT NULL,`description` TEXT NULL,`color` VARCHAR(20) NOT NULL DEFAULT '#0000FE',`visibility` VARCHAR(20) NOT NULL DEFAULT 'inherit',`linked_project_id` INT UNSIGNED NOT NULL DEFAULT 0,`deleted` TINYINT NOT NULL DEFAULT 0,`created_at` DATETIME NULL,`updated_at` DATETIME NULL,PRIMARY KEY(`id`),UNIQUE KEY `slug`(`slug`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$i` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`project_id` INT UNSIGNED NOT NULL,`stage` VARCHAR(20) NOT NULL DEFAULT 'idea',`title` VARCHAR(255) NOT NULL,`description` TEXT NULL,`version` VARCHAR(20) NOT NULL DEFAULT '',`selected` TINYINT NOT NULL DEFAULT 1,`assignee_id` INT UNSIGNED NOT NULL DEFAULT 0,`status` VARCHAR(20) NOT NULL DEFAULT 'todo',`sort_order` INT NOT NULL DEFAULT 0,`converted_from_id` INT UNSIGNED NOT NULL DEFAULT 0,`converted_task_id` INT UNSIGNED NOT NULL DEFAULT 0,`created_by` INT UNSIGNED NOT NULL DEFAULT 0,`deleted` TINYINT NOT NULL DEFAULT 0,`created_at` DATETIME NULL,`updated_at` DATETIME NULL,PRIMARY KEY(`id`),KEY `proj`(`project_id`,`stage`,`sort_order`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // project_id=0 means plugin-level access; subject_type role|user
        $this->db->query("CREATE TABLE IF NOT EXISTS `$a` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`project_id` INT UNSIGNED NOT NULL DEFAULT 0,`subject_type` VARCHAR(10) NOT NULL,`subject_id` INT UNSIGNED NOT NULL,`level` VARCHAR(20) NOT NULL DEFAULT 'edit',PRIMARY KEY(`id`),UNIQUE KEY `uniq`(`project_id`,`subject_type`,`subject_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (`setting_key` VARCHAR(60) NOT NULL,`setting_value` VARCHAR(255) NULL,PRIMARY KEY(`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->seed();
        try{$this->autoLink();}catch(\Throwable $e){}
    }
    public function uninstall(){foreach(array($this->iTable(),$this->aTable(),$this->sTable(),$this->pTable()) as $t)$this->db->query("DROP TABLE IF EXISTS `$t`");}
    public function setting($key,$default=''){try{$r=$this->db->table($this->sTable())->where('setting_key',$key)->get()->getRow();return $r?$r->setting_value:$default;}catch(\Throwable $e){return $default;}}
    public function setSetting($key,$value){$this->ensureInstalled();
        if($this->db->table($this->sTable())->where('setting_key',$key)->countAllResults())
            $this->db->table($this->sTable())->where('setting_key',$key)->update(array('setting_value'=>$value));
        else $this->db->table($this->sTable())->insert(array('setting_key'=>$key,'setting_value'=>$value));}
    // ---- permissions ----
    // Levels: none < view < edit < supervise. Admin is always supervise.
    // Plugin level: all_staff mode gives everyone the default level (admin-set, default edit);
    // restricted mode gives only listed roles/people their granted level.
    // Project visibility: inherit = plugin level; restricted = only listed roles/people,
    // at their granted level (an explicit project grant is honoured even in restricted plugin mode).
    public function pluginLevel($user){
        if(!empty($user->is_admin))return 'supervise';
        if($this->setting('access_mode','all_staff')!=='restricted')
            return self::validLevel($this->setting('default_level','edit'),'edit');
        return $this->grantLevel(0,$user)?:'none';
    }
    public function levelFor($project,$user){
        $grant=($project->visibility??'inherit')==='restricted'?$this->grantLevel((int)$project->id,$user):null;
        return self::resolveLevel(!empty($user->is_admin),$this->pluginLevel($user),$project->visibility??'inherit',$grant);
    }
    public function canAccessPlugin($user){
        if(!empty($user->is_admin))return true;
        if($this->pluginLevel($user)!=='none')return true;
        // an explicit grant on some project also lets them in
        try{return $this->db->table($this->aTable())->where('project_id >',0)
            ->groupStart()->where('subject_type','user')->where('subject_id',(int)$user->id)
            ->orGroupStart()->where('subject_type','role')->where('subject_id',(int)($user->role_id??0))->groupEnd()
            ->groupEnd()->countAllResults()>0;}catch(\Throwable $e){return false;}
    }
    private function grantLevel($projectId,$user){
        $roleLevel=null;
        foreach($this->db->table($this->aTable())->where('project_id',(int)$projectId)->get()->getResult() as $r){
            $level=self::validLevel($r->level??'edit','edit');
            if($r->subject_type==='user'&&(int)$r->subject_id===(int)$user->id)return $level; // person beats role
            if($r->subject_type==='role'&&isset($user->role_id)&&(int)$r->subject_id===(int)$user->role_id)$roleLevel=$level;
        }
        return $roleLevel;
    }
    public function canAccessProject($project,$user){return $this->levelFor($project,$user)!=='none';}
    // returns array('role'=>array(id=>level),'user'=>array(id=>level))
    public function grants($projectId){
        $out=array('role'=>array(),'user'=>array());
        foreach($this->db->table($this->aTable())->where('project_id',(int)$projectId)->get()->getResult() as $r)
            $out[$r->subject_type][(int)$r->subject_id]=self::validLevel($r->level??'edit','edit');
        return $out;
    }
    public function setGrantLevels($projectId,$roleLevels,$userLevels){
        $this->ensureInstalled();
        $this->db->table($this->aTable())->where('project_id',(int)$projectId)->delete();
        foreach(array('role'=>$roleLevels,'user'=>$userLevels) as $type=>$map)
            foreach((array)$map as $id=>$level){$id=(int)$id;$level=self::validLevel($level);
                if($id&&$level!=='none')
                    $this->db->table($this->aTable())->insert(array('project_id'=>(int)$projectId,
                        'subject_type'=>$type,'subject_id'=>$id,'level'=>$level));}
    }
    public function setGrants($projectId,$roleIds,$userIds){ // legacy: plain grant = edit
        $r=array();foreach((array)$roleIds as $id)$r[(int)$id]='edit';
        $u=array();foreach((array)$userIds as $id)$u[(int)$id]='edit';
        $this->setGrantLevels($projectId,$r,$u);
    }
    public function roles(){try{return $this->db->table($this->prefix.'roles')->where('deleted',0)->orderBy('title')->get()->getResult();}catch(\Throwable $e){return array();}}
    public function staff(){try{return $this->db->table($this->prefix.'users')->select('id,first_name,last_name,role_id,is_admin')
        ->where('user_type','staff')->where('deleted',0)->where('status','active')->orderBy('first_name')->get()->getResult();}catch(\Throwable $e){return array();}}
    // ---- projects & items ----
    public function projects($user=null){
        $this->ensureInstalled();
        $rows=$this->db->table($this->pTable())->where('deleted',0)->orderBy('id')->get()->getResult();
        if($user){$rows=array_values(array_filter($rows,function($p)use($user){return $this->canAccessProject($p,$user);}));
            foreach($rows as $p)$p->my_level=$this->levelFor($p,$user);}
        foreach($rows as $p)$this->withItems($p);
        return $rows;
    }
    public function project($id){$this->ensureInstalled();
        return $this->db->table($this->pTable())->where('id',(int)$id)->where('deleted',0)->get()->getRow();}
    public function items($projectId){$this->ensureInstalled();
        return $this->db->table($this->iTable())->where('project_id',(int)$projectId)->where('deleted',0)
            ->orderBy('sort_order')->orderBy('id')->get()->getResult();}
    public function saveProject($id,$name,$description,$color,$visibility,$linkedProjectId=0){
        $this->ensureInstalled();
        if(!in_array($visibility,array('inherit','restricted'),true))$visibility='inherit';
        $linkedProjectId=(int)$linkedProjectId;if($linkedProjectId&&!$this->riseProject($linkedProjectId))$linkedProjectId=0;
        if(!$id&&!$linkedProjectId)return 0; // v1.3: no pipeline without a RISE project
        if($id&&!$linkedProjectId){ // editing never orphans a pipeline
            $existing=$this->project($id);$linkedProjectId=$existing?(int)$existing->linked_project_id:0;}
        $data=array('name'=>$name,'description'=>$description,'color'=>$color?:'#0000FE','visibility'=>$visibility,'linked_project_id'=>$linkedProjectId,'updated_at'=>date('Y-m-d H:i:s'));
        if($id){$this->db->table($this->pTable())->where('id',(int)$id)->update($data);return (int)$id;}
        $slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($name)),'-')?:'project';$base=$slug;$n=2;
        while($this->db->table($this->pTable())->where('slug',$slug)->countAllResults()>0)$slug=$base.'-'.$n++;
        $data['slug']=$slug;$data['deleted']=0;$data['created_at']=date('Y-m-d H:i:s');
        $this->db->table($this->pTable())->insert($data);return (int)$this->db->insertID();
    }
    // Soft delete only: pipeline + items get deleted=1, permission grants are
    // kept, so an admin Restore brings everything back exactly as it was.
    public function deleteProject($id){$this->ensureInstalled();
        $this->db->table($this->iTable())->where('project_id',(int)$id)->update(array('deleted'=>1));
        $this->db->table($this->pTable())->where('id',(int)$id)
            ->update(array('deleted'=>1,'updated_at'=>date('Y-m-d H:i:s')));}
    public function saveItem($id,$projectId,$stage,$title,$description,$version,$selected,$assigneeId,$status,$sortOrder,$createdBy=0){
        $this->ensureInstalled();
        if(!isset(self::$stages[$stage]))$stage='idea';
        if(!isset(self::$statuses[$status]))$status='todo';
        if(!in_array($version,array('','v1','v2','later'),true))$version='';
        $data=array('project_id'=>(int)$projectId,'stage'=>$stage,'title'=>$title,'description'=>$description,
            'version'=>$version,'selected'=>$selected?1:0,'assignee_id'=>(int)$assigneeId,'status'=>$status,
            'sort_order'=>(int)$sortOrder,'updated_at'=>date('Y-m-d H:i:s'));
        if($id){$this->db->table($this->iTable())->where('id',(int)$id)->update($data);return (int)$id;}
        $data['deleted']=0;$data['created_by']=(int)$createdBy;$data['created_at']=date('Y-m-d H:i:s');
        $this->db->table($this->iTable())->insert($data);return (int)$this->db->insertID();
    }
    public function item($id){$this->ensureInstalled();
        return $this->db->table($this->iTable())->where('id',(int)$id)->where('deleted',0)->get()->getRow();}
    public function convertedFeature($ideaId){
        return $this->db->table($this->iTable())->where('converted_from_id',(int)$ideaId)
            ->where('stage','feature')->where('deleted',0)->get()->getRow();}
    // Idea -> Feature. Returns array('result'=>create|already|wrong_stage,'item'=>row|null)
    public function convertIdeaToFeature($idea,$userId){
        $existing=$this->convertedFeature($idea->id);
        $plan=self::conversionPlan($idea->stage,$existing?(int)$existing->id:0,'feature');
        if($plan!=='create')return array('result'=>$plan,'item'=>$existing);
        $pipeline=$this->project($idea->project_id);
        $memberIds=$pipeline?$this->projectMemberIds($pipeline->linked_project_id):array();
        $assignee=self::assigneeAllowed($idea->assignee_id,$memberIds)?(int)$idea->assignee_id:0;
        $this->db->table($this->iTable())->insert(array('project_id'=>(int)$idea->project_id,'stage'=>'feature',
            'title'=>$idea->title,'description'=>$idea->description,'version'=>'','selected'=>1,
            'assignee_id'=>$assignee,'status'=>'todo','sort_order'=>0,
            'converted_from_id'=>(int)$idea->id,'converted_task_id'=>0,'created_by'=>(int)$userId,
            'deleted'=>0,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));
        return array('result'=>'create','item'=>$this->item((int)$this->db->insertID()));
    }
    public function riseTask($taskId){try{return $this->db->table($this->prefix.'tasks')
        ->where('id',(int)$taskId)->where('deleted',0)->get()->getRow();}catch(\Throwable $e){return null;}}
    // Feature -> real RISE Task in the linked project. Dedupe via converted_task_id.
    public function convertFeatureToTask($feature,$project,$userId){
        $existing=!empty($feature->converted_task_id)?$this->riseTask($feature->converted_task_id):null;
        $plan=self::conversionPlan($feature->stage,$existing?(int)$existing->id:0,'task');
        if($plan!=='create')return array('result'=>$plan,'task'=>$existing);
        if(empty($project->linked_project_id)||!$this->riseProject($project->linked_project_id))
            return array('result'=>'no_linked_project','task'=>null);
        $statusId=1;
        try{$st=$this->db->table($this->prefix.'task_status')->where('key_name','to_do')->where('deleted',0)->get()->getRow();
            if($st)$statusId=(int)$st->id;}catch(\Throwable $e){}
        $desc=trim((string)$feature->description);
        $desc.=($desc?"\n\n":'').'Created from Project Pipeline feature: '.$feature->title;
        $this->db->table($this->prefix.'tasks')->insert(array(
            'title'=>$feature->title,'description'=>$desc,'project_id'=>(int)$project->linked_project_id,
            'milestone_id'=>0,'assigned_to'=>self::assigneeAllowed($feature->assignee_id,$this->projectMemberIds($project->linked_project_id))?(int)$feature->assignee_id:0,'status'=>'to_do','status_id'=>$statusId,
            'priority_id'=>0,'points'=>1,'labels'=>'','collaborators'=>'','blocking'=>'','blocked_by'=>'',
            'parent_task_id'=>0,'ticket_id'=>0,'context'=>'project','created_by'=>(int)$userId,
            'created_date'=>date('Y-m-d'),'deleted'=>0));
        $taskId=(int)$this->db->insertID();
        $this->db->table($this->iTable())->where('id',(int)$feature->id)
            ->update(array('converted_task_id'=>$taskId,'updated_at'=>date('Y-m-d H:i:s')));
        return array('result'=>'create','task'=>$this->riseTask($taskId));
    }
    public function deleteItem($id){$this->ensureInstalled();
        $this->db->table($this->iTable())->where('id',(int)$id)->update(array('deleted'=>1));}
    public static function seedItems(){
        $idea=array(
            array('Study material upload','A student uploads study material and can extract information from it.'),
            array('Study assistant','Class schedule, upcoming exam routine, and proper answers to questions from the study materials.'),
            array('Word / concept details','Ask for details about a word or concept instead of a direct question from the material.'),
            array('Study groups','Create a study group, track how long each member studies, chat / group call inside the group.'),
            array('Class notes sharing','Option to share class notes.'),
            array('Study with me (live session)','Live session where students share their screen to show what they are studying.'),
            array('Silent live presence','Join live and stay; see how long everyone is studying, no real interaction.'),
            array('Notes inside the book','Sticky notes, voice notes, PDF highlight, maybe even video inside the book.'),
            array('Topic outline','Outline showing which part to study after which, so studying is effective.'),
            array('Live parents tracking','Webcam open while studying; nothing stored; parents watch live via a secure route.'),
            array('Periodic debate / test and ranking','Every 2-4 months a debate or test among students, ranking within a specific class.'));
        $features=array(
            array('Dual RAG Knowledge Base','Pre-uploaded platform study materials alongside user-uploaded files.','v1'),
            array('Multi-Format Information Extraction','Upload PDFs, slides, and handwritten notes (via OCR) to extract key information.','v1'),
            array('Bilingual AI Support','Switch between Bangla and English for explanations, answers, and study assistance.','v1'),
            array('Material-Based Q&A','Direct questions about study materials with accurate, context-aware answers.','v1'),
            array('Instant Word & Concept Lookup','Select any word or term in a document for detailed explanations.','v1'),
            array('Topic Study Outlines','Step-by-step roadmaps for the most effective order to study a topic.','v1'),
            array('Class & Exam Routine Tracker','Class schedules and exam routines via manual entry or image upload.','v2'),
            array('In-Document Notes','PDF highlights, sticky notes, and voice notes inside study materials.','v2'),
            array('Selective Class Notes Sharing','Share notes with specific study groups or selected users.','v2'),
            array('Study Groups','Track how long each member studies; text chat only.','v2'),
            array('Silent Live Study Rooms','Non-interactive live sessions showing what each member studies and for how long.','later'),
            array('Live Screen-Sharing Sessions','Study with Me sessions, maximum one screen share at a time.','later'),
            array('Material-Specific Quizzes','Generate and take quizzes from uploaded or platform study materials.','v1'));
        $ui=array(
            array('Student app screens','Home, library, reader, Q&A chat, quiz, routine, groups. Each screen a separate mockup.'),
            array('Parents app screens','Live tracking view, study-time report, ranking.'),
            array('Design system','Flat solid colours, SVG icons, Hind Siliguri for Bengali, custom popups/toasts.'));
        $db=array(
            array('ERD + schema design','Users (student/parent), materials, chunks/embeddings, notes, groups, sessions, quizzes, rankings.'),
            array('Vector store choice','Embeddings storage for dual RAG (platform + user materials), chunking strategy.'));
        $fe=array(
            array('Reader + Q&A UI','PDF reader with word lookup, highlight, sticky/voice notes, bilingual chat.'),
            array('Study rooms UI','Silent live room presence, screen-share session, study-time tracking display.'));
        $be=array(
            array('RAG pipeline','Upload, OCR, chunk, embed, retrieve, answer with page reference. Voice agent explains.'),
            array('Auth + roles','Student / parent accounts, secure live-tracking route, group permissions.'),
            array('DevOps: deploy + monitor','Dokploy deploy, domain + SSL, backups, uptime and log monitoring.'));
        return array('idea'=>$idea,'feature'=>$features,'ui'=>$ui,'database'=>$db,'frontend'=>$fe,'backend'=>$be);
    }
    public function seed(){
        try{
            $row=$this->db->table($this->pTable())->where('slug','ai-tutor')->get()->getRow();
            if($row){$pid=(int)$row->id;}
            else{
                $this->db->table($this->pTable())->insert(array('name'=>'AI Tutor — Student + Parents App','slug'=>'ai-tutor',
                    'description'=>'AI tutor for children, Class 6-10 Bangla version. Textbook + guide book RAG with a voice agent that explains. Student + Parents App connects to the database.',
                    'color'=>'#0000FE','visibility'=>'inherit','deleted'=>0,
                    'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));
                $pid=(int)$this->db->insertID();
            }
            if($this->db->table($this->iTable())->where('project_id',$pid)->where('deleted',0)->countAllResults()>0)return;
            foreach(self::seedItems() as $stage=>$items)foreach($items as $n=>$it)
                $this->db->table($this->iTable())->insert(array('project_id'=>$pid,'stage'=>$stage,'title'=>$it[0],
                    'description'=>$it[1],'version'=>$it[2]??'','selected'=>1,'assignee_id'=>0,'status'=>'todo',
                    'sort_order'=>$n+1,'deleted'=>0,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));
        }catch(\Throwable $e){}
    }
}
