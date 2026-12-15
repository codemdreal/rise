<?php

namespace App\Libraries;

/**
 * Item media: images, uploaded videos and video links (YouTube, Vimeo...) of an item, all kept in items.files in display order.
 * A video link is saved as array("file_name" => "", "video_url" => <canonical url>), uploaded files keep the normal file array.
 */
class Item_media {

    //uploaded video files which browsers can play (mp3 is viewable but it's audio, not for the gallery)
    public static function is_video_file($file_name = "") {
        $file_name = (string) $file_name;
        return is_viewable_video_file($file_name) && strtolower(pathinfo($file_name, PATHINFO_EXTENSION)) !== "mp3";
    }

    //image | video | video_url | "" (other files)
    public static function get_media_type($file = array()) {
        if (!is_array($file)) {
            return "";
        }

        if (get_array_value($file, "video_url")) {
            return "video_url";
        }

        $file_name = (string) get_array_value($file, "file_name");
        if (is_viewable_image_file($file_name)) {
            return "image";
        } else if (self::is_video_file($file_name)) {
            return "video";
        }

        return "";
    }

    /**
     * parse a video link, only known providers are allowed and the iframe url is built from the parsed id (never the posted url)
     *
     * @return array|null [provider, id, url (canonical), embed_url, thumbnail]
     */
    public static function get_video_url_info($url = "") {
        $url = trim((string) $url);
        if (!$url || strlen($url) > 500) {
            return null;
        }

        if (!preg_match("/^https?:\/\//i", $url)) {
            $url = "https://" . $url;
        }

        $parts = parse_url($url);
        if (!$parts || !isset($parts["host"])) {
            return null;
        }

        $host = preg_replace("/^(www\.|m\.)/", "", strtolower($parts["host"]));
        $path = isset($parts["path"]) ? $parts["path"] : "";
        $query = array();
        if (isset($parts["query"])) {
            parse_str($parts["query"], $query);
        }

        //youtube
        $youtube_id = "";
        if ($host === "youtu.be") {
            $youtube_id = trim($path, "/");
        } else if ($host === "youtube.com" || $host === "youtube-nocookie.com" || $host === "music.youtube.com") {
            if ($path === "/watch") {
                $youtube_id = (string) get_array_value($query, "v");
            } else if (preg_match("/^\/(embed|shorts|live|v)\/([^\/]+)/", $path, $matches)) {
                $youtube_id = $matches[2];
            }
        }

        if ($youtube_id) {
            if (!preg_match("/^[A-Za-z0-9_-]{11}$/", $youtube_id)) {
                return null;
            }

            return array(
                "provider" => "youtube",
                "id" => $youtube_id,
                "url" => "https://www.youtube.com/watch?v=" . $youtube_id,
                "embed_url" => "https://www.youtube-nocookie.com/embed/" . $youtube_id . "?rel=0",
                "thumbnail" => "https://i.ytimg.com/vi/" . $youtube_id . "/hqdefault.jpg"
            );
        }

        //vimeo: vimeo.com/<id>[/<hash>], player.vimeo.com/video/<id>?h=<hash> (hash = unlisted videos)
        if ($host === "vimeo.com" || $host === "player.vimeo.com") {
            if (preg_match("/^\/(?:video\/)?(\d+)(?:\/([a-f0-9]+))?/", $path, $matches)) {
                $hash = isset($matches[2]) ? $matches[2] : (string) get_array_value($query, "h");
                if ($hash && !preg_match("/^[a-f0-9]+$/", $hash)) {
                    $hash = "";
                }

                return array(
                    "provider" => "vimeo",
                    "id" => $matches[1],
                    "url" => "https://vimeo.com/" . $matches[1] . ($hash ? "/" . $hash : ""),
                    "embed_url" => "https://player.vimeo.com/video/" . $matches[1] . ($hash ? "?h=" . $hash : ""),
                    "thumbnail" => ""
                );
            }

            return null;
        }

        //loom
        if ($host === "loom.com" && preg_match("/^\/(share|embed)\/([a-f0-9]{20,40})/", $path, $matches)) {
            return array(
                "provider" => "loom",
                "id" => $matches[2],
                "url" => "https://www.loom.com/share/" . $matches[2],
                "embed_url" => "https://www.loom.com/embed/" . $matches[2],
                "thumbnail" => ""
            );
        }

        //dailymotion
        $dailymotion_id = "";
        if ($host === "dai.ly") {
            $dailymotion_id = trim($path, "/");
        } else if ($host === "dailymotion.com" && preg_match("/^\/(?:embed\/)?video\/([^\/_]+)/", $path, $matches)) {
            $dailymotion_id = $matches[1];
        }

        if ($dailymotion_id && preg_match("/^[A-Za-z0-9]+$/", $dailymotion_id)) {
            return array(
                "provider" => "dailymotion",
                "id" => $dailymotion_id,
                "url" => "https://www.dailymotion.com/video/" . $dailymotion_id,
                "embed_url" => "https://www.dailymotion.com/embed/video/" . $dailymotion_id,
                "thumbnail" => "https://www.dailymotion.com/thumbnail/video/" . $dailymotion_id
            );
        }

        return null;
    }

    /**
     * the viewable media of a files field, in the saved order
     *
     * @param string|array $files serialized files field or array
     * @return array of [type, url, image_url (for <img>), thumbnail, title, embed_url, provider, token, file]
     */
    public static function get_media_list($files = "") {
        if (!is_array($files)) {
            $files = $files ? @unserialize($files) : array();
        }

        $media_list = array();
        if (!($files && is_array($files))) {
            return $media_list;
        }

        $timeline_file_path = get_setting("timeline_file_path");
        foreach ($files as $file) {
            $media = self::get_media($file, $timeline_file_path);
            if ($media) {
                $media_list[] = $media;
            }
        }

        return $media_list;
    }

    //one media item of a file array, null when it's not viewable
    public static function get_media($file, $timeline_file_path = "") {
        $type = self::get_media_type($file);
        if (!$type) {
            return null;
        }

        if ($type === "video_url") {
            $video_info = self::get_video_url_info(get_array_value($file, "video_url"));
            if (!$video_info) {
                return null;
            }

            return array(
                "type" => $type,
                "url" => $video_info["url"],
                "image_url" => "",
                "thumbnail" => $video_info["thumbnail"],
                "title" => get_array_value(array("youtube" => "YouTube", "vimeo" => "Vimeo", "loom" => "Loom", "dailymotion" => "Dailymotion"), $video_info["provider"]),
                "embed_url" => $video_info["embed_url"],
                "provider" => $video_info["provider"],
                "token" => "url:" . $video_info["url"],
                "file" => $file
            );
        }

        if (!$timeline_file_path) {
            $timeline_file_path = get_setting("timeline_file_path");
        }

        $file_name = get_array_value($file, "file_name");
        if (is_google_drive_file($file)) {
            $url = get_source_url_of_google_drive_file(get_array_value($file, "file_id"), "", false, remove_file_prefix($file_name));
            //for <img>: the same full size image from Google's image server (fast, cached by the browser). $url streams the file through this server (Drive api download on every view)
            $image_url = $type === "image" ? get_source_url_of_google_drive_file(get_array_value($file, "file_id"), "thumbnail", true) : $url;
        } else {
            $url = get_source_url_of_file($file, $timeline_file_path);
            $image_url = $url;
        }

        return array(
            "type" => $type,
            "url" => $url,
            "image_url" => $image_url,
            "thumbnail" => $type === "image" ? get_source_url_of_file($file, $timeline_file_path, "thumbnail") : "",
            "title" => remove_file_prefix($file_name),
            "embed_url" => "",
            "provider" => "",
            "token" => "file:" . $file_name,
            "file" => $file
        );
    }

    //thumbnail of the first image (videos are skipped), else the first video link thumbnail (ex: youtube), else ""
    public static function get_cover_image_url($files = "") {
        $video_thumbnail = "";
        foreach (self::get_media_list($files) as $media) {
            if ($media["type"] === "image") {
                return $media["thumbnail"];
            } else if (!$video_thumbnail && $media["type"] === "video_url" && $media["thumbnail"]) {
                $video_thumbnail = $media["thumbnail"];
            }
        }

        return $video_thumbnail;
    }

    /**
     * build the files field from the item modal: item_media[] = ordered tokens
     * file:<saved file name> | new:<uploaded temp file name> | url:<video link>
     * saved files in delete_file[] are deleted, anything not in the tokens is kept at the end (nothing is lost if the js fails)
     *
     * @return array files array
     */
    public static function prepare_files_from_post($old_files = "", $related_to = "item") {
        $request = \Config\Services::request();
        $target_path = get_setting("timeline_file_path");

        //saved files
        $old_files = $old_files ? @unserialize($old_files) : array();
        $old_files = is_array($old_files) ? $old_files : array();

        $delete_files = $request->getPost("delete_file");
        $delete_files = is_array($delete_files) ? $delete_files : array();

        $saved_files = array();
        foreach ($old_files as $file) {
            if (!is_array($file)) {
                continue;
            }

            $file_name = (string) get_array_value($file, "file_name");
            if (get_array_value($file, "video_url")) {
                continue; //video links are kept only when they are posted again
            } else if ($file_name && in_array($file_name, $delete_files)) {
                delete_app_files($target_path, array($file));
            } else if ($file_name) {
                $saved_files[$file_name] = $file;
            }
        }

        //new uploads (dropzone), keyed by the temp file name
        $uploaded_files = array();
        $file_names = $request->getPost("file_names");
        $file_sizes = $request->getPost("file_sizes");
        if (is_array($file_names)) {
            foreach ($file_names as $key => $file_name) {
                $file_name = (string) $file_name;
                if (!$file_name || isset($uploaded_files[$file_name])) {
                    continue;
                }

                $file_size = get_array_value($file_sizes, $key);
                $file_data = move_temp_file($file_name, $target_path, $related_to, null, "", "", false, $file_size);
                if (!$file_data) {
                    continue;
                }

                $uploaded_files[$file_name] = array(
                    "file_name" => get_array_value($file_data, "file_name"),
                    "file_size" => $file_size,
                    "file_id" => get_array_value($file_data, "file_id"),
                    "service_type" => get_array_value($file_data, "service_type")
                );
            }
        }

        //final order
        $files = array();
        $video_urls = array();
        $tokens = $request->getPost("item_media");
        $tokens = is_array($tokens) ? $tokens : array();

        foreach ($tokens as $token) {
            $token_parts = explode(":", (string) $token, 2);
            if (count($token_parts) !== 2) {
                continue;
            }

            list($type, $value) = $token_parts;
            if ($type === "file" && isset($saved_files[$value])) {
                $files[] = $saved_files[$value];
                unset($saved_files[$value]);
            } else if ($type === "new" && isset($uploaded_files[$value])) {
                $files[] = $uploaded_files[$value];
                unset($uploaded_files[$value]);
            } else if ($type === "url") {
                $video_info = self::get_video_url_info($value);
                if ($video_info && !in_array($video_info["url"], $video_urls)) {
                    $video_urls[] = $video_info["url"];
                    $files[] = array("file_name" => "", "video_url" => $video_info["url"]);
                }
            }
        }

        return array_merge($files, array_values($saved_files), array_values($uploaded_files));
    }

}
