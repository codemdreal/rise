<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo view('includes/head'); ?>
    <?php echo view('signin/auth_premium_styles'); ?>
</head>

<body class="public-view signin-page auth-premium">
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

    <div class="auth-split <?php echo $margin_top_class; ?>">
        <?php echo view("signin/auth_brand_panel"); ?>
        <main class="auth-main">
        <div class="auth-mobile-brand"><span class="auth-mobile-mark">R</span><span><b><?php echo get_setting("app_title") ? get_setting("app_title") : app_lang("dashboard"); ?></b><span><?php echo app_lang("auth_brand_eyebrow"); ?></span></span></div>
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
        </main>
    </div>

    <?php
    //ai chat of the public visitors (these pages don't use the main layout)
    if (\App\Libraries\AI_chatbox::is_customer_chat_enabled("public")) {
        echo view("ai_client/chat/public_index");
    }
    ?>

</body>

</html>
