<?php
/*
Plugin Name: Intern Roadmap
Plugin URL: https://intern.digi5.net/intern_roadmap
Description: Department-wise intern learning roadmap (DevOps, Software Engineering, Digital Marketing) with a dashboard widget showing completed, currently running and upcoming topics by date. Admin manages departments and topics.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('InternRoadmap\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Store.php';
}
if (!class_exists('InternRoadmap\\Libraries\\Widget', false)) {
    require_once __DIR__ . '/Libraries/Widget.php';
}
register_installation_hook("InternRoadmap", function () { (new \InternRoadmap\Libraries\Store())->install(); });
register_activation_hook("InternRoadmap", function () { (new \InternRoadmap\Libraries\Store())->install(); });
register_deactivation_hook("InternRoadmap", function () {});
register_uninstallation_hook("InternRoadmap", function () { (new \InternRoadmap\Libraries\Store())->uninstall(); });

app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
    $sidebar_menu["intern_roadmap"] = array("name" => "intern_roadmap", "url" => "intern_roadmap", "class" => "map",
        "sub_pages" => array("intern_roadmap"));
    return $sidebar_menu;
});

// Dashboard gadget: addable from the dashboard widget library (Plugins group).
// Staff only; interns see their department roadmap, current topic pointed by date.
app_hooks()->add_filter('app_filter_dashboard_widgets', function ($widgets, $context = array()) {
    if (isset($context["user_type"]) && $context["user_type"] !== "staff") {
        return $widgets;
    }
    $widgets[] = array(
        "widget" => "intern_roadmap",
        "widget_view" => function ($ctx = array()) {
            try {
                $store = new \InternRoadmap\Libraries\Store();
                return \InternRoadmap\Libraries\Widget::render($store->roadmap(), get_uri("intern_roadmap"));
            } catch (\Throwable $e) {
                return "";
            }
        }
    );
    return $widgets;
});
