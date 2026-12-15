<?php

//footer brand links: [{social_link_type, social_link_url}], platforms come from Settings > Setup > Social links
$social_links_library = new \App\Libraries\Social_links();
$links = "";

if ($social_links && is_array($social_links)) {
    foreach ($social_links as $social_link) {
        $type = strtolower($social_link->social_link_type ?? "");
        $address = $social_link->social_link_url ?? "";
        if (!$address) {
            continue;
        }

        //custom links added in the footer settings before the social link platforms existed
        if ($type === "custom") {
            if ($social_links_library->is_valid_icon_name($social_link->icon_name ?? "")) {
                $platform = array("title" => $social_link->title ?? "", "icon_type" => "file", "icon" => $social_link->icon_name);
                $links .= $social_links_library->get_link_html($platform, $address);
            }
            continue;
        }

        $platform = $social_links_library->get_platform($type);
        if ($platform && $platform["enabled"]) {
            $links .= $social_links_library->get_link_html($platform, $address);
        }
    }
}

echo $links;
