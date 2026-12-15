<?php

namespace App\Libraries;

/**
 * Social link platforms (Settings > Setup > Social links) and the social links of users.
 * Used by team member, client contact and lead contact profiles and by the footer brand links.
 */
class Social_links {

    //platforms which have their own column in the social_links table, others are saved in other_links (json)
    private $columns = array("facebook", "twitter", "linkedin", "digg", "youtube", "pinterest", "instagram", "github", "tumblr", "whatsapp");
    private $platforms = null;

    //icon_type: feather = feather icon, svg = users/svg_social_icons/<icon>, file = uploaded icon (custom platforms)
    //domains: the link host must be one of these or their subdomain. Platforms without domains (website, custom) accept any public https host
    function get_default_platforms() {
        $platforms = array(
            "facebook" => array("title" => "Facebook", "icon_type" => "feather", "icon" => "facebook", "placeholder" => "https://www.facebook.com/", "domains" => array("facebook.com", "fb.com", "fb.me"), "enabled" => 1),
            "twitter" => array("title" => "X (Twitter)", "icon_type" => "svg", "icon" => "x", "placeholder" => "https://x.com/", "domains" => array("x.com", "twitter.com"), "enabled" => 1),
            "linkedin" => array("title" => "LinkedIn", "icon_type" => "feather", "icon" => "linkedin", "placeholder" => "https://www.linkedin.com/", "domains" => array("linkedin.com", "lnkd.in"), "enabled" => 1),
            "instagram" => array("title" => "Instagram", "icon_type" => "feather", "icon" => "instagram", "placeholder" => "https://www.instagram.com/", "domains" => array("instagram.com", "instagr.am"), "enabled" => 1),
            "youtube" => array("title" => "YouTube", "icon_type" => "feather", "icon" => "youtube", "placeholder" => "https://www.youtube.com/", "domains" => array("youtube.com", "youtu.be"), "enabled" => 1),
            "tiktok" => array("title" => "TikTok", "icon_type" => "svg", "icon" => "tiktok", "placeholder" => "https://www.tiktok.com/@", "domains" => array("tiktok.com"), "enabled" => 0),
            "whatsapp" => array("title" => "WhatsApp", "icon_type" => "feather", "icon" => "message-circle", "placeholder" => "https://wa.me/+001XXXXXXX", "domains" => array("wa.me", "whatsapp.com"), "enabled" => 1),
            "telegram" => array("title" => "Telegram", "icon_type" => "svg", "icon" => "telegram", "placeholder" => "https://t.me/", "domains" => array("t.me", "telegram.me", "telegram.org"), "enabled" => 0),
            "pinterest" => array("title" => "Pinterest", "icon_type" => "svg", "icon" => "pinterest", "placeholder" => "https://www.pinterest.com/", "domains" => array("pinterest.com", "pin.it"), "enabled" => 1),
            "github" => array("title" => "GitHub", "icon_type" => "feather", "icon" => "github", "placeholder" => "https://github.com/", "domains" => array("github.com"), "enabled" => 1),
            "gitlab" => array("title" => "GitLab", "icon_type" => "feather", "icon" => "gitlab", "placeholder" => "https://gitlab.com/", "domains" => array("gitlab.com"), "enabled" => 0),
            "discord" => array("title" => "Discord", "icon_type" => "svg", "icon" => "discord", "placeholder" => "https://discord.gg/", "domains" => array("discord.gg", "discord.com"), "enabled" => 0),
            "medium" => array("title" => "Medium", "icon_type" => "svg", "icon" => "medium", "placeholder" => "https://medium.com/@", "domains" => array("medium.com"), "enabled" => 0),
            "dribbble" => array("title" => "Dribbble", "icon_type" => "feather", "icon" => "dribbble", "placeholder" => "https://dribbble.com/", "domains" => array("dribbble.com"), "enabled" => 0),
            "behance" => array("title" => "Behance", "icon_type" => "svg", "icon" => "behance", "placeholder" => "https://www.behance.net/", "domains" => array("behance.net"), "enabled" => 0),
            "twitch" => array("title" => "Twitch", "icon_type" => "feather", "icon" => "twitch", "placeholder" => "https://www.twitch.tv/", "domains" => array("twitch.tv"), "enabled" => 0),
            "slack" => array("title" => "Slack", "icon_type" => "feather", "icon" => "slack", "placeholder" => "https://join.slack.com/", "domains" => array("slack.com"), "enabled" => 0),
            "tumblr" => array("title" => "Tumblr", "icon_type" => "svg", "icon" => "tumblr", "placeholder" => "https://www.tumblr.com/", "domains" => array("tumblr.com"), "enabled" => 1),
            "website" => array("title" => app_lang("website"), "icon_type" => "feather", "icon" => "globe", "placeholder" => "https://", "enabled" => 0),
        );

        foreach ($platforms as $key => $platform) {
            $platforms[$key]["key"] = $key;
            $platforms[$key]["is_custom"] = 0;
        }

        return $platforms;
    }

    //all platforms in the admin's order. Saved in the social_link_platforms setting as [{key, enabled, title, icon_name}]
    function get_platforms($enabled_only = true) {
        if ($this->platforms === null) {
            $defaults = $this->get_default_platforms();
            $saved = json_decode(get_setting("social_link_platforms") ?? "", true);

            if (!$saved || !is_array($saved)) {
                $this->platforms = $defaults;
            } else {
                $this->platforms = array();
                foreach ($saved as $item) {
                    $key = get_array_value($item, "key");
                    if (!$key || isset($this->platforms[$key])) {
                        continue;
                    }

                    if (isset($defaults[$key])) {
                        $platform = $defaults[$key];
                    } else if ($this->is_custom_key($key) && get_array_value($item, "title") && $this->is_valid_icon_name(get_array_value($item, "icon_name"))) {
                        $platform = array("key" => $key, "title" => get_array_value($item, "title"), "icon_type" => "file", "icon" => get_array_value($item, "icon_name"), "placeholder" => "https://", "is_custom" => 1);
                    } else {
                        continue;
                    }

                    $platform["enabled"] = get_array_value($item, "enabled") ? 1 : 0;
                    $this->platforms[$key] = $platform;
                }

                //platforms added to the catalog later stay off until the admin turns them on
                foreach ($defaults as $key => $platform) {
                    if (!isset($this->platforms[$key])) {
                        $platform["enabled"] = 0;
                        $this->platforms[$key] = $platform;
                    }
                }
            }
        }

        if (!$enabled_only) {
            return $this->platforms;
        }

        return array_filter($this->platforms, function ($platform) {
            return $platform["enabled"];
        });
    }

    function get_platform($key) {
        $platforms = $this->get_platforms(false);
        return $key ? get_array_value($platforms, $key) : null;
    }

    function is_custom_key($key) {
        return is_string($key) && preg_match('/^custom_[a-z0-9]{6,20}$/', $key);
    }

    function is_valid_icon_name($icon_name) {
        return is_string($icon_name) && preg_match('/^[a-z0-9\-]+\.(svg|png|jpg|jpeg|gif|webp)$/i', $icon_name);
    }

    function get_icon_url($icon_name) {
        return get_source_url_of_file(array("file_name" => $icon_name), get_setting("system_file_path") . "social/");
    }

    function get_icon_html($platform) {
        $icon_type = get_array_value($platform, "icon_type");
        $icon = get_array_value($platform, "icon");

        if ($icon_type === "svg") {
            return view("users/svg_social_icons/" . $icon);
        } else if ($icon_type === "file") {
            return "<img src='" . esc($this->get_icon_url($icon)) . "' alt='" . esc($platform["title"]) . "' class='icon-16' />";
        }

        return "<i data-feather='" . esc($icon) . "' class='icon-16'></i>";
    }

    //a link button with the platform icon, used in profile headers and the footer
    function get_link_html($platform, $url) {
        $url = $this->get_url($url, $platform);
        if (!$url) {
            return "";
        }

        $icon_type = get_array_value($platform, "icon_type");
        $class = "social-link";
        if ($icon_type === "svg") {
            $class .= " custom-svg";
        } else if ($icon_type === "file") {
            $class .= " custom-icon";
        }

        return "<a target='_blank' rel='noopener noreferrer nofollow' href='" . esc($url, "attr") . "' class='$class' title='" . esc($platform["title"]) . "'>" . $this->get_icon_html($platform) . "</a>";
    }

    //returns the link as a safe https url of the platform, or "" when it's not valid
    //links without a scheme get https://, http:// becomes https://, any other scheme (javascript, data...) is rejected
    function get_url($url, $platform = null) {
        $url = trim((string) $url);
        if (!$url || strlen($url) > 500 || preg_match('/[\s"\'<>\\\\`\x00-\x1f\x7f]/', $url)) {
            return "";
        }

        if (preg_match('/^http:\/\//i', $url)) {
            $url = "https://" . substr($url, 7);
        } else if (!preg_match('/^[a-z][a-z0-9+.\-]*:/i', $url)) {
            $url = "https://" . ltrim($url, "/");
        }

        if (!preg_match('/^https:\/\//i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return "";
        }

        $parts = parse_url($url) ?: array();
        $host = strtolower(get_array_value($parts, "host") ?? "");

        //no credentials (https://facebook.com@evil.com), no ip address or local host, only a public domain name
        if (isset($parts["user"]) || isset($parts["pass"]) || !preg_match('/^([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) {
            return "";
        }

        $domains = $platform ? get_array_value($platform, "domains") : null;
        if ($domains) {
            $valid_domain = false;
            foreach ($domains as $domain) {
                if ($host === $domain || substr($host, -strlen("." . $domain)) === "." . $domain) {
                    $valid_domain = true;
                    break;
                }
            }

            if (!$valid_domain) {
                return "";
            }
        }

        return $url;
    }

    //saved links of a user: key => url (all platforms, also the disabled ones)
    function get_user_links($row) {
        $links = array();
        if (!$row) {
            return $links;
        }

        foreach ($this->columns as $column) {
            if (isset($row->$column) && $row->$column) {
                $links[$column] = $row->$column;
            }
        }

        $other_links = isset($row->other_links) ? json_decode($row->other_links ?? "", true) : array();
        if ($other_links && is_array($other_links)) {
            foreach ($other_links as $key => $url) {
                if ($url && is_string($url)) {
                    $links[$key] = $url;
                }
            }
        }

        return $links;
    }

    //enabled platforms which have a valid link: [{platform, url}]
    function get_user_link_items($row) {
        $items = array();
        $links = $this->get_user_links($row);

        foreach ($this->get_platforms() as $key => $platform) {
            $url = $this->get_url(get_array_value($links, $key), $platform);
            if ($url) {
                $items[] = array("platform" => $platform, "url" => $url);
            }
        }

        return $items;
    }

    function get_user_links_html($row) {
        $html = "";
        foreach ($this->get_user_link_items($row) as $item) {
            $html .= $this->get_link_html($item["platform"], $item["url"]);
        }

        return $html;
    }

    //save the posted links (links[key] = url) of the enabled platforms, keep the others
    //returns an error message when a link is not valid, nothing is saved then
    function save_user_links($user_id, $posted_links) {
        $Social_links_model = model("App\Models\Social_links_model");
        $posted_links = is_array($posted_links) ? $posted_links : array();

        $row = $Social_links_model->get_one($user_id);
        $id = isset($row->id) ? $row->id : 0;

        $other_links = isset($row->other_links) ? json_decode($row->other_links ?? "", true) : array();
        $other_links = is_array($other_links) ? $other_links : array();

        $data = array();
        foreach ($this->get_platforms() as $key => $platform) {
            $value = get_array_value($posted_links, $key);
            $value = is_string($value) ? trim($value) : "";

            if ($value) {
                $value = $this->get_url($value, $platform);
                if (!$value) {
                    return $this->get_invalid_link_message($platform);
                }
            }

            if (in_array($key, $this->columns)) {
                $data[$key] = $value;
            } else if ($value) {
                $other_links[$key] = $value;
            } else {
                unset($other_links[$key]);
            }
        }

        $data["other_links"] = $other_links ? json_encode($other_links) : "";
        $data["user_id"] = $user_id;
        $data["id"] = $id ? $id : $user_id;

        $Social_links_model->ci_save($data, $id);
        return "";
    }

    function get_invalid_link_message($platform) {
        $domains = get_array_value($platform, "domains");
        $example = $domains ? "https://" . $domains[0] . "/..." : "https://...";
        return sprintf(app_lang("invalid_social_link"), esc($platform["title"]), $example);
    }
}
