<?php
namespace InternRoadmap\Libraries;
class Store {
    private $db; private $prefix; private $ensured=false;
    public function __construct($db=null){$this->db=$db?:db_connect('default');$this->prefix=$this->db->getPrefix();}
    public function deptTable(){return $this->prefix.'intern_roadmap_departments';}
    public function topicTable(){return $this->prefix.'intern_roadmap_topics';}
    public function ensureInstalled(){
        if($this->ensured)return;$this->ensured=true;
        if(!$this->db->tableExists($this->deptTable())||!$this->db->tableExists($this->topicTable()))$this->install();
    }
    public function install(){
        $d=$this->deptTable();$t=$this->topicTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$d` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`name` VARCHAR(120) NOT NULL,`slug` VARCHAR(120) NOT NULL,`color` VARCHAR(20) NOT NULL DEFAULT '#0000FE',`description` VARCHAR(500) NULL,`sort_order` INT NOT NULL DEFAULT 0,`deleted` TINYINT NOT NULL DEFAULT 0,PRIMARY KEY(`id`),UNIQUE KEY `slug`(`slug`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$t` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`department_id` INT UNSIGNED NOT NULL,`title` VARCHAR(255) NOT NULL,`description` TEXT NULL,`start_date` DATE NULL,`end_date` DATE NULL,`status` VARCHAR(20) NOT NULL DEFAULT 'auto',`sort_order` INT NOT NULL DEFAULT 0,`deleted` TINYINT NOT NULL DEFAULT 0,`created_at` DATETIME NULL,`updated_at` DATETIME NULL,PRIMARY KEY(`id`),KEY `dept`(`department_id`,`sort_order`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->seed();
    }
    public function uninstall(){
        $this->db->query("DROP TABLE IF EXISTS `".$this->topicTable()."`");
        $this->db->query("DROP TABLE IF EXISTS `".$this->deptTable()."`");
    }
    public static function seedData(){
        $devops=array(
            array('Linux + Git foundation','Linux Journey, 30-command cheat sheet, file permissions, SSH keys and remote login practice.'),
            array('Docker basics','Dockerfile for a static site on Nginx, alpine images, multi-stage builds and image layers.'),
            array('Docker Compose + Nginx','Laravel + MySQL + Redis Compose stack, .env separation, Nginx reverse proxy, volumes.'),
            array('Dokploy introduction','Deploy static and Compose apps on a Dokploy test project, domains, SSL, env vars, logs.'),
            array('Networking + DNS','DNS record types, dig/nslookup, HTTP/HTTPS, status codes, headers and redirects.'),
            array('Cloudflare','Orange-cloud proxy, SSL Full (strict), cache rules, WAF custom rules and skip rules.'),
            array('CI/CD — GitHub Actions','Build/test workflows on push, repo secrets, auto deploy to a test server, failure alerts.'),
            array('Monitoring + Backup','Uptime checks, container CPU/RAM, log reading, database backup script and restore proof.'),
            array('Security basics','fail2ban, UFW firewall, SSH key-only login, rate limits and 403 case study.'),
            array('Service ownership','Own a small staging service: deploy, update, monitor and weekly report.'),
            array('Incident drill + Final project','Reproducible deployment setup, incident drill and post-mortem writing.'),
            array('Final demo + Handover','Final demo presentation, runbook handover, certificate and evaluation.'));
        $se=array(
            array('PHP + Laravel start','Laracasts from Scratch, Laravel routing and Blade, task-list CRUD app.'),
            array('Auth + Database','Login/register with Breeze, validation, file upload, MySQL joins and indexes.'),
            array('REST API','Token-auth REST API, JSON responses, Postman collection and endpoint docs.'),
            array('Internal tool feature','Small internal feature on a test branch, submitted as a pull request.'),
            array('Laravel advanced','Queues and jobs, mail sending, scheduler/cron, failed-job handling.'),
            array('API integration','Third-party API in test mode with error handling and retry.'),
            array('Testing','At least 10 feature tests, test database, tests running in CI.'),
            array('Real feature end-to-end','Database to API to UI feature, mentor review and merge.'),
            array('Flutter / MCP introduction','Flutter codelab or MCP server concept, small prototype demo.'),
            array('Final project plan + build','Approved plan, database design/ERD, build starts.'),
            array('Final project build + deploy','Build finished, deployed to staging with DevOps interns, documentation.'),
            array('Final demo + Handover','Presentation, README/API docs and handover note, certificate.'));
        $dm=array(
            array('Digital marketing foundations','Channels, funnel, buyer journey, how DIGI5 and SME CUBE win clients.'),
            array('SEO basics','Keywords, search intent, on-page SEO, titles, headings and internal links.'),
            array('Content writing + GEO/AEO','Hook-first content, direct citable answers, FAQ structure, proofreading.'),
            array('Google Business Profile','Profile setup, posts, photos, reviews and local SEO basics.'),
            array('Social media content','LinkedIn, Facebook and Pinterest content planning and posting rhythm.'),
            array('Poster + video basics','Brand colours, typography-led posters, short video hooks and captions.'),
            array('Paid ads introduction','Meta Ads and Google Ads structure, audiences, budgets and metrics.'),
            array('Analytics','Google Analytics and Search Console reading, clicks, impressions, CTR.'),
            array('Email + WhatsApp marketing','Lists, sequences, templates and compliant outreach basics.'),
            array('Client reporting','Monthly report structure, numbers that matter, honest status writing.'),
            array('Campaign project','Plan and run a small real campaign with mentor review.'),
            array('Final demo + Handover','Campaign results presentation, learnings and handover note.'));
        return array(
            array('DevOps','devops','#0B7285','Linux, Docker, Dokploy, Cloudflare, CI/CD and server ownership.',$devops),
            array('Software Engineering','software-engineering','#0000FE','PHP, Laravel, REST APIs, testing and shipping real features.',$se),
            array('Digital Marketing','digital-marketing','#EE2849','SEO, content, social, paid ads, analytics and client reporting.',$dm));
    }
    public static function weekDates($week){
        $start=strtotime('2026-12-15 +'.(($week-1)*7).' days');
        $end=$week>=12?strtotime('2027-03-14'):strtotime('+6 days',$start);
        return array(date('Y-m-d',$start),date('Y-m-d',$end));
    }
    public function seed(){
        try{
            foreach(self::seedData() as $i=>$dept){
                $row=$this->db->table($this->deptTable())->where('slug',$dept[1])->get()->getRow();
                if($row){$deptId=(int)$row->id;}
                else{
                    $this->db->table($this->deptTable())->insert(array('name'=>$dept[0],'slug'=>$dept[1],'color'=>$dept[2],'description'=>$dept[3],'sort_order'=>$i+1,'deleted'=>0));
                    $deptId=(int)$this->db->insertID();
                }
                $count=$this->db->table($this->topicTable())->where('department_id',$deptId)->where('deleted',0)->countAllResults();
                if($count>0)continue;
                foreach($dept[4] as $w=>$topic){
                    list($start,$end)=self::weekDates($w+1);
                    $this->db->table($this->topicTable())->insert(array(
                        'department_id'=>$deptId,'title'=>'Week '.($w+1).' — '.$topic[0],'description'=>$topic[1],
                        'start_date'=>$start,'end_date'=>$end,'status'=>'auto','sort_order'=>$w+1,'deleted'=>0,
                        'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));
                }
            }
        }catch(\Throwable $e){}
    }
    public static function effectiveStatus($topic,$today=null){
        $today=$today?:date('Y-m-d');
        $status=is_array($topic)?($topic['status']??'auto'):($topic->status??'auto');
        if(in_array($status,array('completed','current','upcoming'),true))return $status;
        $start=is_array($topic)?($topic['start_date']??null):($topic->start_date??null);
        $end=is_array($topic)?($topic['end_date']??null):($topic->end_date??null);
        if($end&&$end<$today)return 'completed';
        if($start&&$start>$today)return 'upcoming';
        if($start&&$start<=$today&&(!$end||$end>=$today))return 'current';
        return 'upcoming';
    }
    public function departments(){
        $this->ensureInstalled();
        return $this->db->table($this->deptTable())->where('deleted',0)->orderBy('sort_order')->orderBy('id')->get()->getResult();
    }
    public function topics($departmentId=null){
        $this->ensureInstalled();
        $q=$this->db->table($this->topicTable())->where('deleted',0);
        if($departmentId)$q->where('department_id',(int)$departmentId);
        $rows=$q->orderBy('department_id')->orderBy('sort_order')->orderBy('id')->get()->getResult();
        foreach($rows as $r)$r->effective_status=self::effectiveStatus($r);
        return $rows;
    }
    public function roadmap(){
        $out=array();$topics=$this->topics();
        foreach($this->departments() as $dept){
            $mine=array_values(array_filter($topics,function($t)use($dept){return (int)$t->department_id===(int)$dept->id;}));
            $done=count(array_filter($mine,function($t){return $t->effective_status==='completed';}));
            $dept->topics=$mine;$dept->total=count($mine);$dept->completed=$done;
            $dept->progress=$dept->total?round($done*100/$dept->total):0;
            $out[]=$dept;
        }
        return $out;
    }
    public function saveDepartment($id,$name,$color,$description,$sortOrder){
        $this->ensureInstalled();
        $slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($name)),'-')?:'department';
        $data=array('name'=>$name,'color'=>$color?:'#0000FE','description'=>$description,'sort_order'=>(int)$sortOrder);
        if($id){$this->db->table($this->deptTable())->where('id',(int)$id)->update($data);return (int)$id;}
        $base=$slug;$n=2;
        while($this->db->table($this->deptTable())->where('slug',$slug)->countAllResults()>0){$slug=$base.'-'.$n++;}
        $data['slug']=$slug;$data['deleted']=0;
        $this->db->table($this->deptTable())->insert($data);
        return (int)$this->db->insertID();
    }
    public function deleteDepartment($id){
        $this->ensureInstalled();
        $this->db->table($this->topicTable())->where('department_id',(int)$id)->update(array('deleted'=>1));
        $this->db->table($this->deptTable())->where('id',(int)$id)->update(array('deleted'=>1));
    }
    public function saveTopic($id,$departmentId,$title,$description,$start,$end,$status,$sortOrder){
        $this->ensureInstalled();
        if(!in_array($status,array('auto','completed','current','upcoming'),true))$status='auto';
        $data=array('department_id'=>(int)$departmentId,'title'=>$title,'description'=>$description,
            'start_date'=>$start?:null,'end_date'=>$end?:null,'status'=>$status,'sort_order'=>(int)$sortOrder,
            'updated_at'=>date('Y-m-d H:i:s'));
        if($id){$this->db->table($this->topicTable())->where('id',(int)$id)->update($data);return (int)$id;}
        $data['deleted']=0;$data['created_at']=date('Y-m-d H:i:s');
        $this->db->table($this->topicTable())->insert($data);
        return (int)$this->db->insertID();
    }
    public function deleteTopic($id){
        $this->ensureInstalled();
        $this->db->table($this->topicTable())->where('id',(int)$id)->update(array('deleted'=>1));
    }
}
