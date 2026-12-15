<?php

/*
 * This controller load all the related things to run this app.
 * Extend this controller to load prerequisites only.
 */

namespace App\Controllers;

use App\Libraries\Template;
use CodeIgniter\Controller;

class App_Controller extends Controller {

    protected $template;
    private static $serving_landing_page = false;
    public $session;
    public $form_validation;
    public $parser;
    //creation of dynamic property is deprecated in php 8.2
    public $Settings_model;
    public $Users_model;
    public $Team_model;
    public $Attendance_model;
    public $Leave_types_model;
    public $Leave_applications_model;
    public $Events_model;
    public $Announcements_model;
    public $Messages_model;
    public $Clients_model;
    public $Projects_model;
    public $Milestones_model;
    public $Task_status_model;
    public $Tasks_model;
    public $Project_comments_model;
    public $Activity_logs_model;
    public $Project_files_model;
    public $Notes_model;
    public $Project_members_model;
    public $Ticket_types_model;
    public $Tickets_model;
    public $Ticket_comments_model;
    public $Items_model;
    public $Invoices_model;
    public $Invoice_items_model;
    public $Invoice_payments_model;
    public $Payment_methods_model;
    public $Email_templates_model;
    public $Roles_model;
    public $Posts_model;
    public $Timesheets_model;
    public $Expenses_model;
    public $Expense_categories_model;
    public $Taxes_model;
    public $Social_links_model;
    public $Notification_settings_model;
    public $Notifications_model;
    public $Custom_fields_model;
    public $Estimate_forms_model;
    public $Estimate_requests_model;
    public $Custom_field_values_model;
    public $Estimates_model;
    public $Estimate_items_model;
    public $General_files_model;
    public $Todo_model;
    public $Client_groups_model;
    public $Dashboards_model;
    public $Lead_status_model;
    public $Lead_source_model;
    public $Order_items_model;
    public $Orders_model;
    public $Order_status_model;
    public $Labels_model;
    public $Verification_model;
    public $Item_categories_model;
    public $Contracts_model;
    public $Contract_items_model;
    public $Estimate_comments_model;
    public $Proposals_model;
    public $Proposal_items_model;
    public $Checklist_template_model;
    public $Checklist_groups_model;
    public $Project_status_model;
    public $Subscriptions_model;
    public $Subscription_items_model;
    public $Event_tracker_model;
    public $Proposal_comments_model;
    public $Reminder_settings_model;
    public $Reminder_logs_model;

    public function __construct() {
        //main template to make frame of this app
        $this->template = new Template();

        //load helpers
        helper(array('url', 'file', 'form', 'language', 'general', 'date_time', 'app_files', 'widget', 'activity_logs', 'currency', 'reports'));

        //models
        $models_array = $this->get_models_array();
        foreach ($models_array as $model) {
            $this->$model = model("App\Models\\" . $model);
        }

        $login_user_id = $this->Users_model->login_user_id();

        //assign settings from database
        $settings = $this->Settings_model->get_all_required_settings($login_user_id)->getResult();
        foreach ($settings as $setting) {
            config('Rise')->app_settings_array[$setting->setting_name] = $setting->setting_value;
        }

        $users = $this->Users_model->get_one($login_user_id);

        //assign language
        $language = isset($users->language) && $users->language ? $users->language : get_setting("language");
        service('request')->setLocale($language);

        $this->session = \Config\Services::session();
        $this->form_validation = \Config\Services::validation();
        $this->parser = \Config\Services::parser();

        $this->_handle_landing_page();
    }

    //show the landing page on the root domain (no redirect, so the address bar keeps only the domain)
    private function _handle_landing_page() {
        if (self::$serving_landing_page) {
            return; //this is the landing page controller which is being loaded for the root url
        }

        $landing_page = trim((string) get_setting("landing_page"));
        if (!$landing_page) {
            return;
        }

        //full urls (or urls with query strings) can't be served from here, redirect to them
        $is_internal_path = !preg_match('/^[a-z][a-z0-9+.-]*:|^\/\/|[?#]/i', $landing_page);
        $landing_path = trim($landing_page, "/");

        if ($this->_is_current_url_same_as_base_url()) {
            if (!$is_internal_path || !$landing_path) {
                app_redirect($landing_page, !$is_internal_path);
            }

            $this->_serve_landing_page($landing_path);
        }
    }

    private function _serve_landing_page($landing_path) {
        $request = service('request');
        $response = service('response');

        try {
            $router = new \CodeIgniter\Router\Router(service('routes'), $request);
            $controller_name = $router->handle($landing_path);
            $method = $router->methodName();
        } catch (\Throwable $ex) {
            log_message("error", "Landing page route not found: " . $landing_path);
            app_redirect($landing_path); //keep the old behavior
        }

        self::$serving_landing_page = true;

        //inside the app, act as the landing page url (page title, active menu, page class etc.)
        $uri = $request->getUri();
        if ($uri instanceof \CodeIgniter\HTTP\SiteURI) {
            $uri->setPath($landing_path);
        }
        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest) {
            //request->getPath() has no public setter
            \Closure::bind(function ($path) {
                $this->path = $path;
            }, $request, \CodeIgniter\HTTP\IncomingRequest::class)($landing_path);
        }
        \Config\Services::injectMock('router', $router);

        ob_start();
        if ($controller_name instanceof \Closure) {
            $result = $controller_name(...$router->params());
        } else {
            $has_remap = class_exists($controller_name) && method_exists($controller_name, "_remap");
            if (!class_exists($controller_name) || (!$has_remap && !is_callable(array($controller_name, $method)) && !method_exists($controller_name, $method))) {
                ob_end_clean();
                log_message("error", "Landing page controller not found: " . $landing_path);
                app_redirect($landing_path);
            }

            //same way as CodeIgniter runs a controller
            $controller = new $controller_name();
            $controller->initController($request, $response, service('logger'));
            if ($has_remap) {
                $result = $controller->_remap($method, ...$router->params());
            } else {
                $result = $controller->$method(...$router->params());
            }
        }
        $output = ob_get_clean();

        if ($result instanceof \CodeIgniter\HTTP\ResponseInterface) {
            $response = $result;
            if ($output) {
                $response->setBody($output . $response->getBody());
            }
        } else {
            $response->setBody($output . (is_string($result) ? $result : ""));
        }

        $response->send();
        exit;
    }

    private function _is_current_url_same_as_base_url() {
        // the base_url() will always give the ..site.com/
        // but the current_url() will give ..site.com/index.php if there has config in App.php -> $indexPage = 'index.php' and ..site.com/ if nothing in $indexPage
        // so remove index.php/ from the current url and compare with base url
        $clean_current_url = str_replace('index.php/', '', current_url());
        return $clean_current_url == base_url();
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger) {
        parent::initController($request, $response, $logger); //don't edit this line
    }

    private function get_models_array() {
        return array(
            'Settings_model',
            'Users_model',
            'Team_model',
            'Attendance_model',
            'Leave_types_model',
            'Leave_applications_model',
            'Events_model',
            'Announcements_model',
            'Messages_model',
            'Clients_model',
            'Projects_model',
            'Milestones_model',
            'Task_status_model',
            'Tasks_model',
            'Project_comments_model',
            'Activity_logs_model',
            'Project_files_model',
            'Notes_model',
            'Project_members_model',
            'Ticket_types_model',
            'Tickets_model',
            'Ticket_comments_model',
            'Items_model',
            'Invoices_model',
            'Invoice_items_model',
            'Invoice_payments_model',
            'Payment_methods_model',
            'Email_templates_model',
            'Roles_model',
            'Posts_model',
            'Timesheets_model',
            'Expenses_model',
            'Expense_categories_model',
            'Taxes_model',
            'Social_links_model',
            'Notification_settings_model',
            'Notifications_model',
            'Custom_fields_model',
            'Estimate_forms_model',
            'Estimate_requests_model',
            'Custom_field_values_model',
            'Estimates_model',
            'Estimate_items_model',
            'General_files_model',
            'Todo_model',
            'Client_groups_model',
            'Dashboards_model',
            'Lead_status_model',
            'Lead_source_model',
            'Order_items_model',
            'Orders_model',
            'Order_status_model',
            'Labels_model',
            'Verification_model',
            'Item_categories_model',
            'Contracts_model',
            'Contract_items_model',
            'Estimate_comments_model',
            'Proposals_model',
            'Proposal_items_model',
            'Checklist_template_model',
            'Checklist_groups_model',
            'Project_status_model',
            'Subscriptions_model',
            'Subscription_items_model',
            'Proposal_comments_model',
            'Event_tracker_model',
            'Reminder_settings_model',
            'Reminder_logs_model'
        );
    }

    //validate submitted data
    protected function validate_submitted_data($field_rules = array(), $return_errors = false, $json_response = true) {
        return $this->_run_validation(null, $field_rules, $return_errors, $json_response);
    }

    public function validate_data($data = array(), $field_rules = array()) {
        return $this->_run_validation($data, $field_rules);
    }

    private function _run_validation($data = null,  $field_rules = array(), $return_errors = false, $json_response = true) {
        $final_rules = array();

        foreach ($field_rules as $field => $rule) {
            if (strpos($rule, 'required') !== false) {
                //this is required field
            } else {
                //so, this field isn't required, add permit_empty rule
                $rule .= "|permit_empty";
            }

            $final_rules[$field] = $rule;
        }

        if (!$final_rules) {
            //no fields to validate in this context, so nothing to validate
            return true;
        }

        if ($data && is_array($data) && count($data)) {
            $success = $this->validateData($data, $final_rules);
        } else {
            $success = $this->validate($final_rules);
        }

        if (!$success) {
            if (ENVIRONMENT === 'production') {
                $message = app_lang('something_went_wrong');
            } else {
                $message = $this->validator->getErrors();
            }

            if ($return_errors) {
                return $message;
            }
            if ($json_response) {
                echo json_encode(array("success" => false, 'message' => json_encode($message)));
            } else {
                echo view("errors/html/error_general", array("heading" => "404 Bad Request", "message" => app_lang("re_captcha_error-bad-request")));
            }
            exit();
        }

        return true;
    }

    /**
     * download files. If there is one file then don't archive the file otherwise archive the files.
     * 
     * @param string $directory_path
     * @param string $serialized_file_data 
     * @return download files
     */
    protected function download_app_files($directory_path, $serialized_file_data) {
        $file_exists = false;
        if ($serialized_file_data) {
            $files = unserialize($serialized_file_data);
            $total_files = count($files);

            //for only one file we'll download the file without archiving
            if ($total_files === 1) {
                helper('download');
            } else {
                // Check if ZipArchive is available when multiple files are being downloaded
                if (!class_exists('ZipArchive')) {
                    echo json_encode(array("success" => false, 'message' => "Please install the ZipArchive package in your server."));
                    exit();
                }
            }

            $file_path = get_local_file_path($directory_path);
            $zipName = tempnam(sys_get_temp_dir(), 'zip_') . '.zip'; // Temporary zip file
            $zip = new \ZipArchive();

            if ($total_files > 1 && $zip->open($zipName, \ZipArchive::CREATE) !== TRUE) {
                die(app_lang("failed_to_create_zip_file"));
            }

            foreach ($files as $file) {
                $file_name = get_array_value($file, 'file_name');
                $output_filename = remove_file_prefix($file_name);

                if (get_file_service_type($file) != "local") {
                    $file_data = get_app_file_content($file, $directory_path);

                    if (!$file_data) {
                        continue;
                    }

                    //if there exists only one file then don't archive the file otherwise archive the file
                    if ($total_files === 1) {
                        return $this->response->download($output_filename, $file_data);
                    } else {
                        $zip->addFromString($output_filename, $file_data);
                        $file_exists = true;
                    }
                } else {
                    $path = $file_path . $file_name;
                    if (is_file($path)) {

                        //if there exists only one file then don't archive the file otherwise archive the file
                        if ($total_files === 1) {
                            return $this->response->download($path, NULL)->setFileName($output_filename);
                        } else {

                            $zip->addFile($path, $output_filename);
                            $file_exists = true;
                        }
                    }
                }
            }

            if ($total_files > 1) {
                $zip->close();

                if ($file_exists) {
                    // Serve as a downloadable attachment
                    header('Content-Type: application/zip');
                    header('Content-Disposition: attachment; filename="' . app_lang('download_zip_name') . '.zip"');
                    header('Content-Length: ' . filesize($zipName));
                    readfile($zipName);

                    // Clean up the temporary zip file
                    unlink($zipName);
                } else {
                    unlink($zipName); // Clean up empty zip file
                    die(app_lang("no_such_file_or_directory_found"));
                }
            }
        }
    }

    //get currency dropdown list
    protected function _get_currency_dropdown_select2_data() {
        $currency = array(array("id" => "", "text" => "-"));
        foreach (get_international_currency_code_dropdown() as $value) {
            $currency[] = array("id" => $value, "text" => $value);
        }
        return $currency;
    }

    protected function _make_article_label_classes($type, $labels_list) {
        $label_classes = "";

        if ($labels_list) {
            $labels_array = explode(":--::--:", $labels_list);

            foreach ($labels_array as $label) {
                if (!$label) {
                    continue;
                }

                $label_parts = explode("--::--", $label);

                $label_title = get_array_value($label_parts, 1);
                $type = (($type == "knowledge_base") ? "kb" : $type);
                //used in the class attribute: drop the characters which can break it (quotes, <, >, white spaces)
                $label_class = preg_replace('/["\'<>\s]+/', '', str_replace(' ', '-', strtolower((string) $label_title)));
                if ($label_class) {
                    $label_classes .= " $type-label-" . $label_class;
                }
            }
        }

        return $label_classes;
    }

    protected function _get_post_data($name = "", $filter_type = "", $default_value = null) {
        $value = $this->request->getPost($name);

        if ($value === null) {
            return $default_value;
        }

        switch ($filter_type) {
            case 'id':
                return is_numeric($value) ? (int)$value : $default_value;

            case 'text':
                $value = strip_tags($value);
                $value = trim($value);
                return $value !== '' ? $value : $default_value;

            default:
                return $value;
        }
    }
}
