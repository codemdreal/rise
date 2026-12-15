<div class="tab-content">
    <?php
    $reload_url = get_uri("team_members/view/" . $user_id . "/social");
    $save_url = get_uri("team_members/save_social_links/" . $user_id);
    $show_submit = true;

    if (isset($user_type)) {
        if ($user_type === "client") {
            $reload_url = "";
            $save_url = get_uri("clients/save_contact_social_links/" . $user_id);
            if (isset($can_edit_clients) && !$can_edit_clients) {
                $show_submit = false;
            }
        } else if ($user_type === "lead") {
            $reload_url = "";
            $save_url = get_uri("leads/save_contact_social_links/" . $user_id);
        }
    }

    echo form_open($save_url, array("id" => "social-links-form", "class" => "general-form", "role" => "form"));
    ?>
    <div class="card border-top-0 rounded-top-0">
        <div class=" card-header">
            <h4> <?php echo app_lang('social_links'); ?></h4>
        </div>
        <div class="card-body">
            <?php
            $social_links_library = new \App\Libraries\Social_links();
            $user_links = $social_links_library->get_user_links($model_info);
            $platforms = $social_links_library->get_platforms();

            if (!$platforms) {
                $show_submit = false;
                echo "<div class='text-off'>" . app_lang("no_social_links_enabled") . "</div>";
            } else {
                echo "<p class='text-off mb20'>" . app_lang("social_links_profile_help") . "</p>";
            }
            ?>
            <div class="social-links-form-grid">
                <?php
                foreach ($platforms as $key => $platform) {
                    $value = get_array_value($user_links, $key);
                    $open_url = $social_links_library->get_url($value, $platform);
                    ?>
                    <div class="social-links-form-field">
                        <label for="social_link_<?php echo $key; ?>"><?php echo esc($platform["title"]); ?></label>
                        <div class="input-group">
                            <span class="input-group-text social-link-platform-icon"><?php echo $social_links_library->get_icon_html($platform); ?></span>
                            <?php
                            echo form_input(array(
                                "id" => "social_link_" . $key,
                                "name" => "links[$key]",
                                "value" => $value,
                                "class" => "form-control js-social-link-input",
                                "placeholder" => $platform["placeholder"],
                                "autocomplete" => "off"
                            ), "", $show_submit ? "" : "readonly");
                            ?>
                            <a href="<?php echo $open_url ? esc($open_url, "attr") : "#"; ?>" target="_blank" rel="noopener noreferrer nofollow" class="btn btn-default social-link-open-button js-social-link-open <?php echo $open_url ? "" : "is-empty"; ?>" title="<?php echo app_lang("open_in_new_tab"); ?>"><i data-feather="external-link" class="icon-16"></i></a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
        <?php if ($show_submit) { ?>
            <div class="card-footer rounded-0">
                <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
            </div>
        <?php } ?>
    </div>
    <?php echo form_close(); ?>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        //keep the open button in sync with the typed link
        $("#social-links-form").on("input", ".js-social-link-input", function() {
            //only https links are opened, the server validates the platform domain on save
            var value = $.trim($(this).val()).replace(/^http:\/\//i, "https://"),
                url = value && !/^[a-z][a-z0-9+.\-]*:/i.test(value) ? "https://" + value.replace(/^\/+/, "") : value;

            if (!/^https:\/\/[^\s"'<>\\`]+$/i.test(url)) {
                url = "";
            }

            $(this).closest(".input-group").find(".js-social-link-open").attr("href", url || "#").toggleClass("is-empty", !url);
        });

        $("#social-links-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });

                var reloadUrl = "<?php echo $reload_url; ?>";
                if (reloadUrl) {
                    setTimeout(function() {
                        window.location.href = reloadUrl;
                    }, 500);
                }

            }
        });
    });
</script>