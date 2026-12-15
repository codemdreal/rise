<?php

use App\Libraries\Google;

/*
 * Common file storage API.
 * Every stored file (uploads, profile images, logos, attachments...) must be read, shown, saved and deleted
 * through these functions instead of using getcwd(), base_url(), file_get_contents() or the Google library directly.
 * Then the storage root (ex: one folder per tenant) or the storage service can be changed in one place.
 *
 * A stored file is an array: file_name, file_id (remote id), service_type (empty = local, google, or a plugin storage name)
 * and it's saved under a relative directory, ex: get_setting("timeline_file_path").
 */

/**
 * Get the absolute local path of a stored file or directory
 *
 * @param string $relative_path ex: files/timeline_files/ or files/timeline_files/abc.png
 * @return string absolute path
 */
if (!function_exists('get_local_file_path')) {

    function get_local_file_path($relative_path = "") {
        $relative_path = (string) $relative_path;
        $root_path = rtrim(str_replace("\\", "/", getcwd()), "/") . "/";

        //already an absolute path of this app (ex: getcwd() . "/files/...")
        if ($relative_path && (starts_with(str_replace("\\", "/", $relative_path), $root_path) || preg_match('~^[a-zA-Z]:[\\\\/]~', $relative_path))) {
            return $relative_path;
        }

        $absolute_path = $root_path . ltrim($relative_path, "/");
        return app_hooks()->apply_filters('app_filter_local_file_path', $absolute_path, array("relative_path" => $relative_path));
    }
}

/**
 * Get the public url of a local stored file
 *
 * @param string $relative_path ex: files/system/notification.mp3
 * @return string url
 */
if (!function_exists('get_local_file_url')) {

    function get_local_file_url($relative_path = "") {
        $relative_path = ltrim((string) $relative_path, "/");

        //encode every part of the path, parse_url() breaks some multibyte characters (ex: … becomes %E2_%A6)
        $encoded_path = implode("/", array_map("rawurlencode", explode("/", $relative_path)));

        $url = base_url($encoded_path);
        return app_hooks()->apply_filters('app_filter_local_file_url', $url, array("relative_path" => $relative_path));
    }
}

/**
 * Replace the urls of local stored files with their file paths (ex: to embed images in pdf)
 * 
 * @param string $content html or url
 * @return string
 */
if (!function_exists('convert_local_file_urls_to_paths')) {

    function convert_local_file_urls_to_paths($content = "") {
        $content = (string) $content;
        $files_url = base_url("files");

        $content = preg_replace_callback('~' . preg_quote($files_url, '~') . '([^"\'\s<>]*)~', function ($matches) {
            return "files" . rawurldecode($matches[1]);
        }, $content);

        return app_hooks()->apply_filters('app_filter_convert_local_file_urls_to_paths', $content);
    }
}

/**
 * Get the storage service of a stored file
 *
 * @param array|object $file_info
 * @return string local/google/plugin storage name
 */
if (!function_exists('get_file_service_type')) {

    function get_file_service_type($file_info = array()) {
        if (is_object($file_info)) {
            $file_info = (array) $file_info;
        }

        $service_type = is_array($file_info) ? get_array_value($file_info, "service_type") : "";
        return $service_type ? $service_type : "local";
    }
}

/**
 * Check if a stored file is saved in google drive
 *
 * @param array|object $file_info
 * @return bool
 */
if (!function_exists('is_google_drive_file')) {

    function is_google_drive_file($file_info = array()) {
        if (is_object($file_info)) {
            $file_info = (array) $file_info;
        }

        return (get_file_service_type($file_info) == "google" && get_array_value($file_info, "file_id")) ? true : false;
    }
}

/**
 * Get the content of a stored file from any storage
 *
 * @param array|object $file_info
 * @param string $file_path relative directory of the file
 * @return string|false content
 */
if (!function_exists('get_app_file_content')) {

    function get_app_file_content($file_info = array(), $file_path = "") {
        if (is_object($file_info)) {
            $file_info = (array) $file_info;
        } else if (is_string($file_info)) {
            $file_info = array("file_name" => $file_info);
        }

        $service_type = get_file_service_type($file_info);
        $content = false;

        try {
            if ($service_type == "google") {
                $google = new Google();
                $content = $google->download_file(get_array_value($file_info, "file_id"));
            } else if ($service_type != "local") {
                $content = app_hooks()->apply_filters('app_filter_get_file_content', array(
                    "file_info" => $file_info,
                    "output_filename" => remove_file_prefix(get_array_value($file_info, "file_name"))
                ));

                if (is_array($content)) {
                    $content = false; //no storage plugin handled it
                }
            } else {
                $local_path = get_local_file_path($file_path . get_array_value($file_info, "file_name"));
                if (is_file($local_path)) {
                    $content = file_get_contents($local_path);
                }
            }
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        return $content ? $content : false;
    }
}

/**
 * Save a content as a stored file. Uses the active storage (local/google/plugin).
 *
 * @param string $file_name output file name (a unique prefix will be added)
 * @param string $content
 * @param string $target_path relative directory
 * @param string $related_to
 * @return array|false file info array
 */
if (!function_exists('save_app_file_content')) {

    function save_app_file_content($file_name, $content, $target_path, $related_to = "") {
        return move_temp_file($file_name, $target_path, $related_to, NULL, "", $content);
    }
}

/**
 * get a human readable file size format from bytes 
 * 
 * @param string $bytes
 * @return fise size
 */
if (!function_exists('convert_file_size')) {

    function convert_file_size($bytes) {
        $bytes = floatval($bytes);
        $result = 0 . " KB";
        $bytes_array = array(
            0 => array("unit" => "TB", "value" => pow(1024, 4)),
            1 => array("unit" => "GB", "value" => pow(1024, 3)),
            2 => array("unit" => "MB", "value" => pow(1024, 2)),
            3 => array("unit" => "KB", "value" => 1024),
            4 => array("unit" => "B", "value" => 1),
        );

        foreach ($bytes_array as $byte) {
            if ($bytes >= $byte["value"]) {
                $result = $bytes / $byte["value"];
                $result = strval(round($result, 2)) . " " . $byte["unit"];
                break;
            }
        }
        return $result;
    }
}


/**
 * get some predefined icons for some known file types 
 * 
 * @param string $file_name
 * @return fontawesome icon class
 */
if (!function_exists('get_file_icon')) {

    function get_file_icon($extension = "", $return_icon_name = true) {

        $extension = strtolower($extension);
        $ext_label = strtoupper(substr($extension, 0, 4));

        $groups = [

            "file-doc" => ["pdf", "doc", "docx", "xls", "xlsx", "ppt", "pptx", "txt", "rtf", "csv", "odt", "pps", "pot"],
            "file-image" => ["jpg", "jpeg", "png", "gif", "svg", "webp", "bmp", "tiff", "ico"],
            "file-audio" => ["mp3", "wav", "aac", "flac", "ogg", "m4a", "wma"],
            "file-video" => ["mp4", "mkv", "avi", "mov", "wmv", "flv", "webm", "mpg", "mpeg", "3gp"],
            "file-archive" => ["zip", "rar", "7z", "tar", "gz", "bz2", "xz", "s7z", "iso"],
            "file-code" => ["html", "css", "js", "php", "py", "java", "c", "cpp", "cs", "go", "rb", "sh"],
            "file-data" => ["sql", "db", "sqlite", "json", "xml", "yaml", "yml"],
            "file-app" => ["exe", "msi", "apk", "ipa", "app", "deb", "rpm"],
            "file-design" => ["psd", "ai", "xd", "sketch", "fig", "indd", "aep", "prproj", "blend", "cdr"],
            "file-cad" => ["dwg", "dxf", "ifc", "rvt", "rfa", "skp", "3ds", "obj", "stl", "step", "iges"]
        ];

        $icons = [
            "file-doc" => "file-text",
            "file-image" => "image",
            "file-audio" => "volume-2",
            "file-video" => "film",
            "file-code" => "code",
            "file-archive" => "archive",
            "file-data" => "database",
            "file-app" => "package",
            "file-design" => "pen-tool",
            "file-cad" => "pen-tool",
            "file-default" => "file"
        ];

        $class = "file-default";

        foreach ($groups as $group_class => $extensions) {
            if (in_array($extension, $extensions)) {
                $class = $group_class;
                break;
            }
        }

        $icon_name = $icons[$class] ?? "file";

        if ($return_icon_name) {
            return $icon_name;
        }

        $icon_html = "<div class='icon-wrapper'>
                        <span class='file-icon " . $class . "' data-ext='" . $ext_label . "'>
                            <i data-feather='file' class='mr10 float-start icon-40 bold-file-icon'></i>
                        </span>
                    </div>";

        return $icon_html;
    }
}

/**
 * check the file is a image
 * 
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_image_file')) {

    function is_image_file($file_name = "") {
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $image_files = array("jpg", "jpeg", "png", "gif", "bmp", "svg");
        return (in_array($extension, $image_files)) ? true : false;
    }
}


/**
 * check the file preview supported by google
 * 
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_google_preview_available')) {

    function is_google_preview_available($file_name = "") {
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $image_files = array("doc", "docx", "ppt", "pptx", "css", "xlsx");
        return (in_array($extension, $image_files)) ? true : false;
    }
}

/**
 * check the file format priview is available or not
 * 
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_viewable_image_file')) {

    function is_viewable_image_file($file_name = "") {
        $viewable_extansions = array(
            "jpeg",
            "jpg",
            "png",
            "gif",
            "bmp",
            "svg",
            "webp"
        );
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (in_array($file_extension, $viewable_extansions)) {
            return true;
        }
    }
}

/**
 * check the file format for video priview is available or not
 * 
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_viewable_video_file')) {

    function is_viewable_video_file($file_name = "") {
        $viewable_extansions = array(
            "mp4",
            "webm",
            "ogv",
            "mp3"
        );
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (in_array($file_extension, $viewable_extansions)) {
            return true;
        }
    }
}


/**
 * upload a file to temp folder when using dropzone autoque=true
 * 
 * @param file $_FILES
 * @return void
 */
if (!function_exists('upload_file_to_temp')) {

    function upload_file_to_temp($upload_to_local = false, $related_to = "") {
        if (!empty($_FILES)) {
            $file = get_array_value($_FILES, "file");

            if (!$file) {
                die("Invalid file");
            }

            $temp_file = get_array_value($file, "tmp_name");
            $file_name = get_array_value($file, "name");
            $file_size = get_array_value($file, "size");

            if (!is_valid_file_to_upload($file_name, $related_to)) {
                //let dropzone show the error, otherwise the file will be submitted and can't be found later
                http_response_code(400);
                die(app_lang("invalid_file_type"));
            }

            if (!$temp_file || !is_uploaded_file($temp_file)) {
                http_response_code(400);
                die(app_lang("something_went_wrong"));
            }

            //never keep a php file in the temp folder. move_temp_file() finds it by the same name
            $file_name = get_code_file_storage_name(basename(str_replace("\\", "/", (string) $file_name)));

            if (defined('PLUGIN_CUSTOM_STORAGE') && !$upload_to_local) {
                try {
                    app_hooks()->do_action('app_hook_upload_file_to_temp', array(
                        "temp_file" => $temp_file,
                        "file_name" => $file_name,
                        "file_size" => $file_size
                    ));
                } catch (\Exception $ex) {
                    log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
                }
            } else if (get_setting("enable_google_drive_api_to_upload_file") && get_setting("google_drive_authorized") && !$upload_to_local) {
                $google = new Google();
                if (!$google->upload_file($temp_file, $file_name, "temp", "", $file_size)) {
                    //let dropzone show the error, otherwise the file will be submitted and can't be found later
                    http_response_code(500);
                    die(app_lang("something_went_wrong"));
                }
            } else {
                $target_path = get_local_file_path(get_setting("temp_file_path"));
                if (!is_dir($target_path)) {
                    if (!mkdir($target_path, 0755, true)) {
                        die('Failed to create file folders.');
                    }
                }
                $target_file = $target_path . $file_name;
                if (!copy($temp_file, $target_file)) {
                    http_response_code(500);
                    die(app_lang("something_went_wrong"));
                }
            }
        }
    }
}

if (!function_exists('clean_svg_content')) {

    //remove scripts, event handlers and javascript links from svg content. Returns empty string if it's not a valid svg.
    function clean_svg_content($content = "") {
        if (!$content || !class_exists("DOMDocument")) {
            return "";
        }

        $dom = new \DOMDocument();
        $internal_errors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($content, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($internal_errors);

        if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== "svg") {
            return "";
        }

        $disallowed_tags = array("script", "foreignobject", "iframe", "embed", "object", "handler", "listener", "set", "animate");
        $xpath = new \DOMXPath($dom);
        $remove_nodes = array();
        foreach ($xpath->query("//*") as $node) {
            if (in_array(strtolower($node->localName), $disallowed_tags)) {
                $remove_nodes[] = $node;
                continue;
            }

            $remove_attributes = array();
            foreach ($node->attributes as $attribute) {
                $name = strtolower($attribute->nodeName);
                $value = strtolower(preg_replace('/\s+/', "", $attribute->nodeValue));
                if (strpos($name, "on") === 0 || (strpos($name, "href") !== false && $value && $value[0] !== "#" && strpos($value, "data:image/") !== 0) || strpos($value, "javascript:") !== false) {
                    $remove_attributes[] = $attribute->nodeName;
                }
            }

            foreach ($remove_attributes as $attribute_name) {
                $node->removeAttribute($attribute_name);
            }
        }

        foreach ($remove_nodes as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        return $dom->saveXML($dom->documentElement);
    }
}

if (!function_exists('get_valid_image_data_uri')) {

    //images cropped in the browser are posted as data uri (data:image/png;base64,...). Never accept anything else (like a server file path).
    function get_valid_image_data_uri($value = "") {
        if ($value && is_string($value) && preg_match('/^data:image\/(png|jpe?g|gif|webp);base64,/i', $value)) {
            return $value;
        }

        return "";
    }
}

/**
 * this method process 3 types of files
 * 1. direct upload
 * 2. move a uploaded file which has been uploaded in temp folder
 * 3. copy a text based image
 * 
 * @param string $file_name
 * @param string $target_path
 * @param string $source_path 
 * @param string $static_file_name 
 * @return filename
 */
if (!function_exists('move_temp_file')) {

    function move_temp_file($file_name, $target_path, $related_to = "", $source_path = NULL, $static_file_name = "", $file_content = "", $direct_upload = false, $file_size = 0, $upload_to_local = false) {
        //to make the file name unique we'll add a prefix
        //uniqid() is only the time, the random part makes the stored name (and the public url) hard to guess
        $filename_prefix = $related_to . "_" . uniqid("file") . bin2hex(random_bytes(6)) . "-";

        //if not provide any source path we'll find the default path
        $is_temp_file = !$source_path;
        if ($is_temp_file) {
            //the file name comes from the request, don't allow to point outside of the temp folder
            $file_name = basename(str_replace("\\", "/", $file_name));
        }

        //remove unsupported values from the file name
        $new_filename = $filename_prefix . preg_replace('/\s+/', '-', $file_name);

        $new_filename = str_replace("’", "-", $new_filename);
        $new_filename = str_replace("'", "-", $new_filename);
        $new_filename = str_replace("(", "-", $new_filename);
        $new_filename = str_replace(")", "-", $new_filename);
        $new_filename = str_replace(array('"', "<", ">", "`", "\\"), "-", $new_filename);

        //overwrite extisting logic and use static file name
        if ($static_file_name) {
            $new_filename = $static_file_name;
        }

        //validate file
        if (!is_valid_file_to_upload($file_name, $related_to)) {
            return false;
        }

        //code files (only allowed for tickets) are saved as plain text: script.php → script_php.code.txt
        if (!$static_file_name) {
            $new_filename = get_code_file_storage_name($new_filename);
        }
        $file_name = get_code_file_storage_name($file_name); //upload_file_to_temp() saved it with this name

        if ($is_temp_file) {
            $source_path = get_local_file_path(get_setting("temp_file_path") . $file_name);
        }

        if (!is_valid_file_to_upload($new_filename, $related_to)) {
            return false;
        }

        $files_data = array();

        if (!$upload_to_local && defined('PLUGIN_CUSTOM_STORAGE')) {
            try {
                $files_data = app_hooks()->apply_filters('app_filter_move_temp_file', array(
                    "related_to" => $related_to,
                    "file_name" => $file_name,
                    "new_filename" => $new_filename,
                    "file_content" => $file_content,
                    "source_path" => $source_path,
                    "target_path" => $target_path,
                    "direct_upload" => $direct_upload,
                ));
            } catch (\Exception $ex) {
                log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
                exit();
            }
        } else if (!$upload_to_local && get_setting("enable_google_drive_api_to_upload_file") && get_setting("google_drive_authorized")) {
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $google = new Google();
            //a posted file or image data (logos, avatars, manual uploads) is not in the drive temp folder: upload it directly
            if (!$is_temp_file || $file_name == "avatar.png" || $file_name == "site-logo." . $file_ext || $file_name == "invoice-logo.png" || $file_name == "estimate-logo.png" || $file_name == "order-logo.png" || $file_name == "favicon.png" || $related_to == "imap_ticket" || $related_to == "pasted_image" || $file_content || $direct_upload) {
                //directly upload to the main directory

                if (!$file_size && $source_path) {
                    $file_raw_data = get_array_value(explode(",", $source_path), 1);
                    if ($file_raw_data) {
                        $file_size = strlen(base64_decode($file_raw_data));
                    }
                }

                $files_data = $google->upload_file($source_path, $new_filename, get_drive_folder_name($target_path), $file_content, $file_size);
            } else {
                $files_data = $google->move_temp_file($file_name, $new_filename, get_drive_folder_name($target_path));
            }
        } else {
            $target_path = get_local_file_path($target_path);

            //check destination directory. if not found try to create a new one
            if (!is_dir($target_path)) {
                if (!mkdir($target_path, 0755, true)) {
                    die('Failed to create file folders.');
                }
                //create a index.html file inside the folder
                copy(get_local_file_path(get_setting("system_file_path") . "index.html"), $target_path . "index.html");
            }

            if ($file_content) {
                //check if it's the contents of file
                file_put_contents($target_path . $new_filename, $file_content);

                //                $fp = fopen($target_path . $new_filename, "w+");
                //                fwrite($fp, $file_content);
                //                fclose($fp);
            } else if (starts_with($source_path, "data:")) {
                //check the file type is data or file. then copy to destination and remove temp file
                if (get_setting("file_copy_type") === "copy") {
                    copy($source_path, $target_path . $new_filename);
                } else {
                    copy_text_based_image($source_path, $target_path . $new_filename);
                }
            } else {
                //don't save a file record when the uploaded file isn't there (ex: the upload failed)
                if (!(file_exists($source_path) && copy($source_path, $target_path . $new_filename))) {
                    return false;
                }
                unlink($source_path);
            }

            $files_data = array("file_name" => $new_filename);
        }

        if ($files_data && count($files_data)) {
            return $files_data;
        } else {
            return false;
        }
    }
}

/**
 * Get drive folder name
 * @param string $target_path
 * @return string folder name
 */
if (!function_exists("get_drive_folder_name")) {

    function get_drive_folder_name($target_path = "") {
        if ($target_path) {
            $folders_array = array("profile_images", "timeline_files", "project_files", "system", "general", "temp");
            $folders_array = app_hooks()->apply_filters('app_filter_add_folder_to_google_drive_valid_folders_array', $folders_array);

            $explode_target_path = explode("/", $target_path);

            foreach ($folders_array as $folder_name) {
                if (in_array($folder_name, $explode_target_path)) {
                    return $folder_name;
                }
            }

            return "others"; //if not matched anything
        }
    }
}

/**
 * Get source url of file
 * 
 * @param string $file_path
 * @param array $file_info
 * @return source url of file
 */
if (!function_exists('get_source_url_of_file')) {

    function get_source_url_of_file($file_info = array(), $file_path = "", $view_type = "", $only_file_path = false, $add_slash = false, $show_full_size_thumbnail = false) {
        $file_name = get_array_value($file_info, 'file_name');
        $file_id = get_array_value($file_info, "file_id");
        $service_type = get_array_value($file_info, "service_type");

        if ($service_type && $service_type !== "google") {
            try {
                $source_url = app_hooks()->apply_filters('app_filter_get_source_url_of_file', array(
                    "file_info" => $file_info,
                    "view_type" => $view_type,
                    "show_full_size_thumbnail" => $show_full_size_thumbnail
                ));

                return is_string($source_url) ? $source_url : "";
            } catch (\Exception $ex) {
                log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
            }
        } else if ($service_type == "google") {
            //google drive file
            return get_source_url_of_google_drive_file($file_id, $view_type, $show_full_size_thumbnail, $file_name);
        } else {
            //local file
            $full_file_path = $file_path . $file_name;
            if ($only_file_path && $add_slash) {
                return "/" . $full_file_path;
            } else if ($only_file_path) {
                return $full_file_path;
            } else {
                return get_local_file_url($full_file_path);
            }
        }
    }
}

/**
 * Get google drive files source url
 * @param string $file_id
 * @return source url
 */
if (!function_exists("get_source_url_of_google_drive_file")) {

    function get_source_url_of_google_drive_file($file_id = "", $view_type = "", $show_full_size_thumbnail = false, $file_name = "") {
        if ($view_type == "raw") {
            //get raw file url
            return "https://drive.google.com/uc?id=$file_id";
        } else if ($view_type == "thumbnail" || ($view_type != "thumbnail" && get_setting("disable_google_preview"))) {
            //show thumnail url as preview url, if the google viewer is disabled
            $size = $show_full_size_thumbnail ? "0" : "700";
            return "https://drive.google.com/thumbnail?id=$file_id&sz=s$size";
        } else {

            // Replace any character that is NOT in the allowed list with '-'
            $file_name = preg_replace('/[^' . get_setting('permittedURIChars') . ']+/i', '-', $file_name);

            //preview
            return get_uri("uploader/stream_google_drive_file/" . $file_id . "/" . $file_name . "/full");
        }
    }
}

/**
 * Get google drive files content
 * @param string $file_id
 * @return content
 */
if (!function_exists("get_google_drive_file_content")) {

    function get_google_drive_file_content($file_id = "") {
        $google = new Google();
        return $google->get_file_content($file_id);
    }
}



/**
 * Convert to a file from text based image
 * 
 * @param string $source_path 
 * @param string $target_path
 * @return file size
 */
if (!function_exists('copy_text_based_image')) {

    function copy_text_based_image($source_path, $target_path) {

        if (ini_get('allow_url_fopen')) {

            $buffer_size = 3145728;
            $byte_number = 0;
            $file_open = fopen($source_path, "rb");
            $file_wirte = fopen($target_path, "w");
            while (!feof($file_open)) {
                $byte_number += fwrite($file_wirte, fread($file_open, $buffer_size));
            }
            fclose($file_open);
            fclose($file_wirte);
            return $byte_number;
        } else {

            $file = explode(",", $source_path);
            $base64 = get_array_value($file, 1);
            if ($base64) {
                return file_put_contents($target_path, base64_decode($base64));
            }
        }
    }
}

/**
 * remove file name prefix which was added by move_temp_file() method
 * 
 * @param string $file_name
 * @return filename
 */
if (!function_exists('remove_file_prefix')) {

    function remove_file_prefix($file_name = "") {
        if (!$file_name) {
            return "";
        }
        $file_name = substr($file_name, strpos($file_name, "-") + 1);

        //show the real name of a stored code file. script_php.code.txt → script.php
        if (is_stored_code_file_name($file_name)) {
            $file_name = preg_replace('/_(' . implode("|", get_code_file_extensions()) . ')\.code\.txt$/i', '.$1', $file_name);
        }

        return $file_name;
    }
}


/**
 * copy a directory to another directoryformat_to_datetime
 * 
 * @param string $src
 * @param string $dst
 * @return void
 */
if (!function_exists('copy_recursively')) {

    function copy_recursively($src, $dst) {
        $dir = opendir($src);
        @mkdir($dst);
        while (false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..')) {
                if (is_dir($src . '/' . $file)) {
                    copy_recursively($src . '/' . $file, $dst . '/' . $file);
                } else {
                    copy($src . '/' . $file, $dst . '/' . $file);
                }
            }
        }
        closedir($dir);
    }
}


/**
 * move file to a parmanent direnctory from the temp dirctory
 * 
 * dropzone file post data example
 * the input should be named as file_names and file_sizes
 * 
 * for old borwsers which doesn't supports dropzone the files will be handaled using manual process
 * the post data should be named as manualFiles
 * 
 * @param string $target_path
 * @param string $name
 * 
 * @return array of file ids
 */
if (!function_exists('move_files_from_temp_dir_to_permanent_dir')) {

    function move_files_from_temp_dir_to_permanent_dir($target_path = "", $related_to = "") {

        $request = \Config\Services::request();

        //process the fiiles which has been uploaded by dropzone
        $files_data = array();
        $file_names = $request->getPost("file_names");
        $file_sizes = $request->getPost("file_sizes");

        if ($file_names && get_array_value($file_names, 0)) {
            foreach ($file_names as $key => $file_name) {

                $file_size = get_array_value($file_sizes, $key);
                $file_data = move_temp_file($file_name, $target_path, $related_to, null, "", "", false, $file_size);
                if (!$file_data) {
                    continue; //the file couldn't be moved, don't save an empty file
                }

                $files_data[] = array(
                    "file_name" => get_array_value($file_data, "file_name"),
                    "file_size" => $file_size,
                    "file_id" => get_array_value($file_data, "file_id"),
                    "service_type" => get_array_value($file_data, "service_type")
                );
            }
        }

        //process the files which has been submitted manually
        if ($_FILES) {
            $files = isset($_FILES['manualFiles']) ? $_FILES['manualFiles'] : array();
            if ($files && count($files) > 0) {
                foreach ($files["tmp_name"] as $key => $file) {
                    $temp_file = $file;
                    $file_name = $files["name"][$key];
                    $file_size = $files["size"][$key];

                    $file_data = move_temp_file($file_name, $target_path, $related_to, $temp_file, "", "", false, $file_size);
                    if (!$file_data) {
                        continue;
                    }

                    $files_data[] = array(
                        "file_name" => get_array_value($file_data, "file_name"),
                        "file_size" => $file_size,
                        "file_id" => get_array_value($file_data, "file_id"),
                        "service_type" => get_array_value($file_data, "service_type")
                    );
                }
            }
        }
        return serialize($files_data);
    }
}


/**
 * check post file is valid or not
 * 
 * @param string $file_name
 * @return json data of success or error message
 */
if (!function_exists('validate_post_file')) {

    function validate_post_file($file_name = "", $related_to = "") {
        if (!ini_get('file_uploads')) {
            echo json_encode(array("success" => false, 'message' => app_lang('please_enable_the_file_uploads_php_settings')));
            exit();
        }

        if (is_valid_file_to_upload($file_name, $related_to)) {
            echo json_encode(array("success" => true));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('invalid_file_type') . " ($file_name)"));
        }
    }
}


/**
 * check the file type is valid for upload
 * 
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_valid_file_to_upload')) {

    function is_valid_file_to_upload($file_name = "", $related_to = "") {

        if (!$file_name)
            return false;

        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        //disable the php file uploading strictly, except where code files are allowed (they are stored as plain text)
        if (in_array($file_ext, get_code_file_extensions())) {
            if (can_upload_code_files($related_to)) {
                return true;
            }

            log_message('error', ' PHP-related file types are not allowed for upload : ' . $file_name);
            return false;
        }

        //a stored code file (ex: ticket_file123-script_php.code.txt) is a plain text file
        if (is_stored_code_file_name($file_name) && get_setting("allow_code_files_in_tickets")) {
            return true;
        }

        $file_formates = explode(",", get_setting("accepted_file_formats"));
        if (in_array($file_ext, $file_formates)) {
            return true;
        }
    }
}

/**
 * php family extensions which must never be saved with their real extension
 *
 * @return array
 */
if (!function_exists('get_code_file_extensions')) {

    function get_code_file_extensions() {
        return array('php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar', 'pht', 'phps', 'inc');
    }
}

/**
 * check if code (php family) files can be uploaded for the context
 * only tickets (ticket forms, embedded form and imap) when the ticket setting is enabled
 *
 * @param string $related_to
 * @return bool
 */
if (!function_exists('can_upload_code_files')) {

    function can_upload_code_files($related_to = "") {
        return in_array($related_to, array("ticket", "imap_ticket")) && get_setting("allow_code_files_in_tickets");
    }
}

/**
 * php file name to a safe name for storage. script.php → script_php.code.txt
 * the server never sees a php extension, remove_file_prefix() restores the real name
 *
 * @param string $file_name
 * @return string
 */
if (!function_exists('get_code_file_storage_name')) {

    function get_code_file_storage_name($file_name = "") {
        $file_name = (string) $file_name;
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (!in_array($file_ext, get_code_file_extensions())) {
            return $file_name;
        }

        //remove all dots from the base name, so no part of the name can be read as an extension (ex: x.php.php)
        $base_name = str_replace(".", "_", substr($file_name, 0, -(strlen($file_ext) + 1)));
        return $base_name . "_" . $file_ext . ".code.txt";
    }
}

/**
 * check if the file name is a stored code file name
 *
 * @param string $file_name
 * @return bool
 */
if (!function_exists('is_stored_code_file_name')) {

    function is_stored_code_file_name($file_name = "") {
        return (bool) preg_match('/_(' . implode("|", get_code_file_extensions()) . ')\.code\.txt$/i', (string) $file_name);
    }
}

/**
 * delete file 
 * @param String file_path
 * @return void
 */
if (!function_exists('delete_file_from_directory')) {

    function delete_file_from_directory($file_path = "") {
        $source_path = get_local_file_path($file_path);
        if (is_file($source_path)) {
            unlink($source_path);
        }
    }
}

/**
 * delete files
 * @param String $directory_path
 * @param Array $files
 */
if (!function_exists("delete_app_files")) {

    function delete_app_files($directory_path = "", $files = array()) {
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_array($file)) {
                    $file_name = get_array_value($file, "file_name");
                    $file_id = get_array_value($file, "file_id");
                    $service_type = get_array_value($file, "service_type");

                    if (defined('PLUGIN_CUSTOM_STORAGE') && $service_type && $service_type !== "google") {
                        try {
                            app_hooks()->do_action('app_hook_delete_app_file', $file);
                        } catch (\Exception $ex) {
                            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
                        }
                    } else if ($service_type == "google") {
                        //google drive file
                        $google = new Google();
                        try {
                            $google->delete_file($file_id);
                        } catch (\Exception $ex) {
                        }
                    } else {
                        $source_path = $directory_path . $file_name;
                        delete_file_from_directory($source_path);
                    }
                } else if ($file) {
                    delete_file_from_directory($directory_path . $file); //single file
                }
            }
        } else if ($files) {
            delete_file_from_directory($directory_path . $files); //system files won't be array at first time
        }
    }
}

/**
 * Make array of file
 * @param $file_info stdClass object
 * @return array of file
 */
if (!function_exists("make_array_of_file")) {

    function make_array_of_file($file_info) {
        if ($file_info) {
            return array(
                "file_name" => $file_info->file_name,
                "file_id" => $file_info->file_id,
                "service_type" => $file_info->service_type,
            );
        }
    }
}

/**
 * Get system files setting value
 * @param string $setting_name
 * @return array/string setting value
 */
if (!function_exists("get_system_files_setting_value")) {

    function get_system_files_setting_value($setting_name = "") {
        $setting_value = get_setting($setting_name);
        if ($setting_value) {
            $setting_as_array = @unserialize($setting_value);
            if (is_array($setting_as_array)) {
                return array($setting_as_array);
            } else {
                return $setting_value;
            }
        }
    }
}

/**
 * get file path
 * 
 * @param string $file_path
 * @param string $serialized_file_data 
 * @return array
 */
if (!function_exists('prepare_attachment_of_files')) {

    function prepare_attachment_of_files($directory_path, $serialized_file_data) {
        $result = array();
        if ($serialized_file_data) {

            $files = unserialize($serialized_file_data);
            $file_path = get_local_file_path($directory_path);

            foreach ($files as $file) {
                $file_name = get_array_value($file, 'file_name');
                $output_filename = remove_file_prefix($file_name);

                $path = get_source_url_of_file($file, $file_path, "raw", true);

                if ($path) {
                    $result[] = array("file_path" => $path, "file_name" => $output_filename);
                }
            }
        }
        return $result;
    }
}


/**
 * delete save files/ include new files
 * 
 * @param string $file_path
 * @param string $serialized_file_data 
 * @return remaining files array
 */
if (!function_exists('update_saved_files')) {

    function update_saved_files($file_path, $serialized_file_data, $new_files_array) {
        if ($serialized_file_data && $file_path) {
            $files_array = unserialize($serialized_file_data);
            $request = \Config\Services::request();

            //is deleted any file?
            $delete_files = $request->getPost("delete_file");
            if (!is_array($delete_files)) {
                $delete_files = array();
            }

            if (!is_array($new_files_array)) {
                $new_files_array = array();
            }

            //delete files from directory and update the database array
            foreach ($files_array as $file) {
                $file_name = get_array_value($file, "file_name");
                if (in_array($file_name, $delete_files)) {
                    delete_app_files($file_path, array($file));
                } else {
                    array_push($new_files_array, $file);
                }
            }
        }
        return $new_files_array;
    }
}


/**
 * return a file path of general files based on context
 * 
 * @param string $context   client/team_member/...
 * @param integer $context_id   client_id/team_member_id/...
 * @return string of file path
 */
if (!function_exists('get_general_file_path')) {

    function get_general_file_path($context, $context_id) {
        if ($context && $context_id) {
            $target_path = get_setting("general_file_path");
            if (!$target_path) {
                $target_path = 'files/general/';
            }

            return $target_path . $context . "/" . $context_id . "/";
        }
    }
}


/**
 * return a list of language by scanning the files from language directory.

 * @return array
 */
if (!function_exists('get_language_list')) {

    function get_language_list($type = "") {


        $supported_locales = get_setting("supportedLocales");

        if ($type == "list") {
            return $supported_locales;
        } else {
            $language_dropdown = array();
            foreach (get_setting("supportedLocales") as $language) {
                $language_dropdown[$language] = ucfirst($language);
            }
            return $language_dropdown;
        }
    }
}

if (!function_exists('update_file_indexes')) {

    function update_file_indexes($old_files = "", $new_files_array = array()) {
        if (isset($old_files) && $old_files && $new_files_array) {
            $old_files_array = unserialize($old_files);
            if (count($old_files_array)) {
                $final_files_array = array();

                foreach ($new_files_array as $file_name) {
                    //get old file array containing this sorted file name
                    array_push($final_files_array, get_array_value($old_files_array, array_search($file_name, array_column($old_files_array, "file_name"))));
                }

                return $final_files_array;
            }
        }
    }
}

if (!function_exists('get_store_item_image')) {

    function get_store_item_image($files) {
        //first image (videos are skipped, a video link thumbnail is used when there is no image)
        $cover_image = \App\Libraries\Item_media::get_cover_image_url($files);
        if ($cover_image) {
            return $cover_image;
        } else {
            return get_source_url_of_file(array("file_name" => "store-item-no-image.png"), get_setting("system_file_path"));
        }
    }
}


/**
 * check the file is pdf or text
 * 
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_iframe_preview_available')) {

    function is_iframe_preview_available($file_name = "") {
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $image_files = array("pdf", "txt");
        return (in_array($extension, $image_files)) ? true : false;
    }
}


/**
 * Replace large file name with some ... in the middle. 
 * 
 * @param string $file_name
 * @return short file name
 */
if (!function_exists('short_file_name')) {

    function short_file_name($file_name = "") {
        if (strlen($file_name) > 70) {

            $pattern = '/^(.{32}).*(.{5})(\..{3,4})$/';

            $new_file_name = preg_replace($pattern, '$1................$2$3', $file_name);

            return $new_file_name;
        } else {
            return $file_name;
        }
    }
}

/**
 * remove file extension from actual file name
 * 
 * @param string $file_name
 * @return filename
 */
if (!function_exists('remove_file_extension')) {

    function remove_file_extension($file_name = "") {
        $lastDotPosition = strrpos($file_name, ".");
        if ($lastDotPosition !== false) {
            return substr($file_name, 0, $lastDotPosition);
        } else {
            return $file_name; // No file extension found, return the original name
        }
    }
}

/**
 * prepare file preview command data
 * 
 * @param string $file_name
 * @return array of info
 */
if (!function_exists('get_file_preview_common_data')) {

    function get_file_preview_common_data($file_info, $file_path) {
        $data = get_file_preview_data(make_array_of_file($file_info), $file_path);
        $data["file_info"] = $file_info;
        $data['file_id'] = $file_info->id;

        return $data;
    }
}

/**
 * prepare the preview data of a stored file (url + which viewer can show it)
 * 
 * @param array $file file array of a serialized files field
 * @param string $file_path relative directory
 * @return array
 */
if (!function_exists('get_file_preview_data')) {

    function get_file_preview_data($file = array(), $file_path = "") {
        $file = is_array($file) ? $file : array();
        $file_name = (string) get_array_value($file, "file_name");

        return array(
            "file_url" => get_source_url_of_file($file, $file_path),
            "is_image_file" => is_image_file($file_name),
            "is_google_preview_available" => is_google_preview_available($file_name),
            "is_viewable_video_file" => is_viewable_video_file($file_name),
            "is_google_drive_file" => is_google_drive_file($file),
            "is_iframe_preview_available" => is_iframe_preview_available($file_name)
        );
    }
}


/**
 * Get file thumbnail preview
 * 
 * @param mixed $file File object, array, or string
 * @param string $file_path
 * @param bool $convert_to_base64 Return base64 encoded image instead of URL
 * @param bool $only_file_path_with_slash Return only file path with slash
 * @return string Thumbnail URL or base64 encoded image
 */
if (!function_exists('get_file_thumbnail_preview')) {

    function get_file_thumbnail_preview($file, $file_path = "", $convert_to_base64 = false, $only_file_path_with_slash = false) {
        if (!$file) {
            return "";
        }

        if (is_object($file)) {
            $file_data = [
                "file_name"    => $file->file_name ?? null,
                "file_id"      => $file->file_id ?? null,
                "service_type" => $file->service_type ?? null
            ];
        } else if (is_array($file)) {
            $file_data = [
                "file_name"    => $file['file_name'] ?? null,
                "file_id"      => $file['file_id'] ?? null,
                "service_type" => $file['service_type'] ?? null
            ];
        } else if (is_string($file)) {
            $file_data = [
                "file_name" => $file
            ];
        } else {
            return "";
        }

        if (empty($file_data['file_name'])) {
            return "";
        }

        $cache_file_identifier = !empty($file_data['file_id']) ? $file_data['file_id'] : $file_data['file_name'];
        //v3: small resized thumbnails (v2 entries held the full image and could be hundreds of MB)
        $cache_name = "file_thumb_v3_" . md5(
            ($file_data['service_type'] ?? 'local') . '_' .
                $cache_file_identifier . '_' .
                $file_data['file_name'] . '_' .
                $file_path
        );

        if ($convert_to_base64 === false) {
            return get_source_url_of_file($file_data, $file_path, "thumbnail", $only_file_path_with_slash, $only_file_path_with_slash, true);
        }

        if (!$cache_file = cache($cache_name)) {

            if (get_file_service_type($file_data) == "google") {
                //google drive gives a small thumbnail instead of the full file
                $thumbnail_url = get_source_url_of_file($file_data, $file_path, "thumbnail", false, false, true);
                $data = $thumbnail_url ? @file_get_contents($thumbnail_url) : false;
            } else {
                //don't load very big local images just to make a thumbnail
                $local_file = (get_file_service_type($file_data) == "local") ? get_local_file_path($file_path . $file_data['file_name']) : "";
                if ($local_file && is_file($local_file) && filesize($local_file) > 30 * 1024 * 1024) {
                    return "";
                }

                $data = get_app_file_content($file_data, $file_path);
            }

            if (!$data) {
                return "";
            }

            $ext = strtolower(pathinfo($file_data['file_name'], PATHINFO_EXTENSION));

            $cache_file = get_image_thumbnail_data_uri($data, $ext);
            unset($data);

            if (!$cache_file) {
                return ""; //caller shows the file icon
            }

            cache()->save($cache_name, $cache_file, 3600);
        }

        return $cache_file;
    }
}

/**
 * Make a small base64 thumbnail (data uri) from image content.
 * Never embeds a big original: a list with many large photos must not run out of memory.
 *
 * @param string $data image content
 * @param string $ext file extension
 * @param int $max_size max width/height in px
 * @return string data uri or "" when no small thumbnail could be made
 */
if (!function_exists('get_image_thumbnail_data_uri')) {

    function get_image_thumbnail_data_uri($data, $ext = "", $max_size = 120) {
        if (!$data) {
            return "";
        }

        $max_embed_bytes = 100 * 1024; //a small original can be embedded as it is
        $mime = ($ext === "png") ? "png" : "jpeg";

        $size = @getimagesizefromstring($data);
        if (!$size || empty($size[0]) || empty($size[1])) {
            return "";
        }

        list($width, $height) = $size;

        if ($width <= $max_size && $height <= $max_size && strlen($data) <= $max_embed_bytes) {
            return 'data:image/' . $mime . ';base64,' . base64_encode($data);
        }

        if (!function_exists('imagecreatefromstring') || !function_exists('imagecopyresampled')) {
            return "";
        }

        //decoded image needs about width * height * 5 bytes (+ the small copy), don't decode it if it doesn't fit in memory
        $memory_limit = get_php_memory_limit_in_bytes();
        if ($memory_limit > 0) {
            $available = $memory_limit - memory_get_usage(true);
            if (($width * $height * 5 + 5 * 1024 * 1024) > $available) {
                return "";
            }
        }

        $image = @imagecreatefromstring($data);
        if (!$image) {
            return "";
        }

        $ratio = min($max_size / $width, $max_size / $height, 1);
        $new_width = max(1, (int) round($width * $ratio));
        $new_height = max(1, (int) round($height * $ratio));

        $thumb = imagecreatetruecolor($new_width, $new_height);
        if (!$thumb) {
            imagedestroy($image);
            return "";
        }

        if ($mime === "png") {
            //keep transparency
            imagealphablending($thumb, false);
            imagefill($thumb, 0, 0, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
        }

        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($image);

        ob_start();
        if ($mime === "png") {
            imagesavealpha($thumb, true);
            imagepng($thumb, null, 9);
        } else {
            imagejpeg($thumb, null, 80);
        }
        $thumb_data = ob_get_clean();
        imagedestroy($thumb);

        if (!$thumb_data || strlen($thumb_data) > $max_embed_bytes) {
            return "";
        }

        return 'data:image/' . $mime . ';base64,' . base64_encode($thumb_data);
    }
}

/**
 * Get php memory_limit in bytes (-1 = no limit)
 *
 * @return int
 */
if (!function_exists('get_php_memory_limit_in_bytes')) {

    function get_php_memory_limit_in_bytes() {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === "" || $limit === "-1") {
            return -1;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (int) $limit;

        switch ($unit) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }

        return $value;
    }
}

if (!function_exists('get_ai_files_path')) {

    function get_ai_files_path($ai_service) {
        if ($ai_service) {
            $target_path = get_setting("ai_files_path");
            if (!$target_path) {
                $target_path = 'files/ai/';
            }

            return $target_path . $ai_service . "/";
        }
    }
}
