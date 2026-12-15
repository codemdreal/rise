<?php

if (isset($login_user) && $login_user) { ?>
    <li class="nav-item dropdown">
        <a id="user-dropdown" href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false">
            <span class="avatar-xs avatar me-1">
                <img alt="..." src="<?php echo get_avatar($login_user->image); ?>">
            </span>
            <span class="user-name ml10"><?php echo esc($login_user->first_name . " " . $login_user->last_name); ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end w200 user-dropdown-menu">
            <?php if ($login_user->user_type == "client") { ?>
                <div class="company-switch-option d-none"><?php show_clients_of_this_client_contact($login_user, true); ?></div>
                <li><?php echo anchor(get_uri('account/my_profile'), "<i data-feather='user' class='icon-16 me-2'></i>" . app_lang('my_profile'), array("class" => "dropdown-item")); ?></li>
                <li><?php echo anchor(get_uri('dashboard'), "<i data-feather='monitor' class='icon-16 me-2'></i>" . app_lang('dashboard'), array("class" => "dropdown-item")); ?></li>
                <li><?php echo anchor(get_uri('account/account_settings'), "<i data-feather='key' class='icon-16 me-2'></i>" . app_lang('change_password'), array("class" => "dropdown-item")); ?></li>
            <?php } else { ?>
                <li><?php echo get_team_member_profile_link($login_user->id . '/general', "<i data-feather='user' class='icon-16 me-2'></i>" . app_lang('my_profile'), array("class" => "dropdown-item")); ?></li>
                <li><?php echo get_team_member_profile_link($login_user->id . '/account', "<i data-feather='key' class='icon-16 me-2'></i>" . app_lang('change_password'), array("class" => "dropdown-item")); ?></li>
                <li><?php echo get_team_member_profile_link($login_user->id . '/my_preferences', "<i data-feather='settings' class='icon-16 me-2'></i>" . app_lang('my_preferences'), array("class" => "dropdown-item")); ?></li>
            <?php } ?>

            <?php if (get_setting("show_theme_color_changer") === "yes") { ?>

                <li class="dropdown-divider"></li>
                <li class="pl10 ms-2 mt10 theme-changer">
                    <?php echo get_custom_theme_color_list(); ?>
                </li>

            <?php } ?>

            <li class="dropdown-divider"></li>
            <li><a href="<?php echo_uri('signin/sign_out'); ?>" class="dropdown-item"><i data-feather="log-out" class='icon-16 me-2'></i> <?php echo app_lang('sign_out'); ?></a></li>
        </ul>
    </li>
<?php
} else  if (!get_setting("disable_client_login")) {
    //visitors of the store come back to the same page after signing in
    echo " <li class='nav-item'>" . anchor(get_uri_with_redirect("signin", \App\Libraries\Store_manager::get_store_return_url()), app_lang("signin"), array("class" => "nav-link")) . " </li>";
}
?>