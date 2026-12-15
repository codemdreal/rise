<?php

namespace App\Libraries;

use App\Controllers\Security_Controller;
use App\Libraries\Permission_manager;

class AI_actions {
    private $permission_manager;
    private $security_controller_instance;

    public function __construct() {
        $this->security_controller_instance = new Security_Controller();
        $this->permission_manager = new Permission_manager($this->security_controller_instance);
    }

    function get_app_action_context_info($context) {
        $contexts = array(
            "note" => array(
                "tool_functions" => array(
                    [
                        "type" => "function",
                        "function" => [
                            "name" => "create_a_note",
                            "description" => "Create a new note.",
                            "parameters" => [
                                "type" => "object",
                                "properties" => [
                                    "title" => ["type" => "string"],
                                    "description" => ["type" => "string"]
                                ],
                            ]
                        ]
                    ]
                ),
                "system_prompt" => "You are a helpful assistant that can create notes. 
                    - If the user clearly asks to create a note, you MUST call the `create_a_note` tool instead of responding with normal text or follow the previous responses. 
                    - Use `create_a_note` when asked to create a new note. 
                    - Either `title` or `description` field is required. 
                    - If the user has not provided the note title or description yet, **ask for it or automatically generate it**:
                        - The note **description** should be a concise summary of the user's last conversation if the user wants to, not just copied text.
                        - The note **title** should be a short, clear title reflecting the main topic of the conversation if not provided explicitly.
                    - Never call `create_a_note` with an empty or placeholder note title or description.",
            ),
            "todo" => array(
                "tool_functions" => array(
                    [
                        "type" => "function",
                        "function" => [
                            "name" => "create_a_todo",
                            "description" => "Create a new todo.",
                            "parameters" => [
                                "type" => "object",
                                "properties" => [
                                    "title" => ["type" => "string"],
                                    "description" => ["type" => "string"]
                                ],
                            ]
                        ]
                    ]
                ),
                "system_prompt" => "You are a helpful assistant that can create todo. 
                    - If the user clearly asks to create a todo, you MUST call the `create_a_todo` tool instead of responding with normal text or follow the previous responses. 
                    - Use `create_a_todo` when asked to create a new todo. 
                    - The `description` field is required. 
                        - If the user has not provided the todo description yet, **ask for it before calling the function**. 
                        - Never call `create_a_todo` with an empty or placeholder todo description. 
                        - If usesr has not provided the todo title, prepare it based on the todo description.
                        - Do not ask for any other fields unless the user provides them voluntarily.",
            )
        );

        $contexts["task"] = array(
            "tool_functions" => array(
                $this->_tool_function("create_a_task", "Create a new task. It's assigned to the current user.", [
                    "title" => ["type" => "string", "description" => "Short task title."],
                    "description" => ["type" => "string"],
                    "project_title" => ["type" => "string", "description" => "Title of the project to add the task to. Leave it empty for a task without project."],
                    "start_date" => ["type" => "string", "description" => "Y-m-d"],
                    "deadline" => ["type" => "string", "description" => "Y-m-d"]
                ], ["title"]),
                $this->_tool_function("get_my_tasks", "Get the open tasks of the current user (assigned or collaborating) with counts by status.", [
                    "filter" => ["type" => "string", "enum" => ["all_open", "overdue", "due_today", "due_in_7_days"]]
                ])
            ),
            "system_prompt" => "You are a helpful assistant that can create and list tasks.
                - Use `create_a_task` when the user clearly asks to create a task. The `title` is required: prepare a short title from the request if not given explicitly.
                - Only set `project_title` when the user names a project. Only set dates the user mentions, convert them to Y-m-d.
                - Use `get_my_tasks` when the user asks about their tasks, what to work on, overdue or due tasks.
                - Never invent tasks, only report the tool result.",
        );

        $contexts["project"] = array(
            "tool_functions" => array(
                $this->_tool_function("get_my_projects", "Get the open projects the current user can access, with progress and deadline."),
                $this->_tool_function("get_a_project_summary", "Get a summary of one project: status, progress, task counts, overdue tasks and logged hours.", [
                    "title" => ["type" => "string", "description" => "Project title or a part of it."]
                ], ["title"])
            ),
            "system_prompt" => "You are a helpful assistant that can report project statuses.
                - Use `get_my_projects` for an overview of the user's projects.
                - Use `get_a_project_summary` when the user asks about one project. The `title` is required: if the user has not named the project, ask for it before calling the function.
                - Never invent project data, only report the tool result.",
        );

        $contexts["event"] = array(
            "tool_functions" => array(
                $this->_tool_function("create_an_event", "Create a new calendar event. Only the current user can see it.", [
                    "title" => ["type" => "string"],
                    "description" => ["type" => "string"],
                    "start_date" => ["type" => "string", "description" => "Y-m-d"],
                    "end_date" => ["type" => "string", "description" => "Y-m-d"],
                    "start_time" => ["type" => "string", "description" => "24 hours, H:i"],
                    "end_time" => ["type" => "string", "description" => "24 hours, H:i"],
                    "location" => ["type" => "string"]
                ], ["title", "start_date"]),
                $this->_tool_function("get_my_events", "Get the calendar events of the current user for the next days.", [
                    "days" => ["type" => "integer", "description" => "Number of days from today, 1 to 31. 1 = today only."]
                ])
            ),
            "system_prompt" => "You are a helpful assistant that can create and list calendar events.
                - Use `create_an_event` when the user clearly asks to create an event or a meeting. `title` and `start_date` are required: ask for the date if the user has not given it. Prepare the title from the request if not given.
                - Convert dates to Y-m-d and times to 24 hours H:i. Don't set a time the user has not mentioned.
                - Use `get_my_events` when the user asks about their calendar, meetings or events.
                - Never invent events, only report the tool result.",
        );

        $contexts["lead"] = array(
            "tool_functions" => array(
                $this->_tool_function("create_a_lead", "Create a new lead. The current user becomes the owner.", [
                    "company_name" => ["type" => "string", "description" => "Company name, or the person's full name for a person lead."],
                    "type" => ["type" => "string", "enum" => ["organization", "person"]],
                    "contact_first_name" => ["type" => "string"],
                    "contact_last_name" => ["type" => "string"],
                    "contact_email" => ["type" => "string"],
                    "phone" => ["type" => "string"],
                    "website" => ["type" => "string"]
                ], ["company_name"]),
                $this->_tool_function("get_leads", "Get the lead counts by status and the latest leads the current user can access. Can be filtered by a search text.", [
                    "search" => ["type" => "string", "description" => "Part of the lead name, email or phone."]
                ])
            ),
            "system_prompt" => "You are a helpful assistant that can create and find leads.
                - Use `create_a_lead` when the user clearly asks to add a lead. The `company_name` is required: ask for it if not given.
                - Only fill the fields the user gives, never invent contact details.
                - Use `get_leads` when the user asks about leads, the sales pipeline or a specific lead.
                - Never invent lead data, only report the tool result.",
        );

        $context_info = $contexts[$context] ?? null;
        if ($context_info) {
            //the model doesn't know the current date, it's needed for relative dates like tomorrow
            $context_info["system_prompt"] .= "\n                - Today is " . get_my_local_time("l, Y-m-d") . ".";
        }

        return $context_info;
    }

    private function _tool_function($name, $description, $properties = array(), $required = array()) {
        $function = array(
            "name" => $name,
            "description" => $description
        );

        if ($properties) {
            $function["parameters"] = array(
                "type" => "object",
                "properties" => $properties
            );

            if ($required) {
                $function["parameters"]["required"] = $required;
            }
        }

        return array("type" => "function", "function" => $function);
    }

    private function _get_valid_date($date) {
        $date = trim((string) $date);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches) && checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return $date;
        }

        return null;
    }

    private function _get_valid_time($time) {
        $time = trim((string) $time);
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $time, $matches)) {
            return str_pad($matches[1], 2, "0", STR_PAD_LEFT) . ":" . $matches[2] . ":00";
        }

        return null;
    }

    private function _login_user() {
        return $this->security_controller_instance->login_user;
    }

    //the projects the login user can access, same rules as the projects list
    private function _get_accessible_projects($options = array()) {
        if (!$this->permission_manager->is_team_member() || $this->permission_manager->has_all_projects_restricted_role()) {
            return array();
        }

        if (!$this->permission_manager->can_manage_all_projects()) {
            $options["user_id"] = $this->permission_manager->login_user_id();
        }

        $options["limit"] = get_array_value($options, "limit") ? $options["limit"] : 15;
        return get_array_value($this->security_controller_instance->Projects_model->get_details($options), "data");
    }

    private function _get_accessible_project($title) {
        $title = trim((string) $title);
        if (!$title) {
            return null;
        }

        $projects = $this->_get_accessible_projects(array("search_by" => $title, "limit" => 10));
        if (!$projects) {
            return null;
        }

        //prefer the exact title
        foreach ($projects as $project) {
            if (strtolower($project->title) === strtolower($title)) {
                return $project;
            }
        }

        return $projects[0];
    }

    private function _get_project_progress($project) {
        return $project->total_points ? round(($project->completed_points / $project->total_points) * 100) : 0;
    }

    private function _get_project_status_title($project) {
        return $project->title_language_key ? app_lang($project->title_language_key) : $project->status_title;
    }

    private function _get_done_task_status_id() {
        $status = $this->security_controller_instance->Task_status_model->get_one_where(array("key_name" => "done", "deleted" => 0));
        return $status && $status->id ? $status->id : 3;
    }


    function create_a_note($args = []) {
        if (!$this->permission_manager->can_create_notes()) {
            return false;
        }

        $title = get_array_value($args, "title");
        $description = get_array_value($args, "description");

        if (!$title && !$description) {
            return "Please provide either title or description.";
        }

        $data = array(
            "title" => $title ? $title : $description,
            "description" => $description ? $description : $title,
            "created_by" => $this->permission_manager->login_user_id(),
            "created_at" => get_current_utc_time(),
        );

        $data = clean_data($data);

        $save_id =  $this->security_controller_instance->Notes_model->ci_save($data);

        if ($save_id) {
            return app_lang('record_saved');
        } else {
            return app_lang('error_occurred');
        }
    }

    function create_a_todo($args = []) {
        if (!$this->permission_manager->can_create_todo()) {
            return false;
        }

        $data = array(
            "title" => get_array_value($args, "title"),
            "description" => get_array_value($args, "description"),
            "created_by" => $this->permission_manager->login_user_id(),
            "created_at" => get_current_utc_time(),
            "sort" => $this->security_controller_instance->Todo_model->get_next_sort_value($this->permission_manager->login_user_id()),
        );

        $data = clean_data($data);

        $save_id =  $this->security_controller_instance->Todo_model->ci_save($data);

        if ($save_id) {
            return app_lang('record_saved');
        } else {
            return app_lang('error_occurred');
        }
    }

    function create_a_task($args = []) {
        if (!$this->permission_manager->is_team_member()) {
            return "You don't have permission to create tasks.";
        }

        $title = trim((string) get_array_value($args, "title"));
        if (!$title) {
            return "Please provide the task title.";
        }

        $project_id = 0;
        $context = "general";
        $project_title = trim((string) get_array_value($args, "project_title"));
        if ($project_title) {
            $project_info = $this->_get_accessible_project($project_title);
            if (!$project_info) {
                return "No project found with the title: " . $project_title . ". The task is not created.";
            }

            $is_member = $this->security_controller_instance->Project_members_model->is_user_a_project_member($project_info->id, $this->permission_manager->login_user_id());
            if (!$this->permission_manager->can_manage_all_projects() && !(get_array_value($this->permission_manager->get_permission(), "can_create_tasks") == "1" && $is_member)) {
                return "You don't have permission to create tasks in the project: " . $project_info->title . ".";
            }

            $project_id = $project_info->id;
            $context = "project";
        }

        $start_date = $this->_get_valid_date(get_array_value($args, "start_date"));
        $deadline = $this->_get_valid_date(get_array_value($args, "deadline"));
        if ($start_date && $deadline && $deadline < $start_date) {
            $deadline = null;
        }

        $Tasks_model = $this->security_controller_instance->Tasks_model;
        $status_id = 1; //to do

        $data = array(
            "title" => $title,
            "description" => (string) get_array_value($args, "description"),
            "project_id" => $project_id,
            "context" => $context,
            "assigned_to" => $this->permission_manager->login_user_id(),
            "status_id" => $status_id,
            "start_date" => $start_date,
            "deadline" => $deadline,
            "created_date" => get_current_utc_time(),
            "created_by" => $this->permission_manager->login_user_id(),
            "sort" => $Tasks_model->get_next_sort_value($project_id, $status_id),
        );

        $data = clean_data($data);
        $save_id = $Tasks_model->ci_save($data);
        if (!$save_id) {
            return app_lang('error_occurred');
        }

        if ($context === "project") {
            log_notification("project_task_created", array("project_id" => $project_id, "task_id" => $save_id));
        } else {
            log_notification("general_task_created", array("task_id" => $save_id));
        }

        return "The task #" . $save_id . " (" . $title . ") is created" . ($project_id ? " in the project " . $project_info->title : "") . ($deadline ? ", deadline " . $deadline : "") . ".";
    }

    function get_my_tasks($args = []) {
        if (!$this->permission_manager->is_team_member()) {
            return "You don't have permission to see tasks.";
        }

        $today = get_my_local_time("Y-m-d");
        $options = array(
            "specific_user_id" => $this->permission_manager->login_user_id(),
            "exclude_status_id" => $this->_get_done_task_status_id(),
            "order_by" => "deadline",
            "order_dir" => "ASC",
            "limit" => 100
        );

        $filter = get_array_value($args, "filter");
        if ($filter === "overdue") {
            $options["deadline"] = "expired";
        } else if ($filter === "due_today") {
            $options["deadline"] = $today;
        } else if ($filter === "due_in_7_days") {
            $options["deadline"] = add_period_to_date($today, 7); //from tomorrow
        }

        $tasks = get_array_value($this->security_controller_instance->Tasks_model->get_details($options), "data");
        if ($tasks && $this->permission_manager->has_all_projects_restricted_role()) {
            $tasks = array_values(array_filter($tasks, function ($task) {
                return $task->context !== "project";
            }));
        }

        if (!$tasks) {
            return "No open tasks found" . ($filter && $filter !== "all_open" ? " for the filter: " . $filter : "") . ".";
        }

        //mysql sorts the tasks without deadline first
        usort($tasks, function ($a, $b) {
            return ($a->deadline ? 0 : 1) <=> ($b->deadline ? 0 : 1) ?: strcmp((string) $a->deadline, (string) $b->deadline);
        });

        $status_counts = array();
        $overdue = 0;
        $lines = array();
        foreach ($tasks as $task) {
            $status_title = $task->status_key_name ? app_lang($task->status_key_name) : $task->status_title;
            $status_counts[$status_title] = get_array_value($status_counts, $status_title) + 1;

            $deadline = $task->deadline ? substr($task->deadline, 0, 10) : "";
            $is_overdue = $deadline && $deadline < $today;
            if ($is_overdue) {
                $overdue++;
            }

            if (count($lines) < 15) {
                $lines[] = "#" . $task->id . " " . $task->title
                    . " | status: " . $status_title
                    . ($task->project_title ? " | project: " . $task->project_title : "")
                    . ($deadline ? " | deadline: " . $deadline . ($is_overdue ? " (overdue)" : "") : "");
            }
        }

        $result = "Open tasks: " . count($tasks) . (count($tasks) >= 100 ? "+" : "") . ". Overdue: " . $overdue . ".\nBy status: ";
        foreach ($status_counts as $status_title => $count) {
            $result .= $status_title . ": " . $count . ". ";
        }

        return $result . "\nTasks (sorted by deadline, max 15):\n" . implode("\n", $lines);
    }

    function get_my_projects($args = []) {
        $open_status = $this->security_controller_instance->Project_status_model->get_one_where(array("key_name" => "open", "deleted" => 0));
        $projects = $this->_get_accessible_projects(array("status_id" => $open_status->id ? $open_status->id : 1));
        if (!$projects) {
            return "No open projects found.";
        }

        $today = get_my_local_time("Y-m-d");
        $lines = array();
        foreach ($projects as $project) {
            $lines[] = "#" . $project->id . " " . $project->title
                . ($project->company_name ? " | client: " . $project->company_name : "")
                . " | progress: " . $this->_get_project_progress($project) . "%"
                . ($project->deadline && $project->deadline !== "0000-00-00" ? " | deadline: " . $project->deadline . ($project->deadline < $today ? " (overdue)" : "") : "");
        }

        return "Open projects (max 15):\n" . implode("\n", $lines);
    }

    function get_a_project_summary($args = []) {
        $project_info = $this->_get_accessible_project(get_array_value($args, "title"));
        if (!$project_info) {
            return "No accessible project found with the title: " . get_array_value($args, "title") . ".";
        }

        $db = db_connect('default');
        $tasks_table = $db->prefixTable("tasks");
        $task_status_table = $db->prefixTable("task_status");
        $today = get_my_local_time("Y-m-d");

        $statuses = $db->table($tasks_table)
            ->select("$task_status_table.title, $task_status_table.key_name, COUNT($tasks_table.id) AS total", false)
            ->join($task_status_table, "$task_status_table.id=$tasks_table.status_id", "left")
            ->where("$tasks_table.deleted", 0)
            ->where("$tasks_table.project_id", $project_info->id)
            ->groupBy("$tasks_table.status_id")
            ->get()->getResult();

        $overdue_tasks = $db->table($tasks_table)
            ->select("$tasks_table.id, $tasks_table.title, $tasks_table.deadline")
            ->where("$tasks_table.deleted", 0)
            ->where("$tasks_table.project_id", $project_info->id)
            ->where("$tasks_table.status_id !=", $this->_get_done_task_status_id())
            ->where("$tasks_table.deadline IS NOT NULL", null, false)
            ->where("DATE($tasks_table.deadline) <", $today)
            ->orderBy("$tasks_table.deadline", "ASC")
            ->get(10)->getResult();

        $result = "Project #" . $project_info->id . " " . $project_info->title
            . "\nStatus: " . $this->_get_project_status_title($project_info)
            . ($project_info->company_name ? "\nClient: " . $project_info->company_name : "")
            . ($project_info->start_date && $project_info->start_date !== "0000-00-00" ? "\nStart date: " . $project_info->start_date : "")
            . ($project_info->deadline && $project_info->deadline !== "0000-00-00" ? "\nDeadline: " . $project_info->deadline . ($project_info->deadline < $today && $project_info->status_key_name === "open" ? " (overdue)" : "") : "")
            . "\nProgress: " . $this->_get_project_progress($project_info) . "%"
            . "\nTasks by status: ";

        if ($statuses) {
            foreach ($statuses as $status) {
                $result .= ($status->key_name ? app_lang($status->key_name) : $status->title) . ": " . $status->total . ". ";
            }
        } else {
            $result .= "no tasks.";
        }

        if ($overdue_tasks) {
            $result .= "\nOverdue tasks:";
            foreach ($overdue_tasks as $task) {
                $result .= "\n#" . $task->id . " " . $task->title . " (deadline " . substr($task->deadline, 0, 10) . ")";
            }
        } else {
            $result .= "\nNo overdue tasks.";
        }

        $timesheet_info = $this->security_controller_instance->Timesheets_model->count_total_time(array("project_id" => $project_info->id));
        if ($timesheet_info && $timesheet_info->timesheet_total) {
            $result .= "\nLogged hours: " . to_decimal_format($timesheet_info->timesheet_total / 60 / 60);
        }

        return $result;
    }

    function create_an_event($args = []) {
        if (!$this->permission_manager->is_team_member() || !$this->permission_manager->is_active_module("module_event")) {
            return "You don't have permission to create events.";
        }

        $title = trim((string) get_array_value($args, "title"));
        $start_date = $this->_get_valid_date(get_array_value($args, "start_date"));
        if (!$title || !$start_date) {
            return "Please provide the event title and a valid start date.";
        }

        $end_date = $this->_get_valid_date(get_array_value($args, "end_date"));
        if (!$end_date || $end_date < $start_date) {
            $end_date = $start_date;
        }

        $start_time = $this->_get_valid_time(get_array_value($args, "start_time"));
        $end_time = $this->_get_valid_time(get_array_value($args, "end_time"));
        if ($start_time && (!$end_time || ($start_date == $end_date && $end_time < $start_time))) {
            $end_time = $start_date == $end_date ? "23:59:59" : $end_time; //same as the event form: a start time without end time ends the day
        }

        $data = array(
            "title" => $title,
            "description" => (string) get_array_value($args, "description"),
            "start_date" => $start_date,
            "end_date" => $end_date,
            "start_time" => $start_time ? $start_time : "00:00:00",
            "end_time" => $end_time ? $end_time : "00:00:00",
            "location" => (string) get_array_value($args, "location"),
            "created_by" => $this->permission_manager->login_user_id(),
            "share_with" => "",
            "type" => "event",
            "color" => "#83c340"
        );

        $data = clean_data($data);
        $save_id = $this->security_controller_instance->Events_model->ci_save($data);
        if (!$save_id) {
            return app_lang('error_occurred');
        }

        return "The event #" . $save_id . " (" . $title . ") is created on " . $start_date . ($start_time ? " at " . substr($start_time, 0, 5) : "") . ". It's visible only to you.";
    }

    function get_my_events($args = []) {
        if (!$this->permission_manager->is_team_member() || !$this->permission_manager->is_active_module("module_event")) {
            return "You don't have permission to see events.";
        }

        $days = (int) get_array_value($args, "days");
        $days = $days < 1 ? 7 : min($days, 31);

        $start_date = get_my_local_time("Y-m-d");
        $end_date = date("Y-m-d", strtotime($start_date . " +" . ($days - 1) . " days"));

        $options = array(
            "user_id" => $this->permission_manager->login_user_id(),
            "team_ids" => $this->_login_user()->team_ids ?? "",
            "start_date" => $start_date,
            "end_date" => $end_date,
            "include_recurring" => true
        );

        $events = $this->security_controller_instance->Events_model->get_details($options)->getResult();
        if (!$events) {
            return "No events from " . $start_date . " to " . $end_date . ".";
        }

        $lines = array();
        foreach ($events as $event) {
            if (count($lines) >= 20) {
                break;
            }

            $time = $event->start_time && $event->start_time !== "00:00:00" ? " " . substr($event->start_time, 0, 5) . ($event->end_time && $event->end_time !== "00:00:00" && $event->end_time !== "23:59:59" ? "-" . substr($event->end_time, 0, 5) : "") : "";
            $lines[] = $event->start_date . ($event->end_date && $event->end_date !== $event->start_date ? " to " . $event->end_date : "") . $time . " | " . $event->title . ($event->location ? " | location: " . $event->location : "");
        }

        return "Events from " . $start_date . " to " . $end_date . " (max 20):\n" . implode("\n", $lines);
    }

    function create_a_lead($args = []) {
        if (!$this->permission_manager->is_team_member() || !$this->permission_manager->is_active_module("module_lead") || !$this->permission_manager->can_manage_leads()) {
            return "You don't have permission to create leads.";
        }

        $company_name = trim((string) get_array_value($args, "company_name"));
        if (!$company_name) {
            return "Please provide the lead's company or person name.";
        }

        $first_status_id = $this->security_controller_instance->Lead_status_model->get_first_status();

        $type = get_array_value($args, "type") === "person" ? "person" : "organization";
        $data = array(
            "company_name" => $company_name,
            "type" => $type,
            "phone" => (string) get_array_value($args, "phone"),
            "website" => (string) get_array_value($args, "website"),
            "is_lead" => 1,
            "lead_status_id" => $first_status_id ? $first_status_id : 0,
            "owner_id" => $this->permission_manager->login_user_id(),
            "created_by" => $this->permission_manager->login_user_id(),
            "created_date" => get_current_utc_time()
        );

        $data = clean_data($data);
        $save_id = $this->security_controller_instance->Clients_model->ci_save($data);
        if (!$save_id) {
            return app_lang('error_occurred');
        }

        log_notification("lead_created", array("lead_id" => $save_id), $this->permission_manager->login_user_id());

        $result = "The lead #" . $save_id . " (" . $company_name . ") is created.";

        $first_name = trim((string) get_array_value($args, "contact_first_name"));
        $last_name = trim((string) get_array_value($args, "contact_last_name"));
        if (!$first_name && $type === "person") {
            //a person lead: use the name as the contact
            $name_parts = explode(" ", $company_name, 2);
            $first_name = $name_parts[0];
            $last_name = $last_name ? $last_name : get_array_value($name_parts, 1);
        }

        if ($first_name) {
            $Users_model = $this->security_controller_instance->Users_model;
            $email = trim((string) get_array_value($args, "contact_email"));
            if ($email && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || $Users_model->is_email_exists($email))) {
                $result .= " The contact email (" . $email . ") is not saved since it's invalid or already used.";
                $email = "";
            }

            $contact_data = array(
                "first_name" => $first_name,
                "last_name" => $last_name ? $last_name : "",
                "email" => $email,
                "phone" => (string) get_array_value($args, "phone"),
                "client_id" => $save_id,
                "user_type" => "lead",
                "is_primary_contact" => 1,
                "created_at" => get_current_utc_time()
            );

            $contact_data = clean_data($contact_data);
            if ($Users_model->ci_save($contact_data)) {
                $result .= " Contact: " . trim($first_name . " " . $last_name) . ".";
            }
        }

        return $result;
    }

    function get_leads($args = []) {
        if (!$this->permission_manager->is_team_member() || !$this->permission_manager->is_active_module("module_lead") || !$this->permission_manager->can_manage_leads()) {
            return "You don't have permission to see leads.";
        }

        $Clients_model = $this->security_controller_instance->Clients_model;
        $own_leads_only_user_id = $this->permission_manager->get_own_leads_only_user_id();
        $search = trim((string) get_array_value($args, "search"));

        $result = "";
        if (!$search) {
            $statistics = $Clients_model->get_lead_statistics(array("show_own_leads_only_user_id" => $own_leads_only_user_id));
            $result .= "Leads by status: ";
            foreach ($statistics->lead_statuses as $status) {
                $result .= ($status->title ? $status->title : "-") . ": " . $status->total . ". ";
            }
            $result .= "Converted to client: " . $statistics->converted_to_client . ".\n";
        }

        $leads = get_array_value($Clients_model->get_details(array(
            "leads_only" => true,
            "owner_id" => $own_leads_only_user_id,
            "search_by" => $search,
            "order_by" => "id",
            "order_dir" => "DESC",
            "limit" => 15
        )), "data");

        if (!$leads) {
            return $result . "No leads found" . ($search ? " for: " . $search : "") . ".";
        }

        $lines = array();
        foreach ($leads as $lead) {
            $lines[] = "#" . $lead->id . " " . $lead->company_name
                . " | status: " . $lead->lead_status_title
                . ($lead->primary_contact ? " | contact: " . $lead->primary_contact : "")
                . ($lead->owner_name ? " | owner: " . $lead->owner_name : "")
                . " | created: " . substr((string) $lead->created_date, 0, 10);
        }

        return $result . ($search ? "Leads matching " . $search : "Latest leads") . " (max 15):\n" . implode("\n", $lines);
    }
}
