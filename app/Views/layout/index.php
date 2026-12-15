<?php
$dir = 'ltr';
if (app_lang("text_direction") == "rtl") {
    $dir = 'rtl';
}

helper('cookie');
$left_menu_minimized = get_cookie("left_menu_minimized");

$dynamic_class = "public-view";
$is_client = false;
if (isset($login_user)) {
    if (isset($login_user->is_admin) && $login_user->is_admin) {
        $dynamic_class = "admin-view";
    } else if (isset($login_user->user_type) && $login_user->user_type == "staff") {
        $dynamic_class = "team-member-view";
    } else if (isset($login_user->user_type) && $login_user->user_type == "client") {
        $dynamic_class = "client-view";
        $is_client = true;
    }
}

if (get_setting("minimal_ui_client_portal") && $is_client) {
    $topbar = "includes/public/topbar";
    $left_menu = false;
    $dynamic_class .= " minimal-ui-portal";
}

$router = service('router');
$dynamic_class .= " " . strtolower(get_actual_controller_name($router)) . "-page";

?>
<!DOCTYPE html>
<html lang="en" dir="<?php echo $dir; ?>">
<?php echo view('includes/head'); ?>

<?php //minimized left menu only on pages with the left menu (the cookie stays after sign out, public pages have no left menu) ?>
<body class="<?php echo ($left_menu_minimized && $left_menu) ? "sidebar-toggled" : ""; ?> <?php echo $dynamic_class; ?>">

    <?php


    if ($topbar) {
        echo view($topbar);
    }

    $left_menu_toggle_id = "left-menu-toggle-mask";
    $page_container_class = "page-container";
    $scrollable_page_class = "scrollable-page main-scrollable-page";

    //AI chat: team members and client contacts (same condition as the AI assistant button in the topbar), public visitors
    if (!$topbar) {
        //no chat on the pages without a topbar (previews, embedded pages)
    } else if (isset($login_user->id)) {
        if (\App\Libraries\AI_chatbox::can_access_chatbox($login_user)) {
            echo view('ai_client/chat/index.php');
        } else {
            //no access (anymore): forget a remembered open AI chat, so it doesn't reopen
            echo "<script>if (getCookie('ai_assistant_open')) { setCookie('ai_assistant_open', ''); setCookie('active_ai_chat_id', ''); }</script>";
        }
    } else if (\App\Libraries\AI_chatbox::is_customer_chat_enabled("public")) {
        echo view('ai_client/chat/public_index.php');
    }

    if ($left_menu) {
        echo view('messages/chat/index.php');
    } else {
        //don't have left menu. So it's a public page. 
        $page_container_class .= " public-page-container";
        $left_menu_toggle_id = "";
    }


    //don't use page container class if there is no topbar 
    if (!$topbar) {
        $page_container_class = "";
    }


    //show cartbox only in the store and store item details pages
    $uri_string = trim(uri_string(), "/");
    if ($uri_string == "store" || strpos($uri_string, "store/item/") === 0) {
        echo view('items/cart/index');
    }
    ?>

    <div id="<?php echo $left_menu_toggle_id; ?>">
        <?php
        if ($left_menu) {
            echo $left_menu;
        }
        ?>
        <div class="overflow-auto <?php echo $page_container_class ?>">
            <div id="pre-loader">
                <div id="pre-loade" class="app-loader">
                    <div class="loading"></div>
                </div>
            </div>
            <?php if ($left_menu && $topbar) { ?>
                <script>
                    //fit the pre-loader to the page content area (beside the left menu, below the topbar), so the loader shows on its center
                    (function () {
                        var pageContainer = document.querySelector(".page-container"), preLoader = document.getElementById("pre-loader");
                        if (pageContainer && preLoader) {
                            var rect = pageContainer.getBoundingClientRect();
                            preLoader.style.top = Math.max(rect.top, 0) + "px";
                            preLoader.style.left = Math.max(rect.left, 0) + "px";
                            preLoader.style.right = Math.max(document.documentElement.clientWidth - rect.right, 0) + "px";
                        }
                    })();
                </script>
            <?php } ?>

            <div class="<?php echo $scrollable_page_class; ?>">
                <?php
                //public footer: shown with the public topbar, unless the page passes $public_footer (true/false) to show it on its own
                $show_public_footer = isset($public_footer) ? (bool) $public_footer : $topbar == "includes/public/topbar";
                ?>
                <?php //pages with the footer: the content fills the page height (.page-body-with-footer), so the footer stays at the bottom on short pages ?>
                <?php if ($show_public_footer) { ?><div class="page-body-with-footer"><?php } ?>
                <?php
                if (isset($content_view) && $content_view != "") {
                    echo view($content_view);
                }

                app_hooks()->do_action('app_hook_layout_main_view_extension');
                ?>
                <?php
                if ($show_public_footer) {
                    echo "</div>";
                    echo view("includes/footer");
                }
                ?>
            </div>

        </div>
    </div>

    <?php echo view('modal/index'); ?>
    <?php echo view('modal/confirmation'); ?>


    <?php if (get_setting("rich_text_editor_name") === "tinymce") {
        echo view("includes/tinymce");
    } else {
        echo view("includes/summernote");
    } ?>

    <nav class="mobile-bottom-menu navbar-expand-lg b-t bg-white fixed-bottom d-block d-sm-none" id="mobile-bottom-menu">
        <div class="d-flex justify-content-between pl15 pr15">
            <?php if ($left_menu) { //no left menu to open in the minimal UI client portal ?>
                <a class="menu-item sidebar-toggle-btn" aria-current="page" href="#">
                    <i data-feather="menu" class="icon"></i>
                    <span class="menu-label"><?php echo app_lang("menu"); ?></span>
                </a>
            <?php } else { ?>
                <div id="mobile-quick-links-button" class="menu-item dropdown" data-label="<?php echo app_lang("links"); ?>"></div>
            <?php } ?>
            <?php if (can_access_todo(isset($login_user->user_type) && $login_user->user_type == "client")) { ?>
                <a class="menu-item todo-btn" href="<?php echo_uri('todo'); ?>">
                    <i data-feather="check-circle" class="icon"></i>
                    <span class="menu-label"><?php echo app_lang("to_do"); ?></span>
                </a>
            <?php } ?>
            <div id="mobile-function-button" class="" data-label="<?php echo app_lang("actions"); ?>" data-home-label="<?php echo app_lang("home"); ?>" data-home-url="<?php echo isset($login_user->id) ? get_user_dashboard_url($login_user->id) : get_uri("dashboard"); ?>"></div>
            <?php if (get_setting("module_chat")) { ?>
                <div id="mobile-chat-menu-button" class="menu-item" data-label="<?php echo app_lang("chat"); ?>"></div>
            <?php } ?>
            <div id="mobile-quick-add-button" class="menu-item dropdown" data-label="<?php echo app_lang("add"); ?>"></div>
        </div>
    </nav>

    <div style='display: none;'>
        <script type='text/javascript'>
            feather.replace();

            <?php
            $session = \Config\Services::session();
            $error_message = $session->getFlashdata("error_message");
            $success_message = $session->getFlashdata("success_message");
            if (isset($error)) {
                echo 'appAlert.error("' . $error . '");';
            }
            if (isset($error_message)) {
                echo 'appAlert.error("' . $error_message . '");';
            }
            if (isset($success_message)) {
                echo 'appAlert.success("' . $success_message . '", {duration: 10000});';
            }
            ?>
        </script>

        <?php
        echo view("includes/navigator_service_worker");
        ?>

    </div>

</body>

</html>