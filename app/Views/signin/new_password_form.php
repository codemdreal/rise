<div class="card auth-card mb15">
    <div class="card-header auth-head text-center">
        <h1 class="auth-title"><?php echo app_lang('reset_password'); ?></h1>
        <p class="auth-sub"><?php echo app_lang('auth_new_password_sub'); ?></p>
    </div>
    <div class="card-body auth-body">
        <?php echo form_open("signin/do_reset_password", array("id" => "reset-password-form", "class" => "general-form", "role" => "form")); ?>
        <div class="form-group auth-field">
            <input type="hidden" name="key" value="<?php echo isset($key) ? $key : ''; ?>" />
            <label for="password" class=""><?php echo app_lang('password'); ?></label>
            <div class="auth-input"><svg class="auth-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <?php
                echo form_password(array(
                    "id" => "password",
                    "name" => "password",
                    "class" => "form-control",
                    "data-rule-required" => true,
                    "data-rule-minlength" => 6,
                    "data-msg-minlength" => app_lang("enter_minimum_6_characters"),
                    "autocomplete" => "new-password",
                    "data-auth-strength" => "1"
                ));
                ?>
                <button type="button" class="auth-eye" data-auth-eye="password" aria-label="Show password" tabindex="-1"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
        </div>
        <div class="form-group auth-field">
            <label for="retype_password" class=""><?php echo app_lang('retype_password'); ?></label>
            <div class="auth-input"><svg class="auth-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <?php
                echo form_password(array(
                    "id" => "retype_password",
                    "name" => "retype_password",
                    "class" => "form-control",
                    "autocomplete" => "off",
                    "style" => "z-index:auto;",
                    "data-rule-equalTo" => "#password",
                    "data-msg-equalTo" => app_lang("enter_same_value")
                ));
                ?>
                <button type="button" class="auth-eye" data-auth-eye="retype_password" aria-label="Show password" tabindex="-1"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
        </div>
        <?php echo view("signin/re_captcha"); ?>
        <div class="form-group mb0">
            <button class="w-100 btn auth-btn" type="submit"><?php echo app_lang('reset_password'); ?></button>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#reset-password-form").appForm({
            isModal: false,
            onSubmit: function() {
                appLoader.show();
            },
            onSuccess: function(result) {
                appLoader.hide();
                appAlert.success(result.message, {
                    container: '.card-body',
                    animate: false
                });
                $("#reset-password-form").remove();
            },
            onError: function(result) {
                appLoader.hide();
                appAlert.error(result.message, {
                    container: '.card-body',
                    animate: false
                });
                return false;
            }
        });
    });
</script>