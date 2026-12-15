<?php

namespace App\Controllers;

class Updates extends Security_Controller {

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();
    }

    function index() {

        // Rise is open source: there is no license/support verification and
        // no remote update server. Only update zips placed manually in the
        // local updates directory are listed here.
        $updates_info = $this->_get_updates_info();

        $view_data['supported_until'] = null;
        $view_data['has_support'] = false;
        $view_data['license_error'] = "";

        $view_data['installable_updates'] = $updates_info->installable_updates;
        $view_data['downloadable_updates'] = $updates_info->downloadable_updates;
        $view_data['current_version'] = $updates_info->current_version;

        $view_data['current_version'] = $updates_info->current_version;

        $item_purchase_code = get_setting("item_purchase_code");
        if ($item_purchase_code) {
            $view_data['last4_digits_of_purchase_code'] = substr($item_purchase_code, -4);
        }

        // Legacy setting from the licensed era; intentionally ignored now so
        // existing installations are never blocked by it.
        $view_data['installation_disabled'] = false;

        return $this->template->rander("updates/index", $view_data);
    }

    private function _get_updates_info() {

        $current_version = get_setting("app_version");

        $local_updates_dir = get_setting("updates_path");
        if (!$local_updates_dir) {
            $local_updates_dir = './updates/';
        }

        $error = "";
        $next_installable_version = "";
        $none_installed_versions = array();
        $installable_updates = array();
        $downloadable_updates = array();

        // No remote update/license server exists anymore (open source).
        // Discover update zips already placed in the local updates directory.
        // Filenames are expected to start with the version number, optionally
        // followed by "-<hash>", e.g. "4.3.zip" or "4.3-abc12.zip".
        $matching_files = glob($local_updates_dir . '*.zip');
        if ($matching_files) {
            foreach ($matching_files as $matching_file) {
                $file_name = basename($matching_file, '.zip');
                $version = trim(explode('-', $file_name)[0]);
                if ($version && preg_match('/^\d+(\.\d+)*$/', $version) && version_compare($version, $current_version) > 0 && !in_array($version, $none_installed_versions, true)) {
                    $none_installed_versions[] = $version;
                }
            }
        }

        usort($none_installed_versions, 'version_compare');
        if (!empty($none_installed_versions)) {
            $next_installable_version = $none_installed_versions[0];
            $installable_updates = $none_installed_versions;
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
        if (!$local_updates_dir) {
            $local_updates_dir = './updates/';
        }

        // Look for any .zip file that starts with the version number
        $matching_files = $version ? glob($local_updates_dir . $version . '*.zip') : array();
        if (!empty($matching_files)) {

            echo json_encode(array("success" => true, 'message' => "File already exists"));
        } else {

            // No remote update server exists anymore (open source). Updates
            // are obtained from the Git repository and placed manually in
            // the local updates directory.
            echo json_encode(array("success" => false, 'message' => "Automatic downloads are no longer available. Please download the update from the Rise GitHub repository, place the zip file in the updates/ directory, and refresh this page."));
        }
    }

    function do_update($version = "", $file_hash = "", $acknowledged = 0) {
        ini_set('max_execution_time', 300); //300 seconds
        // $file_hash is accepted for backwards compatibility with the old
        // update UI, but the zip is now located locally by version only.
        if (!$version || !preg_match('/^[0-9A-Za-z._-]+$/', $version)) {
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
        if (!$local_updates_dir) {
            $local_updates_dir = './updates/';
        }

        if (!class_exists('ZipArchive')) {
            echo json_encode(array("success" => false, 'message' => "Please install the ZipArchive php extension in your server."));
            exit();
        }

        // Locate the local update zip by version (e.g. "4.3.zip" or
        // "4.3-abc12.zip") instead of deriving a filename from a hash.
        $matching_files = glob($local_updates_dir . $version . '*.zip');
        if (empty($matching_files)) {
            echo json_encode(array("success" => false, 'message' => "Update file for version - $version not found in the updates directory."));
            exit();
        }
        sort($matching_files);
        $update_file = $matching_files[0];

        $zip = new \ZipArchive;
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

    // Legacy endpoints kept so old links/bookmarks/cached pages keep working.
    // Rise is open source now: there is no license to verify, enable or disable,
    // and nothing in this application depends on these settings anymore.
    function verify() {
        if (!get_setting("item_purchase_code")) {
            $this->Settings_model->save_setting("item_purchase_code", "ilovedigi5");
        }
        $this->Settings_model->save_setting("app_verification_key", "");
        $this->Settings_model->save_setting("disable_installation", "");

        app_redirect("Updates");
    }

    function disable_installation() {
        echo json_encode(array("success" => false, 'message' => "Rise is now open source — there is no license to disable, and this site remains fully functional."));
    }

    function enable_installation() {
        $this->Settings_model->save_setting("app_verification_key", "");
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