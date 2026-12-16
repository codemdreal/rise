<div class="card auth-card mb-3">
    <div class="card-header auth-head text-center">
        <h1 class="auth-title"><?php echo app_lang('forgot_password'); ?></h1>
        <p class="auth-sub"><?php echo app_lang('auth_reset_sub'); ?></p>
    </div>
    <div class="card-body auth-body">
        <?php echo form_open("signin/send_reset_password_mail", array("id" => "request-password-form", "class" => "general-form", "role" => "form")); ?>

        <div class="form-group auth-field">
            <label for="email"><?php echo app_lang("input_email_to_reset_password"); ?></label>
            <div class="auth-input"><svg class="auth-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
            <?php
            echo form_input(array(
                "id" => "email",
                "name" => "email",
                "class" => "form-control",
                "placeholder" => app_lang('email'),
                "autofocus" => true,
                "data-rule-required" => true,
                "data-msg-required" => app_lang("field_required"),
                "data-rule-email" => true,
                "data-msg-email" => app_lang("enter_valid_email")
            ));
            ?>
            </div>
        </div>


        <?php echo view("signin/re_captcha"); ?>

        <button class="w-100 btn auth-btn" type="submit"><?php echo app_lang('send'); ?></button>

        <?php echo form_close(); ?>
        <p class="auth-foot"><?php echo anchor("signin", app_lang("signin"), array("class" => "auth-link")); ?></p>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#request-password-form").appForm({
            isModal: false,
            onSubmit: function () {
                appLoader.show();
                $("#request-password-form").find('[type="submit"]').attr('disabled', 'disabled');
            },
            onSuccess: function (result) {
                appLoader.hide();
                appAlert.success(result.message, {container: '.card-body', animate: false});
                $("#request-password-form").remove();
            },
            onError: function (result) {
                $("#request-password-form").find('[type="submit"]').removeAttr('disabled');
                appLoader.hide();
                appAlert.error(result.message, {container: '.card-body', animate: false});
                return false;
            }
        });
    });
</script>    
