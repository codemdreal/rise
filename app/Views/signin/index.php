<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo view('includes/head'); ?>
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
            body {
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

    <script>
        $(document).ready(function() {
            var windowHeight = $(window).height();
            if (isMobile()) {
                var padding = 0.05 * windowHeight;
            } else {
                var padding = 0.18 * windowHeight;
            }

            $(".form-signin").css("min-height", windowHeight - padding); //min-height: a long form must not run over the footer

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