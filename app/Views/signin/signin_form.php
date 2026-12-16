<div class="card auth-card mb15">
    <div class="card-header auth-head text-center">
        <?php if (get_setting("show_logo_in_signin_page") === "yes") { ?>
            <img class="auth-logo" src="<?php echo get_logo_url(); ?>" alt="" />
        <?php } ?>
        <h1 class="auth-title"><?php echo app_lang('signin'); ?></h1>
        <p class="auth-sub"><?php echo app_lang('signin_to_your_account'); ?></p>
    </div>
    <div class="card-body auth-body">
        <?php echo form_open("signin/authenticate", array("id" => "signin-form", "class" => "general-form", "role" => "form")); ?>

        <?php
        $session = \Config\Services::session();
        $signin_validation_errors = $session->getFlashdata("signin_validation_errors");
        if ($signin_validation_errors && is_array($signin_validation_errors)) {
            ?>
            <div class="auth-alert" role="alert">
                <?php foreach ($signin_validation_errors as $validation_error) { ?>
                    <span class="auth-alert-row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <?php echo $validation_error; ?>
                    </span>
                <?php } ?>
            </div>
        <?php } ?>

        <div class="form-group auth-field">
            <label for="email"><?php echo app_lang('email'); ?></label>
            <div class="auth-input">
                <svg class="auth-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                <?php
                echo form_input(array(
                    "id" => "email",
                    "name" => "email",
                    "class" => "form-control",
                    "placeholder" => app_lang('email'),
                    "autofocus" => true,
                    "autocomplete" => "email",
                    "data-rule-required" => true,
                    "data-msg-required" => app_lang("field_required"),
                    "data-rule-email" => true,
                    "data-msg-email" => app_lang("enter_valid_email")
                ));
                ?>
            </div>
        </div>

        <div class="form-group auth-field">
            <div class="auth-label-row">
                <label for="password"><?php echo app_lang('password'); ?></label>
                <?php echo anchor("signin/request_reset_password", app_lang("forgot_password"), array("class" => "auth-link")); ?>
            </div>
            <div class="auth-input">
                <svg class="auth-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <?php
                echo form_password(array(
                    "id" => "password",
                    "name" => "password",
                    "class" => "form-control",
                    "placeholder" => app_lang('password'),
                    "autocomplete" => "current-password",
                    "data-rule-required" => true,
                    "data-msg-required" => app_lang("field_required")
                ));
                ?>
                <button type="button" class="auth-eye" id="toggle-password" aria-label="Show password" tabindex="-1">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </div>

        <input type="hidden" name="redirect" value="<?php
        if (isset($redirect)) {
            echo $redirect;
        }
        ?>" />

        <?php echo view("signin/re_captcha"); ?>

        <button class="w-100 btn auth-btn" type="submit"><?php echo app_lang('signin'); ?> <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>

        <?php echo form_close(); ?>

        <?php
        app_hooks()->do_action('app_hook_signin_extension');
        ?>

        <?php if (!get_setting("disable_client_signup")) { ?>
            <p class="auth-foot"><?php echo app_lang("you_dont_have_an_account") ?> <?php echo anchor(get_uri_with_redirect("signup", isset($redirect) ? html_entity_decode($redirect, ENT_QUOTES) : ""), app_lang("signup"), array("class" => "auth-link")); ?></p>
        <?php } ?>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#signin-form").appForm({ajaxSubmit: false, isModal: false});
        $("#toggle-password").on("click", function () {
            var $pw = $("#password");
            var show = $pw.attr("type") === "password";
            $pw.attr("type", show ? "text" : "password");
            $(this).attr("aria-label", show ? "Hide password" : "Show password").toggleClass("is-on", show);
            $pw.trigger("focus");
        });
    });
</script>
