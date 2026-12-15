<?php

namespace App\Controllers;

use App\Libraries\Google;
use App\Libraries\StreamResponse;

class Uploader extends App_Controller {

    function __construct() {
        parent::__construct();
    }

    function index() {
        show_404();
    }

    function upload_file() {
        upload_file_to_temp();
    }

    function upload_excel_import_file() {
        upload_file_to_temp(true);
    }

    function validate_file() {
        return validate_post_file($this->request->getPost("file_name"));
    }

    //ticket forms, php family files are allowed when the ticket setting is enabled (stored as plain text)
    function upload_ticket_file() {
        upload_file_to_temp(false, "ticket");
    }

    function validate_ticket_file() {
        return validate_post_file($this->request->getPost("file_name"), "ticket");
    }

    function validate_image_file() {
        $file_name = $this->request->getPost("file_name");
        if (!is_valid_file_to_upload($file_name)) {
            echo json_encode(array("success" => false, 'message' => app_lang('invalid_file_type')));
            exit();
        }

        if (is_image_file($file_name)) {
            echo json_encode(array("success" => true));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('please_upload_valid_image_files')));
        }
    }

    //images and the videos which browsers can play (item media)
    function validate_image_or_video_file() {
        $file_name = $this->request->getPost("file_name");
        if (!is_valid_file_to_upload($file_name)) {
            echo json_encode(array("success" => false, 'message' => app_lang('invalid_file_type') . " (" . esc((string) $file_name) . ")"));
            exit();
        }

        if (is_image_file($file_name) || \App\Libraries\Item_media::is_video_file($file_name)) {
            echo json_encode(array("success" => true));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('invalid_file_type') . " (" . esc((string) $file_name) . ")"));
        }
    }

    function stream_google_drive_file($file_id, $file_name, $sufix="full") {
        //stored code files (script_php.code.txt) are plain text, keep them viewable even if the ticket setting is turned off later
        if (!is_valid_file_to_upload($file_name) && !is_stored_code_file_name($file_name)) {
            echo json_encode(array("success" => false, 'message' => app_lang('invalid_file_type')));
            exit();
        }

        $google = new Google();
        $file_data = $google->get_file_content($file_id);
        if (is_array($file_data)) {
            if (isset($file_data["mime_type"])) {
                return $this->_download($file_name, $file_data["contents"], true);
            } else if (isset($file_data['error']['message'])) {
                echo $file_data['error']['message'];
            }
        }
    }

    private function _download(string $file_name = '', $data = '', bool $setMime = false) {
        if ($file_name === '' || $data === '') {
            return null;
        }

        $file_path = '';
        if ($data === null) {
            $file_path = $file_name;
            $file_name = explode('/', str_replace(DIRECTORY_SEPARATOR, '/', $file_name));
            $file_name = end($file_name);
        }

        $response = new StreamResponse($file_name, $setMime);

        if ($file_path !== '') {
            $response->setFilePath($file_path);
        } elseif ($data !== null) {
            $response->setBinary($data);
        }

        return $response;
    }
}
