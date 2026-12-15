<div id="page-content" class="page-wrapper clearfix help-page-container <?php echo "sub_" . $type ?>">
    <div class="view-container-large">
        <div class="row ">
            <div id="help-left-panel" class="col-md-3">
                <?php echo view("help_and_knowledge_base/search_box", array("type" => $type)); ?>

                <?php echo view("help_and_knowledge_base/categories_menu", array("categories" => $categories, "selected_category_id" => $selected_category_id, "type" => $type)); ?>

            </div>


            <div class="col-md-9">
                <div id="help-page-content" class="card">

                    <?php
                    if ($page_type == "articles_list_view" && $category_info->banner_image) {
                        $banner_image = unserialize($category_info->banner_image);
                        $banner = "<img src='" . get_source_url_of_file($banner_image, get_setting("timeline_file_path"), "thumbnail", false, false, true) . "' alt='" . esc($category_info->title) . "' />";

                        $banner_url = get_safe_link_url($category_info->banner_url);
                        if ($banner_url) {
                            $banner = "<a href='" . esc($banner_url) . "' target='_blank' rel='noopener'>" . $banner . "</a>";
                        }

                        echo "<div class='help-category-banner'>" . $banner . "</div>";
                    }
                    ?>

                    <div class="help-content-body">
                        <?php
                        if ($page_type == "articles_list_view") {
                            echo view("help_and_knowledge_base/articles/articles_list_view", array("category_info" => $category_info, "articles" => $articles, "sub_categories" => isset($sub_categories) ? $sub_categories : array(), "related_articles" => $related_articles));
                        } else if ($page_type == "article_view") {
                            echo view("help_and_knowledge_base/articles/article_view", array("article_info" => $article_info, "type" => $type, "article_label_classes" => $article_label_classes, "related_articles" => $related_articles));
                        }
                        ?>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#help-page-content").css({
            "min-height": $(window).height() - 160 + "px"
        });

        <?php if (isset($scroll_to_content)) { ?>
            if (isMobile()) {
                //scroll to the content for mobile devices
                setTimeout(function() {
                    window.scrollTo(0, $("#help-page-content").offset().top - 60);
                }, 200);
            }
        <?php } ?>

        $(".article_vote_button").click(function() {
            var articleId = $(this).attr('data-article-id');
            var feedbackStatus = $(this).attr('data-feedback-status')
            appLoader.show();
            appAjaxRequest({
                url: "<?php echo get_uri("knowledge_base/article_helpful_status/") ?>" + articleId + "/" + feedbackStatus + "/",
                type: 'POST',
                dataType: "json",
                success: function(result) {
                    appLoader.hide();
                    if (result.success) {
                        if (feedbackStatus === "no") {
                            //ask for the reason or suggestion
                            $(".feedback-section").addClass("hide");
                            $("#article-feedback-reason").removeClass("hide").attr("data-vote-id", result.data);
                            $("#article-feedback-text").focus();
                        } else {
                            $(".feedback-section").html(thankYouText);
                        }
                    } else {
                        appAlert.error(result.message);
                    }
                }
            });
        });

        var thankYouText = "<?php echo app_lang("thank_you_for_your_feedback"); ?>";

        var showFeedbackThankYou = function() {
            $("#article-feedback-reason").addClass("hide");
            $(".feedback-section").removeClass("hide").html(thankYouText);
        };

        $("#article-feedback-skip").click(showFeedbackThankYou);

        $("#article-feedback-send").click(function() {
            var feedback = $.trim($("#article-feedback-text").val());
            if (!feedback) {
                $("#article-feedback-text").focus();
                return;
            }

            appLoader.show();
            appAjaxRequest({
                url: "<?php echo get_uri("knowledge_base/save_article_feedback"); ?>",
                type: 'POST',
                dataType: "json",
                data: {
                    vote_id: $("#article-feedback-reason").attr("data-vote-id"),
                    feedback: feedback
                },
                success: function(result) {
                    appLoader.hide();
                    if (result.success) {
                        showFeedbackThankYou();
                    } else {
                        appAlert.error(result.message);
                    }
                }
            });
        });

    });
</script>