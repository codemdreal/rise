<?php
namespace InternRoadmap\Controllers;
use App\Controllers\Security_Controller;
use InternRoadmap\Libraries\Store;
use InternRoadmap\Libraries\Widget;
class Intern_roadmap extends Security_Controller {
    private $store;
    public function __construct(){
        parent::__construct();
        $this->access_only_team_members();
        $this->store=new Store(); $this->store->ensureInstalled();
    }
    private function adminOnly(){
        if(!$this->login_user->is_admin){
            session()->setFlashdata('intern_roadmap_message','Only an admin can change the roadmap.');
            return false;
        }
        return true;
    }
    public function index(){
        return $this->template->rander('InternRoadmap\Views\index',array(
            'roadmap'=>$this->store->roadmap(),
            'widget_html'=>Widget::render($this->store->roadmap(),''),
            'is_admin'=>(bool)$this->login_user->is_admin,
            'message'=>session()->getFlashdata('intern_roadmap_message'),
            'login_user'=>$this->login_user));
    }
    public function save_topic(){
        if($this->adminOnly()){
            $title=trim((string)$this->request->getPost('title'));
            $deptId=(int)$this->request->getPost('department_id');
            $start=trim((string)$this->request->getPost('start_date'));
            $end=trim((string)$this->request->getPost('end_date'));
            if($title===''||!$deptId||($start&&!strtotime($start))||($end&&!strtotime($end))||($start&&$end&&$end<$start)){
                session()->setFlashdata('intern_roadmap_message','Topic needs a department, a title and valid dates (end after start).');
            }else{
                $this->store->saveTopic((int)$this->request->getPost('id'),$deptId,clean_data($title),
                    clean_data(trim((string)$this->request->getPost('description'))),$start,$end,
                    trim((string)$this->request->getPost('status')),(int)$this->request->getPost('sort_order'));
                session()->setFlashdata('intern_roadmap_message','Roadmap topic saved.');
            }
        }
        return redirect()->to(get_uri('intern_roadmap'));
    }
    public function delete_topic(){
        if($this->adminOnly()){
            $this->store->deleteTopic((int)$this->request->getPost('id'));
            session()->setFlashdata('intern_roadmap_message','Roadmap topic deleted.');
        }
        return redirect()->to(get_uri('intern_roadmap'));
    }
    public function save_department(){
        if($this->adminOnly()){
            $name=trim((string)$this->request->getPost('name'));
            if($name===''){
                session()->setFlashdata('intern_roadmap_message','Department name is required.');
            }else{
                $this->store->saveDepartment((int)$this->request->getPost('id'),clean_data($name),
                    clean_data(trim((string)$this->request->getPost('color'))),
                    clean_data(trim((string)$this->request->getPost('description'))),
                    (int)$this->request->getPost('sort_order'));
                session()->setFlashdata('intern_roadmap_message','Department saved.');
            }
        }
        return redirect()->to(get_uri('intern_roadmap'));
    }
    public function delete_department(){
        if($this->adminOnly()){
            $this->store->deleteDepartment((int)$this->request->getPost('id'));
            session()->setFlashdata('intern_roadmap_message','Department and its topics deleted.');
        }
        return redirect()->to(get_uri('intern_roadmap'));
    }
}
