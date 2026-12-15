<?php

namespace App\Controllers;

class Updates extends Security_Controller {

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();
    }

    function index() {

        $updates_info = $this->_get_updates_info();

        $view_data['supported_until'] = null;
        $view_data['has_support'] = false;
        $view_data['license_error'] = "";

        if ($updates_info->error) {
            $view_data['license_error'] = $updates_info->error;
        } else {

            $supported_until = $this->_get_support_info();

            if ($supported_until && strlen($supported_until) == 10) {
                $view_data['supported_until'] = format_to_date($supported_until, false);

                $now = get_my_local_time();

                $diff_seconds = strtotime($supported_until) - strtotime($now);

                if ($diff_seconds > 0) {
                    $view_data['has_support'] = true;
                }
            }
        }

        $view_data['installable_updates'] = $updates_info->installable_updates;
        $view_data['downloadable_updates'] = $updates_info->downloadable_updates;
        $view_data['current_version'] = $updates_info->current_version;

        $view_data['current_version'] = $updates_info->current_version;

        $item_purchase_code = get_setting("item_purchase_code");
        if ($item_purchase_code) {
            $view_data['last4_digits_of_purchase_code'] = substr($item_purchase_code, -4);
        }

        $view_data['installation_disabled'] = get_setting("disable_installation") ? true : false;

        return $this->template->rander("updates/index", $view_data);
    }

    private function _curl_get_contents($url, $download = false) {
        $ch = curl_init();
        $file_name = "";
        $file_data = "";

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPGET, TRUE);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/4.0 (compatible; MSIE 5.01; Windows NT 5.0)");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-type: text/plain'));

        if ($download) {

            // Extract filename from headers
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $header) use (&$file_name) {
                if (preg_match('/^Content-Disposition:.*filename="([^"]+)"/i', $header, $matches)) {
                    $file_name = $matches[1];
                }
                return strlen($header);
            });

            // Stream each chunk 
            curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use (&$file_data) {
                $file_data .= $chunk;  // append chunk 
                return strlen($chunk);
            });
        } else {

            curl_setopt($ch, CURLOPT_HEADER, 0);
        }

        $data = curl_exec($ch);

        if ($download) {
            $data = array("data" => $file_data, "file_name" => $file_name);
        }

        return $data;
    }

    private function _get_release_contents($url, $download = false) {
        $curl_data = $this->_curl_get_contents($url, $download);

        //try with file_get_contents 
        if (!$curl_data) {
            try {
                $curl_data = file_get_contents($url);
            } catch (\Exception $e) {
                log_message("error", $e->getMessage());
                $curl_data = null;
            }
        }

        return $curl_data;
    }

    private function _get_support_info() {

        $url = $this->_get_verification_url("update", 1);

        return $this->_get_release_contents($url);
    }

    private function _get_updates_info() {

        ini_set('max_execution_time', 180);

        $current_version = get_setting("app_version");

        $url = $this->_get_verification_url("update");

        $local_updates_dir = get_setting("updates_path");

        $error = "";
        $next_installable_version = "";
        $none_installed_versions = array();
        $installable_updates = array();
        $downloadable_updates = array();


        $disable_installation = get_setting("disable_installation");
        if ($disable_installation) {

            $error = "You've disabled the license for this site.";
        } else {

            //check updates
            $releases = $this->_get_release_contents($url);

            if ($releases) {

                //explode the string to get the released versions
                $releases = array_filter(explode("<br />", $releases));

                if (isset($releases[0]) && $releases[0] === "verification_failed") {
                    $error = "Sorry, we are unable to verify your license.";
                } else {
                    //check none installed version

                    foreach ($releases as $version) {
                        //compare current version with updates
                        if (version_compare($version, $current_version) > 0) {
                            if (!$next_installable_version) {
                                $next_installable_version = $version;
                            }
                            $none_installed_versions[] = $version;
                        }
                    }

                    //now we have a list of all none installed version
                    //check the local file if the updates are already downloaded
                    foreach ($none_installed_versions as $version) {

                        // Look for any .zip file that starts with the version number
                        $matching_files = glob($local_updates_dir . $version . '*.zip');
                        if (!empty($matching_files)) {
                            $installable_updates[] = $version;
                        } else {
                            $downloadable_updates[] = $version;
                        }
                    }
                }
            } else {
                $error = "Sorry, we are unable to verify your license.";
            }
        }

        $info = new \stdClass();
        $info->current_version = $current_version;
        $info->error = $error;
        $info->none_installed_versions = $none_installed_versions;
        $info->installable_updates = $installable_updates;
        $info->downloadable_updates = $downloadable_updates;
        $info->next_installable_version = $next_installable_version;
        return $info;
    }

    function download_updates($version = "") {

        $local_updates_dir = get_setting("updates_path");

        // Look for any .zip file that starts with the version number
        $matching_files = glob($local_updates_dir . $version . '*.zip');
        if (!empty($matching_files)) {

            echo json_encode(array("success" => true, 'message' => "File already exists"));
        } else {

            ini_set('max_execution_time', 300); //300 seconds 

            $download_url = $this->_get_verification_url("download", 0, $version);

            //get updates from remote
            $new_update = $this->_get_release_contents($download_url, true);

            $data = get_array_value($new_update, 'data');
            $file_name = get_array_value($new_update, 'file_name');
            if (!($new_update && $data && $file_name)) {
                echo json_encode(array("success" => false, 'message' => "Sorry, Version - $version download has been failed!"));
                exit();
            }

            $update_zip = $local_updates_dir . $file_name;

            //crate updates folder if required
            if (!is_dir($local_updates_dir)) {
                if (!@mkdir($local_updates_dir)) {
                    echo json_encode(array("success" => false, 'message' => "Permission denied: $local_updates_dir directory is not writeable! Please set the writeable permission to the directory"));
                    exit();
                }
            }

            if (file_put_contents($update_zip, $data)) {
                echo json_encode(array("success" => true, 'message' => "Downloaded version-" . $version));
            } else {
                echo json_encode(array("success" => false, 'message' => $version . " - Download failed!"));
            }
        }
    }

    function do_update($version = "", $file_hash = "", $acknowledged = 0) {
        ini_set('max_execution_time', 300); //300 seconds 
        if (!$version || !$file_hash) {
            echo json_encode(array("success" => false, 'message' => app_lang("something_went_wrong")));
            exit();
        }

        //check the sequential updates
        $updates_info = $this->_get_updates_info();
        if ($updates_info->next_installable_version != $version) {
            echo json_encode(array("success" => false, 'message' => "Please install the version - $updates_info->next_installable_version first!"));
            exit();
        }


        $local_updates_dir = get_setting("updates_path");

        if (!class_exists('ZipArchive')) {
            echo json_encode(array("success" => false, 'message' => "Please install the ZipArchive php extension in your server."));
            exit();
        }

        $zip = new \ZipArchive;
        $update_file = $local_updates_dir . $version . "-" . $file_hash . '.zip';
        $zip->open($update_file);

        $executeable_file = "";

        $env_checker_file = "env_checker.php";
        $removeable_env_checker_file_path = "";
        if ($zip->locateName($env_checker_file) !== false) {
            file_put_contents($env_checker_file, $zip->getFromName($env_checker_file));
            $removeable_env_checker_file_path = $env_checker_file;
            $check_result = include($env_checker_file);
            if (get_array_value($check_result, "response_type") == "success") {
                //can update...
            } else if ($acknowledged != "1" && get_array_value($check_result, "response_type") == "acknowledgement_required") {
                unlink($removeable_env_checker_file_path); //remove the env checker file
                echo json_encode(array("response_type" => "acknowledgement_required", 'message' => get_array_value($check_result, "message")));
                exit();
            } else if (get_array_value($check_result, "response_type") == "error") {
                unlink($removeable_env_checker_file_path); //remove the env checker file
                echo json_encode(array("response_type" => "error", 'message' => get_array_value($check_result, "message")));
                exit();
            }
        }


        for ($i = 0; $i < $zip->numFiles; $i++) {
            $file_info_array = $zip->statIndex($i);
            $file_name = get_array_value($file_info_array, "name");
            $dir = dirname($file_name);

            if (substr($file_name, -1, 1) == '/') {
                continue;
            }

            //create new directory if it's not exists
            if (!is_dir('./' . $dir)) {
                mkdir('./' . $dir, 0755, true);
            }

            //overwrite the existing file
            if (!is_dir('./' . $file_name)) {
                $contents = $zip->getFromIndex($i);
                //execute command if required
                if ($file_name == 'execute.php') {
                    $executeable_file = $file_name;
                }
                file_put_contents($file_name, $contents);
            }
        }

        $zip->close();

        //has an executeable file. run it.
        if ($executeable_file) {
            include($executeable_file);
            unlink($executeable_file); //delete the file for security purpose and it's not required to keep in root directory
        }

        if ($removeable_env_checker_file_path) {
            unlink($removeable_env_checker_file_path); //remove the env checker file
        }

        //remove the zip
        if (is_file($update_file)) {
            unlink($update_file);
        }

        echo json_encode(array("response_type" => "success", 'message' => "Version - $version installed successfully!"));
    }

    function systeminfo() {
        phpinfo();
    }

    private function _get_verification_url($type = "", $details = 0, $version = "") {
        $item_purchase_code = get_setting("item_purchase_code");
        $app_update_url = get_setting("app_update_url");

        if (!$version) {
            $version = get_setting("app_version");
        }

        $item_purchase_code = urlencode(trim($item_purchase_code));
        $url = $app_update_url . "?api_version=2&type=$type&code=" . $item_purchase_code . "&domain=" . $_SERVER['HTTP_HOST'] . "&version=" . $version;
        if ($details) {
            $url .= "&details=1";
        }

        if ($type === "disable_installation") {
            $url .= "&app_verification_key=" . get_setting("app_verification_key");
        }

        return $url;
    }

    function verify() {
        $url = $this->_get_verification_url("install");
        $verification = $this->_get_release_contents($url);

        if (!$verification || strpos($verification, 'verified') !== 0) {
            $this->session->setFlashdata("error_message", "Sorry, we are unable to verify your license.");
            app_redirect("Updates");
        }

        $app_verification_key = substr($verification, 8);
        $this->Settings_model->save_setting("app_verification_key", $app_verification_key);
        $this->Settings_model->save_setting("disable_installation", "");

        app_redirect("Updates");
    }

    function disable_installation() {
        $url = $this->_get_verification_url("disable_installation");
        $disabled = $this->_get_release_contents($url);

        if ($disabled == "disabled") {
            $this->Settings_model->save_setting("app_verification_key", "");
            $this->Settings_model->save_setting("disable_installation", "1");

            echo json_encode(array("success" => true));
        } else {
            echo json_encode(array("success" => false, 'message' => "License switch limit reached. Please contact Support or buy a new license to continue."));
        }
    }

    function enable_installation() {
        $url = $this->_get_verification_url("enable_installation");
        $verification = $this->_get_release_contents($url);

        if (!$verification || strpos($verification, 'verified') !== 0) {
            echo json_encode(array("success" => false, 'message' => "We’re unable to verify your license. Please make sure this purchase code is not being used on another site."));
            exit();
        }

        $app_verification_key = substr($verification, 8);
        $this->Settings_model->save_setting("app_verification_key", $app_verification_key);
        $this->Settings_model->save_setting("disable_installation", "0");

        echo json_encode(array("success" => true));
    }

    //error log files of writable/logs (log-YYYY-MM-DD.log or .php), newest first
    private function _get_error_log_files() {
        $log_dir = realpath(WRITEPATH . "logs");
        $files = array();

        if (!$log_dir || !is_dir($log_dir)) {
            return $files;
        }

        foreach (scandir($log_dir) as $file_name) {
            if ($this->_is_valid_error_log_file_name($file_name) && is_file($log_dir . DIRECTORY_SEPARATOR . $file_name)) {
                $files[] = $file_name;
            }
        }

        rsort($files);
        return $files;
    }

    private function _is_valid_error_log_file_name($file_name = "") {
        return is_string($file_name) && preg_match('/^log-\d{4}-\d{2}-\d{2}\.(log|php)$/', $file_name) === 1;
    }

    function show_error_logs() {
        helper("app_files");
        $log_dir = WRITEPATH . "logs" . DIRECTORY_SEPARATOR;

        $rows = "";
        foreach ($this->_get_error_log_files() as $file_name) {
            $path = $log_dir . $file_name;
            $rows .= "<tr>"
                    . "<td><a href='" . esc(get_uri("updates/download_error_logs/" . $file_name), "attr") . "'>" . esc($file_name) . "</a></td>"
                    . "<td>" . esc(convert_file_size(filesize($path))) . "</td>"
                    . "<td>" . esc(format_to_datetime(gmdate("Y-m-d H:i:s", filemtime($path)))) . "</td>"
                    . "<td><form method='post' action='" . esc(get_uri("updates/delete_error_log"), "attr") . "' onsubmit='return confirm(" . esc(json_encode(trim(app_lang("delete_confirmation_message"))), "attr") . ");'>"
                    . csrf_field()
                    . "<input type='hidden' name='file_name' value='" . esc($file_name, "attr") . "'>"
                    . "<button type='submit'>" . esc(app_lang("delete")) . "</button>"
                    . "</form></td>"
                    . "</tr>";
        }

        if (!$rows) {
            $rows = "<tr><td colspan='4'>" . esc(app_lang("no_record_found")) . "</td></tr>";
        }

        $this->response->setHeader("X-Robots-Tag", "noindex, nofollow");
        $this->response->setHeader("Cache-Control", "no-store");

        return "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='robots' content='noindex, nofollow'><title>Error logs</title>"
                . "<style>body{font-family:sans-serif;padding:16px}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:6px 12px;text-align:left}</style>"
                . "</head><body><table><tr><th>File</th><th>Size</th><th>Modified</th><th>Action</th></tr>" . $rows . "</table></body></html>";
    }

    function delete_error_log() {
        if ($this->request->getMethod() !== "POST") {
            show_404();
        }

        //only known log file names, no paths
        $file_name = (string) $this->request->getPost("file_name");
        if (!$this->_is_valid_error_log_file_name($file_name) || !in_array($file_name, $this->_get_error_log_files(), true)) {
            show_404();
        }

        $log_dir = realpath(WRITEPATH . "logs");
        $path = realpath($log_dir . DIRECTORY_SEPARATOR . $file_name);
        if ($path && dirname($path) === $log_dir && is_file($path)) {
            @unlink($path);
        }

        app_redirect("updates/show_error_logs");
    }

    function download_error_logs($file_name = "") {
        //only known log file names, no paths
        if (!$this->_is_valid_error_log_file_name($file_name) || !in_array($file_name, $this->_get_error_log_files(), true)) {
            show_404();
        }

        $log_dir = realpath(WRITEPATH . "logs");
        $path = realpath($log_dir . DIRECTORY_SEPARATOR . $file_name);
        if (!$path || dirname($path) !== $log_dir || !is_file($path) || !is_readable($path)) {
            show_404();
        }

        //.php logs start with a php guard, always serve as plain text .log
        $download_name = preg_replace('/\.php$/', '.log', $file_name);

        return $this->response->download($path, null)
                        ->setFileName($download_name)
                        ->setContentType("text/plain")
                        ->setHeader("Cache-Control", "no-store")
                        ->setHeader("X-Content-Type-Options", "nosniff");
    }
}

/* End of file Updates.php */
/* Location: ./app/controllers/Updates.php */