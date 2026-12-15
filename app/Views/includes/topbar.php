<?php $user = $login_user->id; ?>

<nav class="navbar navbar-expand fixed-top navbar-light navbar-custom" role="navigation" id="default-navbar">
    <div class="container-fluid">
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto mb-lg-0">
                <li class="nav-item hidden-xs sidebar-toggle-btn-li">
                    <a class="nav-link sidebar-toggle-btn" aria-current="page" href="#">
                        <i data-feather="menu" class="icon"></i>
                    </a>
                </li>

                <li class="nav-item d-block d-sm-none">
                    <a id="dashboard-link" class="brand-logo" href="<?php echo get_user_dashboard_url($login_user->id); ?>"><img class="dashboard-image" src="<?php echo get_logo_url(); ?>" /></a>

                </li>

                <?php
                //get the array of hidden topbar menus
                $hidden_topbar_menus = explode(",", get_setting("user_" . $user . "_hidden_topbar_menus"));

                if (!in_array("to_do", $hidden_topbar_menus)) {
                    echo view("todo/topbar_icon", array("login_user" => $login_user));
                }
                if (get_setting("module_project") && !in_array("favorite_projects", $hidden_topbar_menus) && !(get_setting("disable_access_favorite_project_option_for_clients") && $login_user->user_type == "client") && !($login_user->user_type == "staff" && get_array_value($login_user->permissions, "do_not_show_projects"))) {
                    echo view("projects/star/topbar_icon");
                }
                if (!in_array("favorite_clients", $hidden_topbar_menus)) {
                    echo view("clients/star/topbar_icon");
                }

                if ($login_user->user_type == "staff" && !in_array("dashboard_customization", $hidden_topbar_menus) && (get_setting("disable_new_dashboard_icon") != 1)) {
                    echo view("dashboards/list/topbar_icon");
                } else if ($login_user->user_type == "client" && !(in_array("dashboard_customization", $hidden_topbar_menus) || get_setting("disable_dashboard_customization_by_clients") == 1)) {
                    echo view("dashboards/list/topbar_icon");
                }
                ?>

                <?php
                if (has_my_open_timers()) {
                    echo view("timesheets/open_timers_topbar_icon");
                }

                if ($login_user->user_type === "client") {
                    show_clients_of_this_client_contact($login_user);
                }
                ?>
            </ul>

            <div class="d-flex w-auto">
                <ul class="navbar-nav">

                    <?php
                    if ($login_user->user_type == "staff") { ?>
                        <li id="topbar-search-btn" class="nav-item hidden-sm" title="<?php echo app_lang('search') . ' (/)'; ?>">
                            <?php echo modal_anchor(get_uri("search/search_modal_form"), "<i data-feather='search' class='icon'></i>", array("class" => "nav-link", "data-modal-title" => app_lang('search') . ' (/)', "data-post-hide-header" => true, "data-modal-close" => "1", "id" => "global-search-btn")); ?>
                        </li>
                    <?php } ?>

                    <?php
                    if (!in_array("quick_add", $hidden_topbar_menus)) {
                        echo view("settings/topbar_parts/quick_add");
                    }
                    ?>

                    <?php if (!in_array("language", $hidden_topbar_menus) && (($login_user->user_type == "staff" && !get_setting("disable_language_selector_for_team_members")) || ($login_user->user_type == "client" && !get_setting("disable_language_selector_for_clients")))) { ?>

                        <li id="topbar-language-dropdown" class="nav-item dropdown hidden-xs">
                            <?php echo js_anchor("<i data-feather='globe' class='icon'></i>", array("id" => "personal-language-icon", "class" => "nav-link dropdown-toggle p20", "data-bs-toggle" => "dropdown")); ?>

                            <ul class="dropdown-menu dropdown-menu-end language-dropdown">
                                <li>
                                    <?php
                                    $user_language = $login_user->language;
                                    $system_language = get_setting("language");

                                    foreach (get_language_list() as $language) {
                                        $language_status = "";
                                        $language_text = $language;

                                        if ($user_language == strtolower($language) || (!$user_language && $system_language == strtolower($language))) {
                                            $language_status = "<span class='float-end checkbox-checked m0'></span>";
                                            $language_text = "<strong>" . $language . "</strong>";
                                        }

                                        if ($login_user->user_type == "staff") {
                                            echo ajax_anchor(get_uri("team_members/save_personal_language/$language"), $language_text . $language_status, array("class" => "dropdown-item clearfix", "data-reload-on-success" => "1"));
                                        } else {
                                            echo ajax_anchor(get_uri("clients/save_personal_language/$language"), $language_text . $language_status, array("class" => "dropdown-item clearfix", "data-reload-on-success" => "1"));
                                        }
                                    }
                                    ?>
                                </li>
                            </ul>
                        </li>

                    <?php } ?>

                    <?php if (can_access_reminders_module()) { ?>
                        <li class="nav-item dropdown">
                            <?php echo modal_anchor(get_uri("events/reminders"), "<i data-feather='clock' class='icon'></i>", array("class" => "nav-link", "id" => "reminder-icon", "data-post-reminder_view_type" => "global", "title" => app_lang('reminders') . " (" . app_lang('private') . ")")); ?>
                        </li>
                        <?php reminders_widget(); ?>
                    <?php } ?>

                    <?php echo view("includes/topbar_nav_items/notifications_icon"); ?>

                    <?php if (get_setting("module_message") && can_access_messages_module()) { ?>
                        <li class="nav-item hidden-sm <?php echo ($login_user->user_type === "client" && !get_setting("client_message_users")) ? "hide" : ""; ?>">
                            <?php echo js_anchor("<i data-feather='mail' class='icon'></i><span class='notification-badge-container'></span>", array(
                                "id" => "message-notification-icon",
                                "class" => "nav-link",
                                "data-count_url" => get_uri('messages/count_notifications'),
                                "data-list_url" => get_uri('messages/get_notifications'),
                                "data-status_update_url" => get_uri('messages/update_notification_checking_status'),
                                "data-fetch_interval" => get_setting('check_notification_after_every'),
                            )); ?>
                        </li>
                    <?php } ?>

                    <?php if (\App\Libraries\AI_chatbox::can_access_chatbox($login_user)) {
                        echo view("settings/topbar_parts/ai_assistant");
                    } ?>

                    <?php echo view("includes/topbar_nav_items/user_icon"); ?>
                </ul>
            </div>
        </div><!--/.nav-collapse -->
    </div>
</nav>

<script type="text/javascript">
    //close navbar collapse panel on clicking outside of the panel
    $(document).click(function(e) {
        if (!$(e.target).is('#navbar') && isMobile()) {
            $('#navbar').collapse('hide');
        }
    });

    $(document).ready(async function() {
        $('body').on('click', "#reminder-icon", function() {
            $("#ajaxModal").addClass("reminder-modal");
        });

        $('[data-bs-toggle="tooltip"]').tooltip();

        if (isMobile()) {
            moveTopbarButtonsToLeftMenu($("#topbar-language-dropdown"));
            moveTopbarButtonsToLeftMenu($("#topbar-search-btn"));
            moveTopbarButtonsToLeftMenu($("#topbar-timer-dropdown"));
        }

        $("#message-notification-icon").on("click", function() {
            loadChatTabs();
            setCookie("chatbox_open", "1");
        });
    });

    function moveTopbarButtonsToLeftMenu($element) {
        if ($element.html()) {
            $("#left-menu-topbar-button-container").append("<div class='menu-item d-block d-sm-none dropdown float-end'>" + $element.html() + "</div>");
            $element.remove();
        }
    }
</script>