<?php
//Downloads card of an order (staff order page + client order preview), drawn with the core list widget like the dashboard Downloads widget:
//one row per order item: title (→ store item page), short description, notes under them, and a download menu (files + plugin links) at the right
use App\Libraries\Store_manager;

$is_staff_view = isset($is_staff_view) ? $is_staff_view : false;
$deliverables = isset($deliverables) ? $deliverables : array();

if ($deliverables) {
    $rows = array();
    foreach ($deliverables as $deliverable) {
        $order_item = get_array_value($deliverable, "order_item");
        $item_info = get_array_value($deliverable, "item_info");
        $files = get_array_value($deliverable, "files");
        $item_note = get_array_value($deliverable, "item_note");
        $links = get_array_value($deliverable, "links");
        $is_available = get_array_value($deliverable, "available") !== false;
        if (!$is_available && !$is_staff_view) {
            $files = array();
            $item_note = "";
        }

        //download menu: delivery files, then the plugin links with a url
        $menu_items = "";
        foreach ($files as $index => $file) {
            $file_size = " <span class='text-off'>" . convert_file_size(get_array_value($file, "file_size")) . "</span>";
            $menu_items .= "<li role='presentation'>" . anchor(get_uri("store/download_delivery_file/" . $order_item->id . "/" . $index), "<i data-feather='download' class='icon-16'></i> " . esc(remove_file_prefix(get_array_value($file, "file_name"))) . $file_size, array("class" => "dropdown-item")) . "</li>";
        }

        //notes under the title: item note, per-order delivery details, renewal subscription
        $details_html = "";
        foreach ($links as $link) {
            $icon = $link["icon"] ? "<i data-feather='" . esc($link["icon"], "attr") . "' class='icon-16'></i> " : "";
            //only the links with a url (download menu); text lines (ex: purchase code) are not shown on this card
            if ($link["url"]) {
                $menu_items .= "<li role='presentation'><a href='" . esc($link["url"], "attr") . "' class='dropdown-item'>" . $icon . esc($link["title"]) . "</a></li>";
            }
        }

        if ($item_note) {
            $details_html = "<div class='mt5'>" . custom_nl2br(link_it(process_images_from_content($item_note))) . "</div>" . $details_html;
        }

        if ($order_item->delivery_note && ($is_available || $is_staff_view)) {
            $details_html .= "<div class='mt5 p10 bg-off-white rounded'>" . custom_nl2br(link_it($order_item->delivery_note)) . "</div>";
        }

        if ($order_item->subscription_id) {
            $subscription_url = $is_staff_view ? get_uri("subscriptions/view/" . $order_item->subscription_id) : get_uri("subscriptions/preview/" . $order_item->subscription_id);
            $details_html .= "<div class='mt5 text-off'><i data-feather='refresh-cw' class='icon-14'></i> " . app_lang("renewal") . ": " . anchor($subscription_url, app_lang("subscription") . " #" . $order_item->subscription_id) . "</div>";
        }

        if (!$is_available) {
            $details_html = "<div class='mt5'><span class='badge bg-secondary'>" . app_lang("deliverable_not_available") . "</span></div>" . $details_html;
        }

        $value_html = "";
        if ($menu_items) {
            $value_html = "<span class='dropdown align-self-start flex-shrink-0'>"
                    . "<button class='action-option mt0 mb0 dropdown-toggle' type='button' data-bs-toggle='dropdown' aria-expanded='false' data-bs-popper-config='" . esc(json_encode(array("strategy" => "fixed")), "attr") . "' title='" . esc(app_lang("download"), "attr") . "'><i data-feather='download' class='icon-16'></i></button>"
                    . "<ul class='dropdown-menu dropdown-menu-end' role='menu'>" . $menu_items . "</ul>"
                    . "</span>";
        }

        //subtitle: the item's short description only
        $subtitle = $item_info ? trim(html_entity_decode(strip_tags((string) $item_info->description), ENT_QUOTES)) : "";

        $rows[] = array(
            "title" => $order_item->title,
            "title_url" => ($item_info && !$item_info->deleted && $item_info->show_in_client_portal) ? Store_manager::get_item_url($item_info) : "",
            "subtitle" => $subtitle,
            "details_html" => $details_html,
            "value_html" => $value_html
        );
    }

    $header_html = "";
    $footer_html = "";
    if ($is_staff_view) {
        $header_html = $order_info->delivered_at ? "<span class='badge bg-success'>" . app_lang("released") . "</span>" : "<span class='badge bg-warning'>" . app_lang("not_released") . "</span>";

        $footer_html = "<div class='text-off mb10'>";
        $footer_html .= $order_info->delivered_at ? app_lang("deliverables_released_message") . " " . format_to_datetime($order_info->delivered_at) : app_lang($is_order_paid ? "deliverables_paid_not_released_message" : "deliverables_release_after_payment_message");
        $footer_html .= "</div>";

        if ($order_info->delivered_at) {
            $footer_html .= ajax_anchor(get_uri("orders/withhold_deliverables/" . $order_info->id), "<i data-feather='lock' class='icon-16'></i> " . app_lang("withhold_deliverables"), array("class" => "btn btn-default", "data-reload-on-success" => "1"));
        } else {
            $footer_html .= ajax_anchor(get_uri("orders/release_deliverables/" . $order_info->id), "<i data-feather='unlock' class='icon-16'></i> " . app_lang("release_deliverables"), array("class" => "btn btn-default", "data-reload-on-success" => "1"));
        }
    }

    echo view("dashboards/widgets/list_widget", array(
        "title" => app_lang("downloads"),
        "icon" => "package",
        "rows" => $rows,
        "card_class" => "order-deliverables-card",
        "header_html" => $header_html,
        "footer_html" => $footer_html
    ));
}
