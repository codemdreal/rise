<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "social_links";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php echo form_open(get_uri("settings/save_social_links_settings"), array("id" => "social-links-settings-form", "class" => "general-form", "role" => "form")); ?>
            <div class="card">
                <div class="page-title clearfix">
                    <h4><?php echo app_lang('social_links'); ?></h4>
                    <div class="title-button-group">
                        <?php echo modal_anchor(get_uri("settings/social_link_platform_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_custom_link'), array("class" => "btn btn-default", "title" => app_lang('add_custom_link'))); ?>
                    </div>
                </div>
                <div class="card-body">
                    <p class="text-off mb15"><?php echo app_lang("social_links_settings_help"); ?></p>
                    <div id="social-link-platforms" class="list-group social-link-platforms">
                        <?php
                        foreach ($platforms as $platform) {
                            echo view("settings/social_links/platform_row", array("platform" => $platform, "social_links" => $social_links));
                        }
                        ?>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                </div>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#social-links-settings-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                appAlert.success(result.message, {duration: 10000});
            }
        });

        Sortable.create($("#social-link-platforms")[0], {
            animation: 150,
            handle: ".move-icon",
            chosenClass: "sortable-chosen",
            ghostClass: "sortable-ghost"
        });

        $("body").on("click", ".social-link-platform-delete", function() {
            $(this).closest(".social-link-platform-item").fadeOut(300, function() {
                $(this).remove();
            });
        });
    });

    //called from the custom link modal: replace the edited row or add a new one
    window.updateSocialLinkPlatformRow = function(result) {
        var $row = $(result.data),
            $existing = $("#social-link-platforms").find(".social-link-platform-item[data-key='" + result.key + "']");

        if ($existing.length) {
            $row.find(".form-check-input").prop("checked", $existing.find(".form-check-input").is(":checked"));
            $existing.replaceWith($row);
        } else {
            $("#social-link-platforms").append($row);
        }

        feather.replace();
    };
</script>
