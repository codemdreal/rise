<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo view('includes/head'); ?>
</head>

<body class="public-view signup-page">
    <?php

    $margin_top_class = "";
    if (get_setting("show_topmenu_in_signin_page") == "yes") {
        echo view("includes/public/topbar");
        $margin_top_class = "mt50";
    }



    if (get_setting("show_background_image_in_signin_page") === "yes") {
        $background_url = get_file_from_setting("signin_page_background");
    ?>
        <style type="text/css">
            html,
            body {
                background-image: url('<?php echo $background_url; ?>');
                background-size: cover;
            }
        </style>
    <?php } ?>
    <div class="scrollable-page <?php echo $margin_top_class; ?>">
        <div class="form-signin">
            <div class="card bg-white clearfix">
                <?php
                $redirect = isset($redirect) ? $redirect : "";
                $signin_url = get_uri_with_redirect("signin", $redirect);

                //result screens: shown by the server (link states) or by the script after a successful post
                $result_panels = array(
                    "verification_sent" => array(
                        "icon" => "mail",
                        "heading" => app_lang("check_your_email"),
                        "message" => str_replace("{EMAIL}", "<strong class='js-signup-sent-email text-break'></strong>", app_lang("signup_verification_link_sent")),
                        "button" => js_anchor(app_lang("try_again"), array("class" => "btn btn-default w-100 js-signup-try-again")),
                        "note" => app_lang("signup_verification_email_not_received") . " " . anchor($signin_url, app_lang("signin")) . " · " . anchor("signin/request_reset_password", app_lang("forgot_password"))
                    ),
                    "account_created" => array(
                        "icon" => "check-circle",
                        "icon_class" => "success",
                        "heading" => app_lang("account_created"),
                        "message" => app_lang("account_created_message"),
                        "button" => anchor($signin_url, app_lang("signin"), array("class" => "btn btn-primary w-100 js-signup-signin-button")),
                        "note" => ""
                    ),
                    "verify_link_invalid" => array(
                        "icon" => "link-2",
                        "heading" => app_lang("signup_link_invalid"),
                        "message" => app_lang("signup_link_invalid_message"),
                        "button" => anchor("signup", app_lang("signup"), array("class" => "btn btn-primary w-100")),
                        "note" => app_lang("already_have_an_account") . " " . anchor($signin_url, app_lang("signin"))
                    ),
                    "account_exists" => array(
                        "icon" => "user-check",
                        "heading" => app_lang("account_already_exists_for_your_mail"),
                        "message" => isset($verified_email) ? "<strong class='text-break'>" . esc($verified_email) . "</strong>" : "",
                        "button" => anchor($signin_url, app_lang("signin"), array("class" => "btn btn-primary w-100")),
                        "note" => anchor("signin/request_reset_password", app_lang("forgot_password"))
                    )
                );

                $is_result_page = isset($result_panels[$signup_type]) && !in_array($signup_type, array("verification_sent", "account_created"));
                ?>
                <div class="card-header text-center <?php echo $is_result_page ? "hide" : ""; ?>" id="signup-header">
                    <h2 class="form-signin-heading"><?php echo app_lang('signup'); ?></h2>
                    <?php if ($signup_message) { ?>
                        <p class="mb0"><?php echo $signup_message; ?></p>
                    <?php } ?>
                </div>
                <div id="signup-box" class="card-body p30 rounded-bottom">
                    <?php foreach ($result_panels as $panel_type => $panel) { ?>
                        <div class="signup-result text-center <?php echo $panel_type === $signup_type ? "" : "hide"; ?>" id="signup-result-<?php echo $panel_type; ?>">
                            <div class="signup-result-icon <?php echo get_array_value($panel, "icon_class"); ?>"><i data-feather="<?php echo $panel["icon"]; ?>" class="icon-32"></i></div>
                            <h3 class="signup-result-heading"><?php echo $panel["heading"]; ?></h3>
                            <?php if ($panel["message"]) { ?>
                                <p class="signup-result-message"><?php echo $panel["message"]; ?></p>
                            <?php } ?>
                            <?php echo $panel["button"]; ?>
                            <?php if ($panel["note"]) { ?>
                                <p class="signup-result-note"><?php echo $panel["note"]; ?></p>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <?php if (!$is_result_page) { ?>
                    <div id="signup-form-area">
                    <?php
                    $action_url = ($signup_type == "send_verify_email") ? "signup/send_verification_mail" : "signup/create_account";
                    echo form_open($action_url, array("id" => "signup-form", "class" => "general-form", "role" => "form"));
                    ?>
                    <input type="hidden" name="redirect" value="<?php echo esc($redirect); ?>" />

                    <?php if ($signup_type == "send_verify_email") { ?>
                        <div class="form-group">
                            <label for="email" class="col-md-12"><?php echo app_lang('email_address'); ?></label>
                            <div class="col-md-12">
                                <?php
                                echo form_input(array(
                                    "id" => "email",
                                    "name" => "email",
                                    "type" => "email",
                                    "class" => "form-control p10",
                                    "autofocus" => true,
                                    "autocomplete" => "email",
                                    "maxlength" => 100,
                                    "data-rule-email" => true,
                                    "data-msg-email" => app_lang("enter_valid_email"),
                                    "data-rule-required" => true,
                                    "data-msg-required" => app_lang("field_required"),
                                ));
                                ?>
                            </div>
                        </div>
                    <?php } else { ?>
                        <div class="form-group">
                            <label for="full_name" class="col-md-12"><?php echo app_lang('your_name'); ?></label>
                            <div class="col-md-12">
                                <?php
                                echo form_input(array(
                                    "id" => "full_name",
                                    "name" => "full_name",
                                    "class" => "form-control p10",
                                    "autofocus" => true,
                                    "autocomplete" => "name",
                                    "maxlength" => 200,
                                    "data-rule-required" => true,
                                    "data-msg-required" => app_lang("field_required"),
                                ));
                                ?>
                            </div>
                        </div>

                        <input type="hidden" name="signup_key" value="<?php echo isset($signup_key) ? esc($signup_key) : ''; ?>" />


                        <?php if (($signup_type === "new_client" || $signup_type === "verify_email") && (!isset($show_company_name) || $show_company_name)) { ?>

                            <div class="form-group company-name-section">
                                <label for="company_name" class="col-md-12"><?php echo app_lang('company_name'); ?></label>
                                <div class="col-md-12">
                                    <?php
                                    echo form_input(array(
                                        "id" => "company_name",
                                        "name" => "company_name",
                                        "class" => "form-control p10",
                                        "autocomplete" => "organization",
                                    ));
                                    ?>
                                </div>
                            </div>
                        <?php } ?>

                        <?php if ($type === "staff") { ?>
                            <div class="form-group">
                                <label for="job_title" class="col-md-12"><?php echo app_lang('job_title'); ?></label>
                                <div class="col-md-12">
                                    <?php
                                    echo form_input(array(
                                        "id" => "job_title",
                                        "name" => "job_title",
                                        "class" => "form-control p10"
                                    ));
                                    ?>
                                </div>
                            </div>
                        <?php } ?>
                        <?php if ($signup_type === "new_client") { ?>
                            <div class="form-group">
                                <label for="email" class="col-md-12"><?php echo app_lang('email'); ?></label>
                                <div class="col-md-12">
                                    <?php
                                    echo form_input(array(
                                        "id" => "email",
                                        "name" => "email",
                                        "type" => "email",
                                        "class" => "form-control p10",
                                        "autocomplete" => "email",
                                        "maxlength" => 100,
                                        "data-rule-email" => true,
                                        "data-msg-email" => app_lang("enter_valid_email"),
                                        "data-rule-required" => true,
                                        "data-msg-required" => app_lang("field_required"),
                                    ));
                                    ?>
                                </div>
                            </div>
                        <?php } else if ($signup_type === "verify_email" && isset($key)) { ?>
                            <input type="hidden" name="verify_email_key" value="<?php echo esc($key); ?>" />
                        <?php } ?>

                        <div class="form-group">
                            <label for="password" class="col-md-12"><?php echo app_lang('password'); ?></label>
                            <div class="col-md-12">
                                <?php
                                echo form_password(array(
                                    "id" => "password",
                                    "name" => "password",
                                    "class" => "form-control p10",
                                    "data-rule-required" => true,
                                    "data-msg-required" => app_lang("field_required"),
                                    "data-rule-minlength" => 6,
                                    "data-msg-minlength" => app_lang("enter_minimum_6_characters"),
                                    "autocomplete" => "new-password",
                                    "style" => "z-index:auto;"
                                ));
                                ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="retype_password" class="col-md-12"><?php echo app_lang('retype_password'); ?></label>
                            <div class="col-md-12">
                                <?php
                                echo form_password(array(
                                    "id" => "retype_password",
                                    "name" => "retype_password",
                                    "class" => "form-control p10",
                                    "autocomplete" => "new-password",
                                    "style" => "z-index:auto;",
                                    "data-rule-equalTo" => "#password",
                                    "data-msg-equalTo" => app_lang("enter_same_value")
                                ));
                                ?>
                            </div>
                        </div>

                        <?php if (get_setting("enable_gdpr") && get_setting("show_terms_and_conditions_in_client_signup_page") && get_setting("gdpr_terms_and_conditions_link")) { ?>
                            <div class="form-group">
                                <div class="col-md-12">
                                    <label for="i_accept_the_terms_and_conditions">
                                        <?php
                                        echo form_checkbox("i_accept_the_terms_and_conditions", "1", false, "id='i_accept_the_terms_and_conditions' class='float-start form-check-input' data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'");
                                        ?>
                                        <span class="ml10"><?php echo app_lang('i_accept_the_terms_and_conditions') . " " . anchor(get_setting("gdpr_terms_and_conditions_link"), app_lang("gdpr_terms_and_conditions") . ".", array("target" => "_blank")); ?> </span>
                                    </label>
                                </div>
                            </div>
                        <?php } ?>
                    <?php } ?>

                    <div class="col-md-12">
                        <?php echo view("signin/re_captcha"); ?>
                    </div>

                    <div class="form-group">
                        <div class="col-md-12">
                            <button class="w-100 btn btn-lg btn-primary" type="submit"><?php echo $signup_type == "send_verify_email" ? app_lang("get_started") : app_lang('signup'); ?></button>
                        </div>
                    </div>

                    <?php echo form_close(); ?>
                    <?php app_hooks()->do_action('app_hook_signup_extension'); ?>

                    <div id="signin_link"><?php echo app_lang("already_have_an_account") . " " . anchor($signin_url, app_lang("signin")); ?></div>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </div>

        <?php echo view("includes/footer"); ?>
        <?php
        //ai chat of the public visitors (these pages don't use the main layout)
        if (\App\Libraries\AI_chatbox::is_customer_chat_enabled("public")) {
            echo view("ai_client/chat/public_index");
        }
        ?>
    </div>
    <script type="text/javascript">
        $(document).ready(function() {
            var windowHeight = $(window).height();
            if (isMobile()) {
                var padding = 0.05 * windowHeight;
            } else {
                var padding = 0.18 * windowHeight;
            }

            $(".form-signin").css("min-height", windowHeight - padding); //min-height: a long form must not run over the footer

            $("#signup-form").appForm({
                isModal: false,
                onSubmit: function() {
                    appLoader.show();
                },
                onSuccess: function(result) {
                    appLoader.hide();
                    $("#signup-box .app-alert").remove();
                    $("#signup-form-area, #signup-header").addClass("hide");

                    <?php if ($signup_type === "send_verify_email") { ?>
                        $("#signup-result-verification_sent .js-signup-sent-email").text(result.email || $("#email").val());
                        $("#signup-result-verification_sent").removeClass("hide");
                    <?php } else { ?>
                        $("#signup-form").remove(); //the password must not stay in the page
                        if (result.signin_url) {
                            $("#signup-result-account_created .js-signup-signin-button").attr("href", result.signin_url);
                        }
                        $("#signup-result-account_created").removeClass("hide");
                    <?php } ?>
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

            //back to the email form to correct the address or send a new link
            $(".js-signup-try-again").on("click", function() {
                $("#signup-result-verification_sent").addClass("hide");
                $("#signup-form-area, #signup-header").removeClass("hide");
                if (typeof grecaptcha !== "undefined" && $(".g-recaptcha").length) {
                    grecaptcha.reset();
                }
                $("#email").trigger("focus").select();
            });


            if ($(window).width() <= 640) {
                //phones scroll the page natively (like setPageScrollable), so the browser bar can collapse
                $("html, body").css({"overflow": "initial"});
            } else {
                initScrollbar('.scrollable-page', {
                    setHeight: $(window).height() - $(".scrollable-page").offset().top //the top menu adds a top margin
                });
            }
        });
    </script>
</body>

</html>