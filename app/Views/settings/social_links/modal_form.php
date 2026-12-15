<?php echo form_open(get_uri("settings/save_social_link_platform"), array("id" => "social-link-platform-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="key" value="<?php echo esc($model_info->key); ?>" />
        <input type="hidden" name="icon_name" value="<?php echo esc($model_info->icon_name); ?>" />

        <div class="form-group">
            <div class="row">
                <label for="social_link_platform_title" class="col-md-3"><?php echo app_lang('title'); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "social_link_platform_title",
                        "name" => "title",
                        "value" => $model_info->title,
                        "class" => "form-control",
                        "placeholder" => app_lang('title'),
                        "autofocus" => true,
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="social_link_platform_icon" class="col-md-3"><?php echo app_lang('icon'); ?></label>
                <div class="col-md-9">
                    <div class="d-flex align-items-center">
                        <span id="social-link-platform-icon-preview" class="social-link-platform-icon mr15 <?php echo $model_info->icon_name ? "" : "hide"; ?>">
                            <img src="<?php echo $model_info->icon_name ? esc($social_links->get_icon_url($model_info->icon_name)) : ""; ?>" alt="" class="icon-16" />
                        </span>
                        <?php
                        echo form_upload(array(
                            "id" => "social_link_platform_icon",
                            "name" => "icon_file",
                            "accept" => ".svg,.png,.jpg,.jpeg,.gif,.webp",
                            "class" => "no-outline hidden-input-file"
                        ));
                        ?>
                        <label for="social_link_platform_icon" class="btn btn-default mb0">
                            <i data-feather="upload" class="icon-14"></i> <?php echo app_lang("upload_icon"); ?>
                        </label>
                    </div>
                    <div class="text-off font-12 mt5"><?php echo app_lang("social_link_icon_help"); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#social-link-platform-form").appForm({
            onSuccess: function(result) {
                window.updateSocialLinkPlatformRow(result);
            }
        });

        $("#social_link_platform_icon").on("change", function() {
            var file = this.files && this.files[0];
            if (!file) {
                return;
            }

            var reader = new FileReader();
            reader.onload = function(e) {
                $("#social-link-platform-icon-preview").removeClass("hide").find("img").attr("src", e.target.result);
            };
            reader.readAsDataURL(file);
        });
    });
</script>
