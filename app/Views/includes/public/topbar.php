<nav class="navbar navbar-expand-sm fixed-top navbar-light bg-white public-navbar p0<?php echo get_setting("transparent_top_menu") ? " public-navbar-transparent" : ""; ?>" role="navigation">
    <div class="container">
        <?php
        //the root url shows the landing page (if any) without a redirect, see App_Controller
        $home_page_url = base_url();

        //minimal UI client portal has no left menu: all pages of the client in a grid dropdown (store and knowledge base included)
        //its icons (grid, notifications, user) stay in the bar on phones, outside the collapsible menu
        $is_minimal_ui_client = isset($login_user->id) && $login_user->user_type === "client" && get_setting("minimal_ui_client_portal");
        $menu_items = "";
        $icon_items = "";

        //AI chat button before the user icon, as in the main topbar
        $ai_chat_item = ($is_minimal_ui_client && \App\Libraries\AI_chatbox::can_access_chatbox($login_user)) ? view("settings/topbar_parts/ai_assistant") : "";

        if ($is_minimal_ui_client) {
            $icon_items .= view("includes/topbar_nav_items/menu_grid_icon");
        }

        if (get_setting("enable_top_menu")) {

            $top_menus = @unserialize((string) get_setting("top_menus"), array("allowed_classes" => array("stdClass")));
            if ($top_menus && is_array($top_menus)) {
                foreach ($top_menus as $menu) {
                    if ($menu->url == "signin") {
                        $item = $ai_chat_item . view("includes/topbar_nav_items/user_icon");
                        $ai_chat_item = "";
                    } else if ($menu->url == "notifications") {
                        $item = view("includes/topbar_nav_items/notifications_icon");
                    } else if ($menu->url == "signup" && isset($login_user) && $login_user->id) {
                        // Show nothing, user is already logged in
                        $item = "";
                    } else if ($menu->url == "dashboard" && !(isset($login_user->id) && $login_user->id)) {
                        // Show the dashboard link only after login
                        continue;
                    } else {
                        $menu_items .= " <li class='nav-item'>" . anchor($menu->url, esc($menu->menu_name), array("class" => "nav-link")) . " </li>";
                        continue;
                    }

                    if ($is_minimal_ui_client) {
                        $icon_items .= $item;
                    } else {
                        $menu_items .= $item;
                    }
                }
            }

            $icon_items .= $ai_chat_item; //no user icon in the top menus
        } else {
            if (get_setting("module_order") && get_setting("visitors_can_see_store_before_login") && !$is_minimal_ui_client) {
                $menu_items .= " <li class='nav-item'>" . anchor("store", app_lang("store"), array("class" => "nav-link")) . " </li>";
            }

            if (get_setting("module_knowledge_base") && !$is_minimal_ui_client) {
                $menu_items .= " <li class='nav-item'>" . anchor("knowledge_base", app_lang("knowledge_base"), array("class" => "nav-link")) . " </li>";
            }

            $user_items = view("includes/topbar_nav_items/notifications_icon") . $ai_chat_item . view("includes/topbar_nav_items/user_icon");
            if ($is_minimal_ui_client) {
                $icon_items .= $user_items;
            } else {
                $menu_items .= $user_items;
            }

            if (!get_setting("disable_client_signup") && !(isset($login_user) && $login_user->id)) {
                $menu_items .= " <li class='nav-item'>" . anchor(get_uri_with_redirect("signup", \App\Libraries\Store_manager::get_store_return_url()), app_lang("signup"), array("class" => "nav-link")) . " </li>";
            }
        }
        ?>
        <a class="navbar-brand" href="<?php echo $home_page_url; ?>"><img class="dashboard-image max-height-width-logo" src="<?php echo get_logo_url(); ?>" /></a>
        <?php if ($icon_items) { ?>
            <ul class="navbar-nav navbar-icon-nav ms-auto order-sm-last">
                <?php echo $icon_items; ?>
            </ul>
        <?php } ?>
        <?php if ($menu_items) { ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbar">
                <ul class="navbar-nav ms-auto mt-2 mt-sm-0">
                    <?php echo $menu_items; ?>
                </ul>
            </div>
        <?php } ?>
    </div>
</nav>

<script>
    //glass top bar once the page is scrolled (desktop scrolls inside .main-scrollable-page, phones scroll the window)
    (function () {
        var navbar = document.querySelector(".public-navbar");
        if (!navbar) {
            return;
        }

        var update = function () {
            var page = document.querySelector(".main-scrollable-page"),
                    scrolled = window.scrollY > 0 || (page && page.scrollTop > 0);
            navbar.classList.toggle("public-navbar-scrolled", !!scrolled);
        };

        document.addEventListener("scroll", update, {capture: true, passive: true});
        update();
    })();
</script>
