<?php

namespace App\Libraries;

use Psr\Http\Message\RequestInterface;
use Google\Http\MediaFileUpload;
use GuzzleHttp\Psr7\Request;

class Google {

    private $Settings_model;

    public function __construct() {
        $this->Settings_model = model("App\Models\Settings_model");

        //load resources
        require_once(APPPATH . "ThirdParty/Google/2-18-3/autoload.php");
    }

    //authorize connection
    public function authorize() {
        $client = $this->_get_client_credentials();
        $this->_check_access_token($client, true);
    }

    //check access token
    private function _check_access_token($client, $redirect_to_settings = false) {
        //load previously authorized token from database, if it exists.
        $accessToken = get_setting("google_drive_oauth_access_token");
        if (get_setting("google_drive_authorized") && $accessToken && !$redirect_to_settings) {
            $accessToken = decode_id($accessToken, "google_drive_oauth_access_token");
            $client->setAccessToken(json_decode($accessToken, true));
        }

        // If there is no previous token or it's expired.
        if ($client->isAccessTokenExpired()) {
            // Refresh the token if possible, else fetch a new one.
            if ($client->getRefreshToken()) {
                $new_access_token = $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                if (get_array_value($new_access_token, "access_token")) {
                    //save the refreshed token, otherwise every request (like parallel uploads) has to refresh it again
                    $this->_save_setting("google_drive_oauth_access_token", encode_id(json_encode($client->getAccessToken()), "google_drive_oauth_access_token"));
                } else {
                    log_message('error', 'Google Drive: Can not refresh the access token. ' . json_encode($new_access_token));
                }

                if ($redirect_to_settings) {
                    app_redirect("settings/integration/google_drive");
                }
            } else {
                $authUrl = $client->createAuthUrl();
                app_redirect($authUrl, true);
            }
        } else {
            if ($redirect_to_settings) {
                app_redirect("settings/integration/google_drive");
            }
        }
    }

    //fetch access token with auth code and save to database
    public function save_access_token($auth_code) {
        $client = $this->_get_client_credentials();

        // Exchange authorization code for an access token.
        $accessToken = $client->fetchAccessTokenWithAuthCode($auth_code);

        $error = get_array_value($accessToken, "error");

        if ($error)
            die($error);


        $client->setAccessToken($accessToken);

        // Save the token to database
        $new_access_token = json_encode($client->getAccessToken());

        if ($new_access_token) {
            $new_access_token = encode_id($new_access_token, "google_drive_oauth_access_token");
            $this->_save_setting("google_drive_oauth_access_token", $new_access_token);

            //got the valid access token. store to setting that it's authorized
            $this->_save_setting("google_drive_authorized", "1");
        }

        // create parent folder
        // check if parent folder id exists in database
        $existing_parent_folder_id = get_setting("google_drive_parent_folder_id");
        if ($existing_parent_folder_id) {
            $service = $this->_get_drive_service();
            if ($this->_does_folder_exist($service, $existing_parent_folder_id)) {
                // parent folder exists in drive, do nothing
                return;
            }
        }

        // either parent folder id doesn't exist in database or it doesn't exist in drive
        $this->_create_folder(get_setting('app_title'), "parent");
    }

    private function _does_folder_exist($service, $folder_id) {
        try {

            $file = $service->files->get($folder_id, array(
                'fields' => 'id, name, mimeType, parents'
            ));

            if ($file->getMimeType() === 'application/vnd.google-apps.folder') {
                return true;
            }
        } catch (\Google_Service_Exception $e) {
            // Handle API error
            if ($e->getCode() == 404) {
                return false; // Folder does not exist.
            } else {
                log_message('error', 'Google API Error: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            log_message('error', 'Google Error: ' . $e->getMessage());
        }
        return null;
    }

    //save all the folders and temporary files ID into database as serialized data
    private function _save_id($name = "", $id = "", $type = "folder", $path_type = "node") {
        if ($path_type == "parent") {
            //save parent folder id
            //save it individually because app title might be change later
            $this->_save_setting("google_drive_parent_folder_id", $id);
        } else {
            $setting_name = ($type == "folder") ? "google_drive_folder_ids" : "google_drive_temp_file_ids";

            $lock = $this->_lock($setting_name);
            try {
                $final_ids = $this->_get_latest_ids($setting_name);
                $final_ids[$name] = $id;
                $this->_save_setting($setting_name, serialize($final_ids));
            } finally {
                $this->_unlock($lock);
            }
        }
    }

    //save setting and update the loaded settings of this request
    private function _save_setting($setting_name, $value) {
        $this->Settings_model->save_setting($setting_name, $value);
        config('Rise')->app_settings_array[$setting_name] = $value;
    }

    //the ids are stored as a serialized array in one setting.
    //files are uploaded in parallel requests and the settings are loaded once per request,
    //so always read the latest value from database before changing it, otherwise the requests overwrite each other's ids.
    private function _get_latest_ids($setting_name) {
        return $this->_unserialize_ids($this->Settings_model->get_setting($setting_name));
    }

    private function _unserialize_ids($value) {
        if (!$value) {
            return array();
        }

        $ids = @unserialize($value, array("allowed_classes" => false));
        return is_array($ids) ? $ids : array();
    }

    //get a database lock to read and write the ids setting by one request at a time
    private function _lock($setting_name) {
        try {
            $db = db_connect('default');
            $lock_name = "rise_" . md5($db->database . get_db_prefix() . $setting_name);
            $result = $db->query("SELECT GET_LOCK(" . $db->escape($lock_name) . ", 15) AS locked")->getRow();
            if ($result && $result->locked == 1) {
                return $lock_name;
            }

            log_message('error', 'Google Drive: Can not get the lock for ' . $setting_name);
        } catch (\Exception $e) {
            log_message('error', 'Google Drive: Can not get the lock. ' . $e->getMessage());
        }

        return "";
    }

    private function _unlock($lock_name) {
        if (!$lock_name) {
            return;
        }

        try {
            $db = db_connect('default');
            $db->query("SELECT RELEASE_LOCK(" . $db->escape($lock_name) . ")");
        } catch (\Exception $e) {
            log_message('error', 'Google Drive: Can not release the lock. ' . $e->getMessage());
        }
    }

    //download file 
    public function download_file($file_id = "") {
        $service = $this->_get_drive_service();
        $response = $service->files->get($file_id, array(
            'alt' => 'media'
        ));
        return $response->getBody()->getContents();
    }

    //get file content
    public function get_file_content($file_id = "") {
        try {
            $service = $this->_get_drive_service();
            $response = $service->files->get($file_id, array(
                'alt' => 'media'
            ));

            $content_type_header = $response->getHeader('Content-Type');
            $mime_type = "";
            if ($content_type_header) {
                $mime_type = $content_type_header[0];
            }
            return array("mime_type" => $mime_type, "contents" => $response->getBody()->getContents());
        } catch (\Exception $e) {
            return json_decode($e->getMessage(), true);
        }
    }

    //get service
    private function _get_drive_service() {
        $client = $this->_get_client_credentials();
        $this->_check_access_token($client);

        return new \Google_Service_Drive($client);
    }

    //get folder and temp file ID

    private function _get_saved_folder_id($path) {
        if (!$path) {
            return null;
        }

        $ids = $this->_unserialize_ids(get_setting("google_drive_folder_ids"));
        $folder_id = get_array_value($ids, $path); //path could be folder name
        if (!$folder_id) {
            //might be created by another request after loading the settings of this request
            $folder_id = get_array_value($this->_get_latest_ids("google_drive_folder_ids"), $path);
        }

        return $folder_id;
    }

    private function _get_temp_file_id($name = "") {
        $lock = $this->_lock("google_drive_temp_file_ids");
        try {
            $ids = $this->_get_latest_ids("google_drive_temp_file_ids");
            $file_id = get_array_value($ids, $name);

            //for temp file id, remove old one
            if ($file_id) {
                unset($ids[$name]);
                $this->_save_setting("google_drive_temp_file_ids", serialize($ids));
            }
        } finally {
            $this->_unlock($lock);
        }

        if (!$file_id) {
            //the id might be lost before (older versions could overwrite the ids of parallel uploads)
            //find the file in the temp folder of drive
            $file_id = $this->_find_temp_file_in_drive($name);
        }

        return $file_id;
    }

    //find the latest file with this name in the temp folder of drive
    private function _find_temp_file_in_drive($name = "") {
        $temp_folder_id = $this->_get_saved_folder_id("temp");
        if (!$name || !$temp_folder_id) {
            return null;
        }

        try {
            $service = $this->_get_drive_service();
            $escaped_name = str_replace(array("\\", "'"), array("\\\\", "\\'"), $name);
            $escaped_folder_id = str_replace(array("\\", "'"), array("\\\\", "\\'"), $temp_folder_id);

            $result = $service->files->listFiles(array(
                'q' => "name = '$escaped_name' and '$escaped_folder_id' in parents and trashed = false",
                'orderBy' => 'createdTime desc',
                'pageSize' => 1,
                'fields' => 'files(id)'
            ));

            $files = $result->getFiles();
            if ($files && count($files)) {
                return $files[0]->getId();
            }
        } catch (\Exception $e) {
            log_message('error', 'Google Drive: Can not search the temp file. ' . $e->getMessage());
        }

        return null;
    }

    private function _call_create_folder_action($service, $folder_name, $parent_folder_id = "") {
        $data = array(
            'name' => $folder_name,
            'mimeType' => 'application/vnd.google-apps.folder'
        );

        if ($parent_folder_id) {
            $data['parents'] = array($parent_folder_id);
        }

        $fileMetadata = new \Google_Service_Drive_DriveFile($data);

        return $service->files->create($fileMetadata, array(
            'uploadType' => 'multipart',
            'fields' => 'id'
        ));
    }

    //create folder
    //$missing_folder_id: the saved folder id which doesn't exist in drive anymore, create a new one instead of it
    private function _create_folder($folder_name = "", $path_type = "node", $parent_folder_id = null, $missing_folder_id = "") {
        $service = $this->_get_drive_service();

        if ($path_type == "parent" || !$parent_folder_id) {

            //create parent folder with app title
            //in future, all uploads will be into this folder
            $drive_folder = $this->_call_create_folder_action($service, $folder_name);

            if (isset($drive_folder->id)) {
                $this->_save_id($folder_name, $drive_folder->id, "folder", $path_type);
                return $drive_folder->id;
            }

            log_message('error', 'Can not create parent folder to google drive.');
            exit();
        }

        // so it's a child folder
        // check if the folder id exists in the database
        $folder_id = $this->_get_saved_folder_id($folder_name);
        if ($folder_id && $folder_id != $missing_folder_id) {
            return $folder_id;
        }

        // folder id doesn't found in the database, create it
        // lock it, so that parallel requests don't create the same folder multiple times
        $lock = $this->_lock("google_drive_folder_ids");
        try {
            $ids = $this->_get_latest_ids("google_drive_folder_ids");
            $folder_id = get_array_value($ids, $folder_name);
            if ($folder_id && $folder_id != $missing_folder_id) {
                return $folder_id; //created by another request
            }

            $drive_folder = $this->_call_create_folder_action($service, $folder_name, $parent_folder_id);
            if (isset($drive_folder->id)) {
                $ids[$folder_name] = $drive_folder->id;
                $this->_save_setting("google_drive_folder_ids", serialize($ids));
                return $drive_folder->id;
            }
        } finally {
            $this->_unlock($lock);
        }

        log_message('error', 'Can not create the folder ' . $folder_name . ' to google drive.');
        exit();
    }

    //get the parent folder id. create a new parent folder if it doesn't exist in drive anymore
    private function _get_existing_parent_folder_id($service, $parent_folder_id) {
        $parent_folder_exist = $parent_folder_id ? $this->_does_folder_exist($service, $parent_folder_id) : false;
        if ($parent_folder_exist === false) {
            return $this->_create_folder(get_setting('app_title'), "parent");
        } else if ($parent_folder_exist) {
            return $parent_folder_id;
        }
    }

    private function _get_folder_id_to_upload_files($parent_folder_id, $folder_name) {
        $folder_id = $this->_get_saved_folder_id($folder_name);
        if (!$folder_id) {
            $folder_id = $this->_create_folder($folder_name, "node", $parent_folder_id);
        }
        return $folder_id;
    }


    //upload file to temp folder
    public function upload_file($temp_file, $file_name, $folder_name = "", $file_content = "", $file_size = 0) {
        $service = $this->_get_drive_service();

        $parent_folder_id = get_setting("google_drive_parent_folder_id");
        if (!$parent_folder_id) {
            $parent_folder_id = $this->_create_folder(get_setting('app_title'), "parent");
        }

        $folder_id = $this->_get_folder_id_to_upload_files($parent_folder_id, $folder_name);

        $meta = array(
            'name' => $file_name,
            'parents' => array($folder_id)
        );

        $fileMetadata = new \Google_Service_Drive_DriveFile($meta);

        $google_drive_file_id = "";

        if ($file_content) {
            $finfo = new \finfo(FILEINFO_MIME);
            $mime_type = $finfo->buffer($file_content);

            $file = $service->files->create($fileMetadata, array(
                'data' => $file_content,
                'mimeType' => $mime_type,
                'uploadType' => 'multipart',
                'fields' => 'id'
            ));

            $google_drive_file_id = $file->id;
        } else {
            $google_drive_file_id = $this->_upload_file_chunk_wise($temp_file, $meta, $file_size);

            if ($google_drive_file_id == "folder_does_not_exist") {
                //can't upload file since the parent folder does not exist.
                if ($this->_does_folder_exist($service, $folder_id) === false) {
                    //check if the root folder exist or not. 
                    $new_parent_folder_id = $this->_get_existing_parent_folder_id($service, $parent_folder_id);

                    if ($new_parent_folder_id) {
                        $new_folder_id = $this->_create_folder($folder_name, "node", $new_parent_folder_id, $folder_id);

                        //try once again with the new folder. don't retry more to avoid infinite loop
                        if ($new_folder_id && $new_folder_id != $folder_id) {
                            $meta['parents'] = array($new_folder_id);
                            $google_drive_file_id = $this->_upload_file_chunk_wise($temp_file, $meta, $file_size);
                        }
                    }
                }
            }
        }

        if (!$google_drive_file_id || $google_drive_file_id == "folder_does_not_exist") {
            log_message('error', 'Google Drive: Can not upload the file ' . $file_name);
            return false;
        }

        $this->_make_file_as_public($service, $google_drive_file_id);

        //save id's for temp files
        if ($folder_name == "temp") {
            $this->_save_id($file_name, $google_drive_file_id, "file");
        }

        return array("file_name" => $file_name, "file_id" => $google_drive_file_id, "service_type" => "google");
    }

    private function _upload_file_chunk_wise($temp_file, $meta, $file_size = 0) {
        try {

            if (!function_exists('mime_content_type')) {
                log_message('error', '_upload_file_chunk_wise:  The function mime_content_type() is not available. Please enable the fileinfo php extension on your server.');
                exit();
            }

            $mime_type = mime_content_type($temp_file);
            $client = $this->_get_client_credentials();
            $this->_check_access_token($client);

            $request_body = $meta;
            $request_body["mimeType"] = $mime_type;

            $access_token = get_array_value($client->getAccessToken(), "access_token");

            //Note: 
            //The suggested url by google drive documentaion is https://www.googleapis.com/upload/drive/v3/files?uploadType=media. 
            //https://developers.google.com/drive/api/guides/manage-uploads
            //But there might be any bug in the MediaFileUpload. So, use the following url: 
            //https://www.googleapis.com/drive/v3/files?uploadType=resumable

            $request = new Request(
                'POST',
                'https://www.googleapis.com/drive/v3/files?uploadType=resumable',
                array(
                    "Authorization" => 'Bearer ' . $access_token,
                    "Content-Type" => "application/json"
                ),
                json_encode($request_body)
            );

            $chunk_size = 1024 * 1024 * 3; // 3MB

            $media_file = new MediaFileUpload(
                $client,
                $request,
                "application/json",
                json_encode($request_body),
                true,
                $chunk_size
            );

            if (is_file($temp_file)) {
                $file_size = filesize($temp_file); //the posted size could be wrong
            }

            $media_file->setFileSize($file_size);

            $temp_file_content = fopen($temp_file, 'r');
            if (!$temp_file_content) {
                log_message('error', 'Google Drive: Can not read the file to upload.');
                return null;
            }

            $upload_response = false;
            while (!feof($temp_file_content)) {

                $chunk = fread($temp_file_content, $chunk_size);
                if ($chunk === "" || $chunk === false) {
                    break;
                }

                $upload_response = $media_file->nextChunk($chunk);
            }

            fclose($temp_file_content);

            // The upload is complete.
            // the response of the last chunk contains the file id
            if ($upload_response && is_object($upload_response) && method_exists($upload_response, "getBody")) {
                $response_data = json_decode((string) $upload_response->getBody());
                if ($response_data && isset($response_data->id) && $response_data->id) {
                    return $response_data->id;
                }
            }

            //find the file id

            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, $media_file->getResumeUri());
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, "file=1"); //could be any data. 

            $headers = array(
                "Authorization: Bearer $access_token",
                "Content-Type: application/x-www-form-urlencoded",
                "Content-Length: 6" //google drive api requires a content lenght for post request
            );
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

            $result = curl_exec($curl);

            if ($result) {
                $result = json_decode($result);
                if ($result && isset($result->id) && $result->id) {
                    return $result->id;
                }

                log_message('error', 'Google Drive: Can not find the uploaded file id.');
            }
        } catch (\Google_Service_Exception $e) {
            if ($e->getCode() == 404) {
                log_message('error', 'Can not upload file to google drive. Folder does not exist.');
                return "folder_does_not_exist";
            } else {
                log_message('error', 'Google API Error: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            log_message('error', 'Google file uploading error: ' . $e->getMessage());
        }
        return null;
    }


    //make drive file as public
    private function _make_file_as_public($service, $file_id = "") {
        $permission = new \Google_Service_Drive_Permission(array(
            'type' => 'anyone',
            'role' => 'reader'
        ));

        try {
            $service->permissions->create($file_id, $permission);
        } catch (\Exception $e) {
            //some google workspace accounts don't allow public sharing. the file is uploaded, keep it.
            log_message('error', 'Google Drive: Can not make the file public. ' . $e->getMessage());
        }
    }

    //move temp files to permanent directory 
    public function move_temp_file($file_name, $new_filename, $folder_name) {
        $service = $this->_get_drive_service();

        $fileId = $this->_get_temp_file_id($file_name);
        if (!$fileId) {
            //don't stop the whole request, the callers skip this file
            log_message('error', 'Google Drive: Temp file not found. ' . $file_name);
            return false;
        }

        $parent_folder_id = get_setting("google_drive_parent_folder_id");

        $folder_id = $this->_get_folder_id_to_upload_files($parent_folder_id, $folder_name);

        $emptyFileMetadata = new \Google_Service_Drive_DriveFile();

        // Retrieve the existing parents to remove
        try {
            $file = $service->files->get($fileId, array('fields' => 'parents'));
            $previousParents = $file->parents ? join(',', $file->parents) : "";
        } catch (\Exception $e) {
            log_message('error', 'Google Drive: Temp file not found. ' . $file_name . ' ' . $e->getMessage());
            return false;
        }

        try {
            // Move the file to the new folder
            $file = $service->files->update($fileId, $emptyFileMetadata, array(
                'addParents' => $folder_id,
                'removeParents' => $previousParents,
                'fields' => 'id, parents'
            ));
        } catch (\Google_Service_Exception $e) {
            if ($e->getCode() == 404) {
                //the parent folder does not exist
                //recreate the parent folder and try again.
                $new_parent_folder_id = null;
                if ($this->_does_folder_exist($service, $folder_id) === false) {
                    $new_parent_folder_id = $this->_get_existing_parent_folder_id($service, $parent_folder_id);
                }

                if ($new_parent_folder_id) {
                    $folder_id = $this->_create_folder($folder_name, "node", $new_parent_folder_id, $folder_id);
                    if ($folder_id) {
                        try {
                            $service->files->update($fileId, $emptyFileMetadata, array(
                                'addParents' => $folder_id,
                                'removeParents' => $previousParents,
                                'fields' => 'id, parents'
                            ));
                        } catch (\Exception $e) {
                            //the file is still in the temp folder and accessible, continue
                            log_message('error', 'Google Drive: Can not move the file. ' . $e->getMessage());
                        }
                    }
                }
            } else {
                log_message('error', 'Google API Error: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            log_message('error', 'Google file uploading error: ' . $e->getMessage());
        }

        //rename file with new name
        try {
            $this->_rename_file($service, $fileId, $new_filename);
        } catch (\Exception $e) {
            log_message('error', 'Google Drive: Can not rename the file. ' . $e->getMessage());
        }

        return array("file_name" => $new_filename, "file_id" => $fileId, "service_type" => "google");
    }

    //rename file
    private function _rename_file($service, $file_id, $new_filename) {
        $file = new \Google_Service_Drive_DriveFile();
        $file->setName($new_filename);

        $service->files->update($file_id, $file, array(
            'fields' => 'name'
        ));
    }

    //delete file
    public function delete_file($file_id) {
        $service = $this->_get_drive_service();
        $service->files->delete($file_id);
    }

    //get client credentials
    private function _get_client_credentials() {
        $url = get_uri("google_api/save_access_token");

        $client = new \Google_Client();
        $client->setApplicationName(get_setting('app_title'));
        $client->setRedirectUri($url);
        $client->setClientId(get_setting('google_drive_client_id'));
        $client->setClientSecret(decode_id(get_setting('google_drive_client_secret'), "google_drive_client_secret"));
        $client->setScopes(\Google_Service_Drive::DRIVE);
        $client->setAccessType("offline");
        $client->setPrompt('select_account consent');

        return $client;
    }
}
