<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo view('includes/head'); ?>
    <style>
        /* Modern sign-in — flat solid colours, light, compact. Scoped to .signin-page. */
        body.signin-page { background: #f6f6f8; color: #16161a; }
        .signin-page .scrollable-page {
            min-height: 100vh; display: flex; flex-direction: column;
            align-items: center; justify-content: center; padding: 32px 16px 20px;
        }
        .signin-page .form-signin { width: 100%; max-width: 408px; margin: 0 auto; }
        .signin-page .auth-card {
            background: #ffffff; border: 1px solid #e4e4ea; border-radius: 16px;
            box-shadow: none; overflow: hidden;
        }
        .signin-page .auth-head {
            background: #ffffff; border-bottom: none; padding: 32px 32px 4px; text-align: center;
        }
        .signin-page .auth-logo { max-width: 180px; max-height: 64px; width: auto; margin: 0 auto 14px; display: block; }
        .signin-page .auth-title { font-size: 24px; font-weight: 700; letter-spacing: -.02em; margin: 0; color: #16161a; }
        .signin-page .auth-sub { margin: 6px 0 0; font-size: 14px; color: #6b6b76; }
        .signin-page .auth-body { padding: 24px 32px 32px; }
        .signin-page .auth-field { margin-bottom: 16px; }
        .signin-page .auth-field label {
            display: block; font-size: 13px; font-weight: 600; color: #2b2b33; margin-bottom: 7px;
        }
        .signin-page .auth-label-row { display: flex; justify-content: space-between; align-items: baseline; }
        .signin-page .auth-label-row label { margin-bottom: 7px; }
        .signin-page .auth-link { color: #6d28d9; font-size: 13px; font-weight: 600; text-decoration: none; }
        .signin-page .auth-link:hover { color: #5b21b6; text-decoration: underline; }
        .signin-page .auth-input { position: relative; }
        .signin-page .auth-icon {
            position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
            color: #9a9aa5; pointer-events: none;
        }
        .signin-page .auth-input .form-control { padding-left: 42px; padding-right: 42px; }
        .signin-page .form-control {
            height: 46px; border: 1px solid #d9d9e1; border-radius: 10px; background: #ffffff;
            font-size: 15px; color: #16161a; box-shadow: none; padding: 10px 14px;
        }
        .signin-page .form-control:focus {
            border-color: #6d28d9; box-shadow: 0 0 0 3px #ede9fe; outline: none;
        }
        .signin-page .form-control::placeholder { color: #a6a6b0; }
        .signin-page .auth-eye {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            background: none; border: none; padding: 8px; cursor: pointer; color: #9a9aa5;
            display: flex; align-items: center; border-radius: 8px;
        }
        .signin-page .auth-eye:hover, .signin-page .auth-eye.is-on { color: #6d28d9; }
        .signin-page .auth-btn {
            height: 46px; background: #6d28d9; border: 1px solid #6d28d9; color: #ffffff;
            border-radius: 10px; font-size: 15px; font-weight: 600; margin-top: 4px;
        }
        .signin-page .auth-btn:hover, .signin-page .auth-btn:focus { background: #5b21b6; border-color: #5b21b6; color: #ffffff; }
        .signin-page .auth-alert {
            background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px;
            padding: 11px 14px; font-size: 14px; margin-bottom: 16px;
        }
        .signin-page .auth-alert-row { display: flex; align-items: center; gap: 8px; }
        .signin-page .auth-alert-row + .auth-alert-row { margin-top: 6px; }
        .signin-page label.error { color: #dc2626; font-size: 13px; font-weight: 500; margin-top: 6px; }
        .signin-page .form-control.error { border-color: #dc2626; }
        .signin-page .auth-foot { text-align: center; margin: 20px 0 0; font-size: 14px; color: #6b6b76; }
        /* Social Login plugin buttons: match the card */
        .signin-page .auth-body a[href*="social_login/"] { border-radius: 10px !important; height: 46px; }
        .signin-page .footer, .signin-page footer { text-align: center; color: #9a9aa5; font-size: 13px; margin-top: 18px; }
        @media (max-width: 480px) {
            .signin-page .auth-head { padding: 26px 22px 2px; }
            .signin-page .auth-body { padding: 20px 22px 26px; }
        }
    </style>
</head>

<body class="public-view signin-page">
    <?php
    $margin_top_class = "";
    if(get_setting("show_topmenu_in_signin_page") == "yes") {
        echo view("includes/public/topbar");
        $margin_top_class = "mt50";
    }

    if (get_setting("show_background_image_in_signin_page") === "yes") {
        $background_url = get_file_from_setting("signin_page_background");
    ?>
        <style type="text/css">
            html,
            body.signin-page {
                background-image: url('<?php echo $background_url; ?>');
                background-size: cover;
            }
        </style>
    <?php } ?>

    <div class="scrollable-page <?php echo $margin_top_class; ?>">
        <div class="form-signin">
            <?php
            if (isset($form_type) && $form_type == "request_reset_password") {
                echo view("signin/reset_password_form");
            } else if (isset($form_type) && $form_type == "new_password") {
                echo view('signin/new_password_form');
            } else {
                echo view("signin/signin_form");
            }
            ?>
        </div>

        <?php echo view("includes/footer"); ?>
    </div>

    <?php
    //ai chat of the public visitors (these pages don't use the main layout)
    if (\App\Libraries\AI_chatbox::is_customer_chat_enabled("public")) {
        echo view("ai_client/chat/public_index");
    }
    ?>

</body>

</html>
