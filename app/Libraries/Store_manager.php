<?php

namespace App\Libraries;

/**
 * Store helpers shared by Store, Orders, Items, Payment_processor and Hooks:
 * buyer inputs (checkout fields) of items, billing cycle of recurring items,
 * cart item data and the delivery of an order after payment (digital files,
 * delivery notes and subscriptions for recurring items).
 * Also keeps the plugin data of items (ex: a Paddle price id) and copies it to the cart/order items.
 */
class Store_manager {

    private static $checkout_field_types = array("text", "textarea", "number", "select");

    /*
     * checkout fields of an item: [["title" => "", "type" => "text", "options" => "a,b", "required" => 1], ...]
     * select fields may have "default" (preselected option) and "option_rates" (["option" => rate]: the item rate when that option is chosen, ex: license types)
     * $include_plugin_fields: plugins can add fields with the app_filter_store_item_checkout_fields filter (ex: a license type select),
     * false = only the fields saved on the item (item form)
     */

    public static function get_checkout_fields($item_info, $include_plugin_fields = true) {
        $checkout_fields = isset($item_info->checkout_fields) ? $item_info->checkout_fields : "";
        $checkout_fields = $checkout_fields ? json_decode($checkout_fields, true) : array();
        if (!is_array($checkout_fields)) {
            $checkout_fields = array();
        }

        if ($include_plugin_fields) {
            $checkout_fields = app_hooks()->apply_filters("app_filter_store_item_checkout_fields", $checkout_fields, array("item_info" => $item_info));
            if (!is_array($checkout_fields)) {
                return array();
            }
        }

        $fields = array();
        foreach ($checkout_fields as $field) {
            if (!is_array($field)) {
                continue;
            }

            $title = trim((string) get_array_value($field, "title"));
            if (!$title) {
                continue;
            }

            $type = get_array_value($field, "type");
            $clean_field = array(
                "title" => $title,
                "type" => in_array($type, self::$checkout_field_types) ? $type : "text",
                "options" => trim((string) get_array_value($field, "options")),
                "placeholder" => trim((string) get_array_value($field, "placeholder")),
                "required" => get_array_value($field, "required") ? 1 : 0
            );

            if ($clean_field["type"] === "select") {
                $select_options = self::get_checkout_field_options($clean_field);

                $default = trim((string) get_array_value($field, "default"));
                if ($default !== "" && in_array($default, $select_options)) {
                    $clean_field["default"] = $default;
                }

                $option_rates = array();
                $posted_rates = get_array_value($field, "option_rates");
                foreach (is_array($posted_rates) ? $posted_rates : array() as $option => $rate) {
                    if (in_array((string) $option, $select_options) && is_numeric($rate) && $rate >= 0) {
                        $option_rates[(string) $option] = $rate * 1;
                    }
                }

                if ($option_rates) {
                    $clean_field["option_rates"] = $option_rates;
                }
            }

            $fields[] = $clean_field;
        }

        return $fields;
    }

    public static function get_checkout_field_options($field) {
        $options = array();
        foreach (explode(",", get_array_value($field, "options")) as $option) {
            $option = trim($option);
            if ($option !== "") {
                $options[] = $option;
            }
        }

        return $options;
    }

    //prepare the checkout fields json from the item form
    public static function prepare_checkout_fields_from_post($request) {
        $titles = $request->getPost("checkout_field_title");
        if (!is_array($titles)) {
            return "";
        }

        $types = $request->getPost("checkout_field_type");
        $options = $request->getPost("checkout_field_options");
        $placeholders = $request->getPost("checkout_field_placeholder");
        $required = $request->getPost("checkout_field_required");

        $fields = array();
        foreach ($titles as $key => $title) {
            $title = trim((string) $title);
            if (!$title) {
                continue;
            }

            $type = get_array_value($types, $key);
            $fields[] = array(
                "title" => clean_data($title),
                "type" => in_array($type, self::$checkout_field_types) ? $type : "text",
                "options" => clean_data(trim((string) get_array_value($options, $key))),
                "placeholder" => clean_data(trim((string) get_array_value($placeholders, $key))),
                "required" => get_array_value($required, $key) ? 1 : 0
            );
        }

        return $fields ? json_encode($fields) : "";
    }

    /**
     * validate the submitted buyer inputs of an item
     * @return array ["values" => [["title" => "", "value" => ""]], "error" => ""]
     */
    public static function prepare_checkout_field_values($item_info, $posted_values) {
        $values = array();
        $posted_values = is_array($posted_values) ? $posted_values : array();

        foreach (self::get_checkout_fields($item_info) as $index => $field) {
            $value = trim((string) get_array_value($posted_values, $index));
            $title = get_array_value($field, "title");

            if ($value === "") {
                if (get_array_value($field, "required")) {
                    return array("values" => array(), "error" => $title . ": " . app_lang("field_required"));
                }
                continue;
            }

            $type = get_array_value($field, "type");
            if ($type === "number" && !is_numeric($value)) {
                return array("values" => array(), "error" => $title . ": " . app_lang("enter_a_number"));
            }

            if ($type === "select" && !in_array($value, self::get_checkout_field_options($field))) {
                return array("values" => array(), "error" => $title . ": " . app_lang("field_required"));
            }

            $values[] = array("title" => $title, "value" => clean_data(mb_substr($value, 0, 1000)));
        }

        return array("values" => $values, "error" => "");
    }

    public static function get_options_array($options_json) {
        if (!$options_json) {
            return array();
        }

        $options = json_decode($options_json, true);
        return is_array($options) ? $options : array();
    }

    //"Title: value" lines, used in invoice/subscription item descriptions
    public static function get_options_text($options_json) {
        $lines = array();
        foreach (self::get_options_array($options_json) as $option) {
            $lines[] = get_array_value($option, "title") . ": " . get_array_value($option, "value");
        }

        return implode("\n", $lines);
    }

    public static function get_options_html($options_json, $class = "text-off") {
        $html = "";
        foreach (self::get_options_array($options_json) as $option) {
            $html .= "<div class='$class'>" . get_array_value($option, "title") . ": <span class='text-default'>" . get_array_value($option, "value") . "</span></div>";
        }

        return $html;
    }

    //description with the buyer inputs, used when copying order items to invoices/subscriptions
    public static function get_description_with_options($order_item) {
        $description = isset($order_item->description) ? $order_item->description : "";
        $options_text = self::get_options_text(isset($order_item->options) ? $order_item->options : "");
        if ($options_text) {
            $description = $description ? ($description . "\n" . $options_text) : $options_text;
        }

        return $description;
    }

    /*
     * store image ratios (setting store_image_ratio, "" = 16:9) => recommended image size.
     * Used by the store grid, the item details gallery, the cart and checkout thumbnails, the image is always shown in full.
     */
    public static function get_image_ratios() {
        return array(
            "16:9" => "1600 × 900 px",
            "3:2" => "1500 × 1000 px",
            "4:3" => "1600 × 1200 px",
            "1:1" => "1200 × 1200 px",
            "3:4" => "1200 × 1600 px"
        );
    }

    public static function get_image_ratio() {
        $ratio = get_setting("store_image_ratio");
        return ($ratio && array_key_exists($ratio, self::get_image_ratios())) ? $ratio : "16:9";
    }

    //class for the page wrapper and thumbnails, 16:9 is the default css
    public static function get_image_ratio_class() {
        $ratio = self::get_image_ratio();
        return $ratio === "16:9" ? "" : ("store-image-ratio-" . str_replace(":", "-", $ratio));
    }

    //store grid columns on wide screens: setting store_grid_columns "" = 4 (default) or "3"
    public static function get_grid_columns() {
        return get_setting("store_grid_columns") === "3" ? 3 : 4;
    }

    //column class of a store grid card (phones 1, tablets 2, desktop 3, wide screens 4 when set)
    public static function get_grid_column_class() {
        return "col-12 col-sm-6 col-lg-4" . (self::get_grid_columns() === 4 ? " col-xxl-3" : "");
    }

    /*
     * banner on top of the store page, same for staff, clients and visitors.
     * Setting store_banner_type: "" = image (banner_image_on_public_store), "html" = store_banner_html, "none".
     * Setting store_banner_width: "" = same width as the items, "full" = edge to edge on top of the page.
     * Returns array("type" => "image"|"html", "content" => image url|html, "full_width" => bool) or an empty array.
     */
    public static function get_store_banner() {
        $banner_type = get_setting("store_banner_type");
        $full_width = get_setting("store_banner_width") === "full";

        if ($banner_type === "html") {
            $html = trim((string) get_setting("store_banner_html"));
            //the html is placed in a <template>, it can't close it
            $html = preg_replace('#</?template\b[^>]*>#i', "", $html);
            return $html ? array("type" => "html", "content" => $html, "full_width" => $full_width) : array();
        }

        if (!$banner_type && get_setting("banner_image_on_public_store")) {
            return array("type" => "image", "content" => get_file_from_setting("banner_image_on_public_store", false, get_setting("timeline_file_path")), "full_width" => $full_width);
        }

        return array();
    }

    /*
     * custom banner html: cleaned like other rich html, the <style> blocks are kept with only safe css (clean_data).
     * The banner is shown in a shadow root, so the css stays inside it.
     */
    public static function clean_banner_html($html) {
        return trim(clean_data((string) $html, true));
    }

    /*
     * buy button: setting store_page_button = "" add to cart (default) or buy_now, the same button on the store grid
     * and the item details modal/page. Buy now adds the item to the cart and opens the checkout page.
     */
    public static function get_store_page_button() {
        return get_setting("store_page_button") === "buy_now" ? "buy_now" : "add_to_cart";
    }

    /*
     * order note: setting disable_order_note = "1" hides the note and the attachments of the checkout page for clients and visitors,
     * staff always can add them. The Your details section isn't shown to signed in clients when it has nothing else (custom fields).
     */
    public static function is_order_note_enabled($login_user = null) {
        if ($login_user && isset($login_user->user_type) && $login_user->user_type === "staff") {
            return true;
        }

        return get_setting("disable_order_note") ? false : true;
    }

    /*
     * paused checkout (maintenance, upgrade running in background): setting store_checkout_paused = "1",
     * store_checkout_paused_until = UTC date time (optional, the checkout opens again after it),
     * store_checkout_paused_message = custom text (optional). Clients and visitors can browse and use the cart,
     * but can't place orders or start order payments. Staff are never blocked (they can test the store).
     */
    public static function is_checkout_paused($login_user = null) {
        if ($login_user && isset($login_user->user_type) && $login_user->user_type === "staff") {
            return false;
        }

        return self::is_checkout_paused_for_clients();
    }

    public static function is_checkout_paused_for_clients() {
        if (!get_setting("store_checkout_paused")) {
            return false;
        }

        $paused_until = self::get_checkout_paused_until();
        if ($paused_until && $paused_until <= get_current_utc_time()) {
            return false; //time is over
        }

        return true;
    }

    //UTC date time or ""
    public static function get_checkout_paused_until() {
        $paused_until = (string) get_setting("store_checkout_paused_until");
        return is_date_exists($paused_until) && strtotime($paused_until) ? date("Y-m-d H:i:s", strtotime($paused_until)) : "";
    }

    public static function get_checkout_paused_message() {
        $message = trim((string) get_setting("store_checkout_paused_message"));
        return $message ? $message : app_lang("store_checkout_paused_default_message");
    }

    /* cart of a visitor who signs in later */

    //the cart cookie of this browser (set by the store for every visitor)
    public static function get_cart_cookie_hash() {
        helper('cookie');
        $cookie_hash = get_cookie("cookie_hash_of_store");
        return is_string($cookie_hash) ? $cookie_hash : "";
    }

    /*
     * move the guest cart rows of this browser to the signed in user, so the cart follows the account.
     * An item which is already in the user's cart gets the guest quantity added (items without buyer inputs only).
     */
    public static function claim_guest_cart_items($user_id, $cookie_hash) {
        if (!$user_id || !$cookie_hash) {
            return false;
        }

        $Order_items_model = model("App\Models\Order_items_model");
        $Items_model = model("App\Models\Items_model");

        $guest_items = $Order_items_model->get_all_where(array("created_by" => 0, "created_by_hash" => $cookie_hash, "order_id" => 0, "deleted" => 0))->getResult();
        if (!$guest_items) {
            return false;
        }

        $user_items = $Order_items_model->get_all_where(array("created_by" => $user_id, "order_id" => 0, "deleted" => 0))->getResult();

        foreach ($guest_items as $guest_item) {
            $existing_item = null;
            if ($guest_item->item_id && !$guest_item->options) {
                foreach ($user_items as $user_item) {
                    if ($user_item->item_id == $guest_item->item_id && !$user_item->options) {
                        $existing_item = $user_item;
                        break;
                    }
                }
            }

            if ($existing_item) {
                $item_info = $Items_model->get_one($existing_item->item_id);
                $quantity = self::get_valid_quantity($existing_item->quantity + $guest_item->quantity, $item_info);
                $save_data = array("quantity" => $quantity, "total" => $existing_item->rate * $quantity);
                $Order_items_model->ci_save($save_data, $existing_item->id);
                $Order_items_model->delete($guest_item->id);
            } else {
                $save_data = array("created_by" => $user_id);
                $Order_items_model->ci_save($save_data, $guest_item->id);
            }
        }

        return true;
    }

    //the store page which is open now (store grid/item page), visitors come back to it after signing in/up
    public static function get_store_return_url() {
        if (!get_setting("module_order")) {
            return "";
        }

        $uri = trim(uri_string(), "/");
        if ($uri === "store" || strpos($uri, "store/item/") === 0 || $uri === "store/process_order") {
            return get_uri($uri);
        }

        return "";
    }

    //a new visitor of this browser shouldn't see the cart of the user who signed out
    public static function forget_cart_cookie() {
        $cookie_config = config("Cookie");
        $cookie_name = $cookie_config->prefix . "cookie_hash_of_store";
        if (!isset($_COOKIE[$cookie_name])) {
            return;
        }

        //the sign out redirects with exit, so the cookie is removed directly (not with the CI response)
        setcookie($cookie_name, "", array(
            "expires" => time() - 3600,
            "path" => $cookie_config->path,
            "domain" => $cookie_config->domain,
            "secure" => $cookie_config->secure,
            "httponly" => $cookie_config->httponly,
            "samesite" => $cookie_config->samesite
        ));
    }

    //a medium size which is sharp on phones, tablets and large (retina) screens but not too heavy
    public static function get_recommended_image_size() {
        return get_array_value(self::get_image_ratios(), self::get_image_ratio());
    }

    /*
     * item page url: store/item/<slug>/<id>. The slug is made from the title only for people and search engines,
     * the page is found by the id, so an old or wrong slug still opens the item (store/item/<id> too).
     */
    public static function get_item_slug($title) {
        $slug = strip_tags(html_entity_decode((string) $title, ENT_QUOTES, "UTF-8"));

        //ascii only, the uri can't have other characters (App::$permittedURIChars)
        if (function_exists("transliterator_transliterate")) {
            $transliterated = transliterator_transliterate("Any-Latin; Latin-ASCII", $slug);
            $slug = $transliterated !== false ? $transliterated : $slug;
        } else {
            helper("text");
            $slug = convert_accented_characters($slug);
        }

        $slug = strtolower(trim(preg_replace("/[^A-Za-z0-9]+/", "-", $slug), "-"));
        if (strlen($slug) > 80) {
            $slug = rtrim(substr($slug, 0, 80), "-");
        }

        return $slug ? $slug : "item";
    }

    //$item: item row or id
    public static function get_item_url($item, $anchor = "") {
        if (!is_object($item)) {
            $item = $item ? model("App\Models\Items_model")->get_one($item) : null;
        }

        if (!($item && isset($item->id) && $item->id)) {
            return get_uri("store");
        }

        return get_uri("store/item/" . self::get_item_slug($item->title) . "/" . $item->id) . ($anchor ? "#" . $anchor : "");
    }

    /*
     * plugin data: extra values of plugins, saved as json grouped by plugin, ex: {"paddle": {"price_id": "pri_01", "license_type": "single"}}
     * items.plugin_data is copied to order_items.plugin_data when the item is added to the cart and kept in sync until the order is placed.
     */

    //decoded plugin data of a row (item, order item) or json. Pass $plugin (and $key) to get one part of it.
    public static function get_plugin_data($row_or_json, $plugin = "", $key = "") {
        $json = is_object($row_or_json) ? (isset($row_or_json->plugin_data) ? $row_or_json->plugin_data : "") : $row_or_json;
        $data = is_array($json) ? $json : ($json ? json_decode($json, true) : array());
        $data = is_array($data) ? $data : array();

        if ($plugin) {
            $data = get_array_value($data, $plugin);
            if ($key) {
                return is_array($data) ? get_array_value($data, $key) : null;
            }

            return is_array($data) ? $data : array();
        }

        return $data;
    }

    //keeps valid keys and cleaned values only: plugin => [key => value], values can be scalars or arrays of scalars
    public static function clean_plugin_data($data, $depth = 0) {
        $clean = array();
        if (!is_array($data) || $depth > 2) {
            return $clean;
        }

        foreach ($data as $key => $value) {
            if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', (string) $key)) {
                continue;
            }

            if (is_array($value)) {
                if ($depth === 0 || $depth === 1) {
                    $value = self::clean_plugin_data($value, $depth + 1);
                    if ($value || $depth === 0) {
                        $clean[$key] = $value;
                    }
                }
            } else if (is_scalar($value) || is_null($value)) {
                if ($depth === 0) {
                    continue; //first level is the plugin name, it holds an array
                }

                $clean[$key] = is_string($value) ? clean_data(mb_substr($value, 0, 2000)) : $value;
            }
        }

        return $clean;
    }

    public static function encode_plugin_data($data) {
        $data = self::clean_plugin_data($data);
        foreach ($data as $plugin => $values) {
            if (!$values) {
                unset($data[$plugin]);
            }
        }

        return $data ? json_encode($data) : "";
    }

    /*
     * plugin data of an item from the item form.
     * plugins add fields with the app_hook_item_modal_form_extension (any item) or app_hook_item_modal_form_store_options (store block) action,
     * named plugin_data[<plugin>][<key>],
     * the posted parts replace the saved parts of the same plugins, the data of other plugins is kept.
     * The app_filter_item_plugin_data filter can validate or change it before saving.
     */
    //staff link to the store options modal of an item, the modal title shows the item name
    public static function get_store_options_modal_anchor($item_info, $text, $attributes = array()) {
        $attributes["title"] = app_lang("store_options");
        $attributes["data-post-id"] = $item_info->id;
        //the modal title is set as html, so the item name is escaped twice
        $attributes["data-modal-title"] = esc(esc(app_lang("store_options") . " - " . $item_info->title));

        return modal_anchor(get_uri("items/store_modal_form"), $text, $attributes);
    }

    public static function prepare_item_plugin_data_from_post($request, $item_info = null) {
        $data = self::get_plugin_data($item_info);

        $posted = $request->getPost("plugin_data");
        if (is_array($posted)) {
            //per key, the item form and the store options form post different fields of a plugin
            foreach (self::clean_plugin_data($posted) as $plugin => $values) {
                $saved_values = (isset($data[$plugin]) && is_array($data[$plugin])) ? $data[$plugin] : array();
                $data[$plugin] = array_merge($saved_values, $values);
            }
        }

        $data = app_hooks()->apply_filters("app_filter_item_plugin_data", $data, array(
            "item_id" => ($item_info && isset($item_info->id)) ? $item_info->id : 0,
            "item_info" => $item_info,
            "posted_data" => is_array($posted) ? $posted : array()
        ));

        return self::encode_plugin_data($data);
    }

    /*
     * plugin data of a cart/order item, the item's plugin data by default.
     * The app_filter_store_order_item_plugin_data filter can change it per order item, ex: by the buyer inputs.
     */
    public static function get_order_item_plugin_data($item_info, $options = array(), $quantity = 1) {
        $data = app_hooks()->apply_filters("app_filter_store_order_item_plugin_data", self::get_plugin_data($item_info), array(
            "item_info" => $item_info,
            "options" => is_array($options) ? $options : array(), //buyer inputs: [["title" => "", "value" => ""]]
            "quantity" => $quantity
        ));

        return self::encode_plugin_data($data);
    }

    /*
     * extra link buttons under the buy buttons of the item details (page and modal), ex: Live preview, Docs, Support.
     * Plugins add them with the app_filter_store_item_details_buttons filter, usually from links saved in the item's plugin data:
     * ["title" => "Live preview", "url" => "https://...", "icon" => "eye", "new_tab" => true, "style" => "default", "full_width" => false, "sort" => 10]
     * style: default, primary, info, success, warning, danger, dark or a light tint soft-<blue|indigo|sky|teal|coral|orange|amber|violet|slate>
     * title and url are required, url must be http(s), mailto, tel or a path of this app (/store/... → get_uri).
     * "show_media" => true: no url needed, the button opens the item's images and videos (uploaded + video links) in the fullscreen file viewer (skipped when the item has none), ex: Screenshots.
     * $context = page or modal
     */
    public static function get_item_details_buttons($item_info, $context = "page") {
        if (!($item_info && isset($item_info->id))) {
            return array();
        }

        $buttons = app_hooks()->apply_filters("app_filter_store_item_details_buttons", array(), array(
            "item_id" => $item_info->id,
            "item_info" => $item_info,
            "plugin_data" => self::get_plugin_data($item_info),
            "context" => $context
        ));

        $clean_buttons = array();
        if (!is_array($buttons)) {
            return $clean_buttons;
        }

        $item_media = null;
        foreach ($buttons as $button) {
            if (!is_array($button)) {
                continue;
            }

            $title = trim(strip_tags((string) get_array_value($button, "title")));
            $media = array();
            if (get_array_value($button, "show_media")) {
                if ($item_media === null) {
                    $item_media = self::get_item_viewer_media($item_info);
                }

                $media = $item_media;
                if (!$media) {
                    continue;
                }

                $button["url"] = $media[0]["url"];
                $button["new_tab"] = false;
            }

            $url = trim((string) get_array_value($button, "url"));
            if (!$title || !preg_match('~^(https?://|mailto:|tel:|/(?![/\\\\]))~i', $url)) {
                continue;
            }

            if (strpos($url, "/") === 0) {
                $url = get_uri(ltrim($url, "/"));
            }

            $is_external = (bool) preg_match('~^https?://~i', $url) && strpos($url, base_url()) !== 0;
            $new_tab = array_key_exists("new_tab", $button) ? (bool) $button["new_tab"] : $is_external;
            $style = get_array_value($button, "style");
            $icon = (string) get_array_value($button, "icon");

            $clean_buttons[] = array(
                "title" => $title,
                "url" => $url,
                "icon" => preg_match('/^[a-z0-9\-]{1,40}$/', $icon) ? $icon : "",
                "new_tab" => $new_tab,
                "style" => in_array($style, array("default", "primary", "info", "success", "warning", "danger", "dark")) || preg_match('/^soft-(blue|indigo|sky|teal|coral|orange|amber|violet|slate)$/', (string) $style) ? $style : "default",
                "full_width" => (bool) get_array_value($button, "full_width"),
                "sort" => (int) (get_array_value($button, "sort") ?? 100),
                "media" => $media
            );
        }

        usort($clean_buttons, function ($a, $b) {
            return $a["sort"] <=> $b["sort"];
        });

        return $clean_buttons;
    }

    //images + videos of an item for the fullscreen file viewer (app-modal), in display order:
    //[["type" => image|video|embed (viewer data-type), "url" => link of the button, "content_url" => what the viewer shows, "title" => ""]]
    private static function get_item_viewer_media($item_info) {
        $list = array();
        foreach (Item_media::get_media_list(isset($item_info->files) ? $item_info->files : "") as $media) {
            $is_link = $media["type"] === "video_url";
            $content_url = $is_link ? $media["embed_url"] : $media["url"];
            if ($content_url) {
                $list[] = array("type" => $is_link ? "embed" : $media["type"], "url" => $media["url"], "content_url" => $content_url, "title" => $media["title"]);
            }
        }

        return $list;
    }

    //recurring items are billed with subscriptions
    public static function can_sell_recurring_items() {
        return get_setting("module_subscription") ? true : false;
    }

    public static function get_billing_cycle_text($info) {
        if (!self::can_sell_recurring_items()) {
            return "";
        }

        if (!(isset($info->recurring) && $info->recurring && $info->repeat_every && $info->repeat_type)) {
            return "";
        }

        $repeat_every = $info->repeat_every * 1;
        $single_period_keys = array("days" => "billed_daily", "weeks" => "billed_weekly", "months" => "billed_monthly", "years" => "billed_yearly");
        if ($repeat_every === 1 && isset($single_period_keys[$info->repeat_type])) {
            $text = app_lang($single_period_keys[$info->repeat_type]);
        } else {
            $text = sprintf(app_lang("billed_every"), $repeat_every . " " . strtolower(app_lang("interval_" . $info->repeat_type)));
        }

        $no_of_cycles = isset($info->no_of_cycles) ? $info->no_of_cycles * 1 : 0;
        if ($no_of_cycles > 0) {
            $text .= " · " . sprintf(app_lang("total_payments_count"), $no_of_cycles);
        }

        return $text;
    }

    //old price of an item on offer, 0 when there is no offer (the old price must be higher than the rate)
    public static function get_item_old_rate($item_info) {
        $old_rate = isset($item_info->old_rate) ? (float) $item_info->old_rate : 0;
        return $old_rate > (float) $item_info->rate ? $old_rate : 0;
    }

    //the old price with a line through, shown before the rate in the store grid, item modal and details page
    public static function get_item_old_rate_html($item_info, $extra_class = "") {
        $old_rate = self::get_item_old_rate($item_info);
        return $old_rate ? "<del class='store-old-price text-off $extra_class'>" . to_currency($old_rate) . "</del>" : "";
    }

    /*
     * wishlist heart of the store cards: "client" = signed in client contact (can mark), "visitor" = sees the heart, a click opens the sign in page,
     * "manager" = staff who manage the store see how many users marked the item, "" = nothing (other staff)
     */
    private static $wishlist_mode = null;

    //setting enable_store_wishlist (store settings): hearts on the store cards + item page, Wishlist client widget
    public static function is_wishlist_enabled() {
        return get_setting("enable_store_wishlist") ? true : false;
    }

    public static function get_wishlist_mode() {
        if (self::$wishlist_mode !== null) {
            return self::$wishlist_mode;
        }

        $login_user = \App\Controllers\Security_Controller::get_shared_login_user();
        if (!self::is_wishlist_enabled()) {
            self::$wishlist_mode = "";
        } else if (!($login_user && isset($login_user->id) && $login_user->id)) {
            self::$wishlist_mode = "visitor";
        } else if ($login_user->user_type === "client") {
            self::$wishlist_mode = "client";
        } else if (Store_feedback::is_manager($login_user)) {
            self::$wishlist_mode = "manager";
        } else {
            self::$wishlist_mode = "";
        }

        return self::$wishlist_mode;
    }

    //Items_model::get_details options for the wishlist of the store cards
    public static function get_wishlist_query_options() {
        $mode = self::get_wishlist_mode();
        if ($mode === "client") {
            return array("wishlist_user_id" => \App\Controllers\Security_Controller::get_shared_login_user()->id);
        } else if ($mode === "manager") {
            return array("with_wishlist_count" => true);
        }

        return array();
    }

    //heart button (clients, visitors) or the wishlist count (managers) on the item image of a store card
    public static function get_wishlist_button_html($item_info, $extra_class = "") {
        $mode = self::get_wishlist_mode();

        if ($mode === "manager") {
            $count = isset($item_info->wishlist_count) ? (int) $item_info->wishlist_count : 0;
            if (!$count) {
                return "";
            }

            $title = app_lang("wishlist") . ": " . $count;
            return "<span class='" . trim("store-wishlist-count $extra_class") . "' title='$title' aria-label='$title'><i data-feather='heart' class='icon-14'></i><span>$count</span></span>";
        } else if ($mode === "client" || $mode === "visitor") {
            $is_wishlisted = isset($item_info->is_wishlisted) && $item_info->is_wishlisted;
            $title = app_lang($is_wishlisted ? "remove_from_wishlist" : "add_to_wishlist");
            $class = implode(" ", array_filter(array("store-wishlist-btn", $extra_class, $is_wishlisted ? "active" : "")));
            return "<button type='button' class='$class' data-item_id='" . (int) $item_info->id . "' data-mode='$mode' title='$title' aria-label='$title' aria-pressed='" . ($is_wishlisted ? "true" : "false") . "'><i data-feather='heart' class='icon-16'></i></button>";
        }

        return "";
    }

    /**
     * loading attributes of a store grid card image: the first cards of the page load right away (the first one
     * first), all others (and every card loaded by ajax: load more, filters) only when scrolled near
     */
    public static function get_grid_image_loading_attributes() {
        static $count = 0;

        $count++;
        if ($count > 4 || service("request")->isAJAX()) {
            return "loading='lazy' decoding='async'";
        }

        return $count === 1 ? "fetchpriority='high'" : "";
    }

    //store page shows the items in sections, one per category (category sort value)
    public static function is_grouped_by_category() {
        return get_setting("show_store_items_by_category") ? true : false;
    }

    public static function is_featured_items_enabled() {
        return get_setting("enable_store_featured_items") ? true : false;
    }

    //featured item ids in the order set on the store settings page (setting = comma separated ids)
    public static function get_featured_item_ids() {
        $ids = array();
        foreach (explode(",", (string) get_setting("store_featured_items")) as $id) {
            $id = (int) $id;
            if ($id > 0 && !in_array($id, $ids)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    public static function is_sales_count_enabled() {
        return get_setting("show_store_item_sales_count") ? true : false;
    }

    /*
     * sold quantity of the item in released orders, uses $item_info->sales_count when the query selected it (Items_model option with_sales_count).
     * plugins can change it with the app_filter_store_item_sales_count filter (ex: add the sales of an old platform).
     */
    public static function get_item_sales_count($item_info) {
        $sales_count = isset($item_info->sales_count) ? round($item_info->sales_count) : model("App\Models\Items_model")->get_sales_count($item_info->id);
        $sales_count = app_hooks()->apply_filters("app_filter_store_item_sales_count", $sales_count, array("item_info" => $item_info));
        return is_numeric($sales_count) ? max(0, (int) round($sales_count)) : 0;
    }

    //"1 sale", "25 sales" or "" when the setting is off or there is no sale yet
    public static function get_item_sales_count_text($item_info) {
        if (!self::is_sales_count_enabled()) {
            return "";
        }

        $sales_count = self::get_item_sales_count($item_info);
        if (!$sales_count) {
            return "";
        }

        return $sales_count == 1 ? app_lang("store_one_sale") : sprintf(app_lang("store_sales_count"), number_format($sales_count));
    }

    //sales count with a cart icon (grid card, item modal and page), "" when off or no sale
    public static function get_item_sales_count_html($item_info, $extra_class = "") {
        $text = self::get_item_sales_count_text($item_info);
        if (!$text) {
            return "";
        }

        return "<span class='store-sales-count text-off $extra_class'><i data-feather='shopping-cart' class='icon-14'></i> " . $text . "</span>";
    }

    //a visible label for the client side (store, cart, checkout)
    public static function get_billing_cycle_badge($info, $extra_class = "") {
        $text = self::get_billing_cycle_text($info);
        if (!$text) {
            return "";
        }

        return "<span class='badge store-billing-cycle-badge $extra_class'><i data-feather='refresh-cw' class='icon-14'></i> " . $text . "</span>";
    }

    //data of a new cart/order item from a library item
    public static function prepare_order_item_data_from_item($item_info, $options = array(), $quantity = 1) {
        $is_recurring = (self::can_sell_recurring_items() && $item_info->recurring && $item_info->repeat_every && $item_info->repeat_type) ? 1 : 0;
        $rate = self::get_order_item_rate($item_info, $options, $quantity);

        return array(
            "title" => $item_info->title,
            "description" => $item_info->description,
            "quantity" => $quantity,
            "unit_type" => $item_info->unit_type,
            "rate" => $rate,
            "total" => $rate * $quantity,
            "item_id" => $item_info->id,
            "options" => $options ? json_encode($options) : "",
            "recurring" => $is_recurring,
            "repeat_every" => $is_recurring ? $item_info->repeat_every : 0,
            "repeat_type" => $is_recurring ? $item_info->repeat_type : NULL,
            "no_of_cycles" => $is_recurring ? $item_info->no_of_cycles : 0,
            "plugin_data" => self::get_order_item_plugin_data($item_info, $options, $quantity)
        );
    }

    /*
     * unit price of a cart/order item, the item's rate by default.
     * The app_filter_store_order_item_rate filter can change it by the buyer inputs (ex: a license type with its own price).
     * The cart re-applies it on every load, so the price always follows the item and the chosen inputs.
     */
    public static function get_order_item_rate($item_info, $options = array(), $quantity = 1) {
        $rate = self::get_checkout_option_rate($item_info, $options);
        $rate = app_hooks()->apply_filters("app_filter_store_order_item_rate", $rate, array(
            "item_info" => $item_info,
            "options" => is_array($options) ? $options : array(), //buyer inputs: [["title" => "", "value" => ""]]
            "quantity" => $quantity
        ));

        return (is_numeric($rate) && $rate >= 0) ? $rate * 1 : $item_info->rate;
    }

    //item rate by the chosen select options which have a rate (checkout field option_rates), else the item rate
    public static function get_checkout_option_rate($item_info, $options = array()) {
        $chosen = array();
        foreach (is_array($options) ? $options : array() as $option) {
            $chosen[(string) get_array_value($option, "title")] = (string) get_array_value($option, "value");
        }

        foreach (self::get_checkout_fields($item_info) as $field) {
            $option_rates = get_array_value($field, "option_rates");
            $value = get_array_value($chosen, $field["title"]);
            if ($option_rates && $value !== null && isset($option_rates[$value])) {
                return $option_rates[$value];
            }
        }

        return $item_info->rate;
    }

    //validate quantity of cart/order items
    //buyers order whole units only (0.001 of an item would make it almost free), staff can enter fractions on their orders
    public static function get_valid_quantity($quantity, $item_info = null, $allow_fraction = false) {
        if ($item_info && isset($item_info->fixed_quantity) && $item_info->fixed_quantity) {
            return 1;
        }

        $quantity = is_numeric($quantity) ? $quantity * 1 : 0;
        if (!$allow_fraction) {
            $quantity = floor($quantity);
        }

        return ($quantity > 0 && $quantity <= 1000000) ? $quantity : 0;
    }

    /* order delivery */

    //an order is paid when it has an invoice (created for the order) without any due
    public static function is_order_paid($order_id) {
        //paid without an invoice (the provider of the payment method sends the invoice)
        if (self::is_order_paid_without_invoice($order_id)) {
            return true;
        }

        $Invoices_model = model("App\Models\Invoices_model");
        $invoices = $Invoices_model->get_all_where(array("order_id" => $order_id, "deleted" => 0))->getResult();

        foreach ($invoices as $invoice) {
            if ($invoice->status === "cancelled" || $invoice->type === "credit_note") {
                continue;
            }

            $summary = $Invoices_model->get_invoice_total_summary($invoice->id);
            if ($summary && $summary->invoice_total > 0 && $summary->balance_due <= 0.009) {
                return true;
            }
        }

        return false;
    }

    public static function is_order_paid_without_invoice($order_info) {
        if (!is_object($order_info)) {
            $order_info = model("App\Models\Orders_model")->get_one($order_info);
        }

        return ($order_info && $order_info->id && $order_info->paid_at) ? true : false;
    }

    public static function release_order_if_paid($order_id) {
        if ($order_id && self::is_order_paid($order_id)) {
            return self::release_order($order_id);
        }
    }

    //release the deliverables of an order and start the subscriptions of recurring items
    public static function release_order($order_id) {
        $Orders_model = model("App\Models\Orders_model");
        $order_info = $Orders_model->get_one($order_id);
        if (!$order_info->id || $order_info->deleted) {
            return false;
        }

        //one release of an order at a time (ex: the payment and an admin at once)
        $lock = self::_lock_order_release($order_id);
        if (!$lock) {
            return false; //another request is still releasing it (or no database lock): not released by this call
        }

        try {
            $order_info = $Orders_model->get_one($order_id); //read again with the lock
            $is_new_release = !$order_info->delivered_at;

            self::create_subscriptions_of_order($order_info);

            if ($is_new_release) {
                //plugins deliver their part first (ex: the license keys of the order items), then the order is marked released.
                //When the server stops in between, delivered_at stays empty and the next release (ex: the payment retry) runs the hook
                //again, so a hook must skip what it did already. The hook gets the order as released (with delivered_at).
                $delivered_at = get_current_utc_time();
                $released_order_info = clone $order_info;
                $released_order_info->delivered_at = $delivered_at;
                try {
                    app_hooks()->do_action("app_hook_store_order_released", array("order_id" => $order_id, "order_info" => $released_order_info));
                } catch (\Exception $ex) {
                    log_message("error", "[ERROR] {exception}", array("exception" => $ex));
                }

                $save_data = array("delivered_at" => $delivered_at);
                $Orders_model->ci_save($save_data, $order_id);
            }
        } finally {
            self::_unlock_order_release($lock);
        }

        return true;
    }

    //database lock (freed by the database when the request dies), returns the lock name or "" when another request holds it
    private static function _lock_order_release($order_id) {
        try {
            $db = db_connect("default");
            $lock_name = "rise_order_release_" . md5($db->database . $db->getPrefix() . (int) $order_id);
            $row = $db->query("SELECT GET_LOCK(" . $db->escape($lock_name) . ", 10) AS locked")->getRow();
            return ($row && $row->locked == 1) ? $lock_name : "";
        } catch (\Throwable $ex) {
            log_message("error", "Order release lock failed: " . $ex->getMessage());
        }

        return "";
    }

    private static function _unlock_order_release($lock_name) {
        try {
            if ($lock_name) {
                db_connect("default")->query("SELECT RELEASE_LOCK(" . db_connect("default")->escape($lock_name) . ")");
            }
        } catch (\Throwable $ex) {
            log_message("error", "Order release unlock failed: " . $ex->getMessage());
        }
    }

    public static function create_subscriptions_of_order($order_info) {
        if (!self::can_sell_recurring_items()) {
            return false;
        }

        //the provider of an order paid without invoice bills the renewals itself, the app subscriptions would create invoices
        $create_subscriptions = !self::is_order_paid_without_invoice($order_info);
        try {
            $create_subscriptions = app_hooks()->apply_filters("app_filter_create_subscriptions_of_order", $create_subscriptions, array("order_info" => $order_info));
        } catch (\Exception $ex) {
            log_message("error", "[ERROR] {exception}", array("exception" => $ex));
        }

        if (!$create_subscriptions) {
            return false;
        }

        $Order_items_model = model("App\Models\Order_items_model");
        $Subscriptions_model = model("App\Models\Subscriptions_model");
        $Subscription_items_model = model("App\Models\Subscription_items_model");

        $order_items = $Order_items_model->get_all_where(array("order_id" => $order_info->id, "deleted" => 0, "recurring" => 1, "subscription_id" => 0))->getResult();
        $today = get_today_date();

        foreach ($order_items as $order_item) {
            if (!($order_item->repeat_every && $order_item->repeat_type)) {
                continue;
            }

            //the order invoice paid the first cycle
            $no_of_cycles = 0;
            if ($order_item->no_of_cycles) {
                $no_of_cycles = $order_item->no_of_cycles - 1;
                if ($no_of_cycles < 1) {
                    continue;
                }
            }

            $options_text = self::get_options_text($order_item->options);
            $first_option = get_array_value(get_array_value(self::get_options_array($order_item->options), 0), "value");

            $subscription_data = array(
                "title" => $order_item->title . ($first_option ? " - " . $first_option : ""),
                "type" => "app",
                "client_id" => $order_info->client_id,
                "bill_date" => $today,
                "next_recurring_date" => add_period_to_date($today, $order_item->repeat_every, $order_item->repeat_type),
                "repeat_every" => $order_item->repeat_every,
                "repeat_type" => $order_item->repeat_type,
                "no_of_cycles" => $no_of_cycles,
                "tax_id" => $order_info->tax_id,
                "tax_id2" => $order_info->tax_id2,
                "company_id" => $order_info->company_id ? $order_info->company_id : get_default_company_id(),
                "note" => app_lang("order") . ": " . $order_info->display_id,
                "status" => "active",
                "files" => serialize(array())
            );

            $subscription_data = array_merge($subscription_data, get_next_display_id("subscription"));
            $subscription_id = $Subscriptions_model->ci_save($subscription_data);
            if (!$subscription_id) {
                continue;
            }

            $subscription_item_data = array(
                "subscription_id" => $subscription_id,
                "title" => $order_item->title,
                "description" => $options_text ? $options_text : ($order_item->description ? $order_item->description : ""),
                "quantity" => $order_item->quantity,
                "unit_type" => $order_item->unit_type,
                "rate" => $order_item->rate,
                "total" => $order_item->total,
                "item_id" => $order_item->item_id
            );
            $Subscription_items_model->ci_save($subscription_item_data);

            $save_data = array("subscription_id" => $subscription_id);
            $Order_items_model->ci_save($save_data, $order_item->id);

            log_notification("subscription_started", array("subscription_id" => $subscription_id, "invoice_id" => 0), "0");
        }
    }

    /**
     * deliverables of an order
     * @return array of ["order_item" => obj, "note" => html, "delivery_note" => html, "files" => [], "subscription_id" => 0]
     */
    //the store order of a subscription created from a recurring order item
    public static function get_order_of_subscription($subscription_id) {
        if (!$subscription_id) {
            return null;
        }

        $Order_items_model = model("App\Models\Order_items_model");
        $order_item = $Order_items_model->get_one_where(array("subscription_id" => $subscription_id, "deleted" => 0));
        if (!($order_item->id && $order_item->order_id)) {
            return null;
        }

        $Orders_model = model("App\Models\Orders_model");
        $order_info = $Orders_model->get_one($order_item->order_id);
        return ($order_info->id && !$order_info->deleted) ? $order_info : null;
    }

    public static function get_deliverables($order_id) {
        $Order_items_model = model("App\Models\Order_items_model");
        $Items_model = model("App\Models\Items_model");

        $deliverables = array();
        $order_items = $Order_items_model->get_details(array("order_id" => $order_id))->getResult();
        foreach ($order_items as $order_item) {
            $item_info = $order_item->item_id ? $Items_model->get_one($order_item->item_id) : null;

            $files = array();
            if ($item_info && $item_info->delivery_files) {
                $files = @unserialize($item_info->delivery_files);
                $files = is_array($files) ? $files : array();
            }

            $item_note = $item_info ? $item_info->delivery_note : "";
            $links = self::get_order_item_deliverable_links($order_item, $item_info);

            if (!($files || $item_note || $order_item->delivery_note || $order_item->subscription_id || $links)) {
                continue;
            }

            $deliverables[] = array(
                "order_item" => $order_item,
                "item_info" => $item_info,
                "item_note" => $item_note,
                "files" => $files,
                "links" => $links,
                "available" => self::is_order_item_delivery_available($order_item)
            );
        }

        return $deliverables;
    }

    /*
     * plugins can close the deliverables of one order line while the order stays released (ex: a refunded license),
     * with the app_filter_store_order_item_delivery_available filter (true, ["order_item" => obj]).
     * The client doesn't see or download its files and notes then, the plugin links are still shown. Staff always can.
     */
    public static function is_order_item_delivery_available($order_item) {
        return app_hooks()->apply_filters("app_filter_store_order_item_delivery_available", true, array("order_item" => $order_item)) ? true : false;
    }

    /*
     * extra deliverables of an order item from plugins (ex: a license key and its certificate downloads),
     * added with the app_filter_order_item_deliverable_links filter: [["title" => "", "url" => "", "icon" => "download", "text" => ""], ...]
     * an entry with a url is shown as a button, an entry with only a text (and an optional title as label) as a line.
     * Shown like the files: to staff, and to the client after the deliverables are released. The plugin's endpoint must check the access itself.
     */
    public static function get_order_item_deliverable_links($order_item, $item_info = null) {
        $links = app_hooks()->apply_filters("app_filter_order_item_deliverable_links", array(), array(
            "order_item" => $order_item,
            "item_info" => $item_info,
            "plugin_data" => self::get_plugin_data($order_item)
        ));

        $clean_links = array();
        if (!is_array($links)) {
            return $clean_links;
        }

        foreach ($links as $link) {
            if (!is_array($link)) {
                continue;
            }

            $title = trim(strip_tags((string) get_array_value($link, "title")));
            $text = trim(strip_tags((string) get_array_value($link, "text")));
            $url = trim((string) get_array_value($link, "url"));
            if ($url && !preg_match('#^https?://#i', $url)) {
                $url = (strpos($url, "/") === 0) ? get_uri(ltrim($url, "/")) : "";
            }

            $icon = (string) get_array_value($link, "icon");
            $icon = preg_match('/^[a-z0-9-]{1,40}$/', $icon) ? $icon : ($url ? "download" : "");

            if (($url && $title) || $text) {
                $clean_links[] = array("title" => $title, "text" => $text, "url" => $url, "icon" => $icon);
            }
        }

        return $clean_links;
    }
}
