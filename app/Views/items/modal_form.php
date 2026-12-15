<?php echo form_open(get_uri("items/save"), array("id" => "item-form", "class" => "general-form", "role" => "form")); ?>
<div id="items-dropzone" class="post-dropzone">
    <div class="modal-body clearfix">
        <div class="container-fluid">
            <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

            <?php if ($model_info->id) { ?>
                <div class="form-group">
                    <div class="row">
                        <div class="col-md-12 text-off"> <?php echo app_lang('item_edit_instruction'); ?></div>
                    </div>
                </div>
            <?php } ?>

            <div class="form-section">
                <div class="form-group">
                    <div class="row">
                        <label for="title" class=" col-md-3"><?php echo app_lang('title'); ?></label>
                        <div class="col-md-9">
                            <?php
                            echo form_input(array(
                                "id" => "title",
                                "name" => "title",
                                "value" => $model_info->title,
                                "class" => "form-control validate-hidden",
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
                        <label for="category_id" class=" col-md-3"><?php echo app_lang('category'); ?></label>
                        <div class=" col-md-9">
                            <?php
                            echo form_dropdown("category_id", $categories_dropdown, $model_info->category_id, "class='select2 validate-hidden' id='category_id' data-rule-required='true', data-msg-required='" . app_lang('field_required') . "'");
                            ?>
                        </div>
                    </div>
                </div>

                <?php echo view("custom_fields/form/prepare_context_fields", array("custom_fields" => $custom_fields, "label_column" => "col-md-3", "field_column" => " col-md-9")); ?>

                <?php
                //plugins can add their own fields to every item (no store module needed), name them plugin_data[<plugin>][<key>]
                app_hooks()->do_action("app_hook_item_modal_form_extension", $model_info);
                ?>
                <input type="hidden" name="has_plugin_data" value="1" />
            </div>

            <div class="form-section">
                <div class="form-group">
                    <div class="row">
                        <label for="description" class="col-md-3"><?php echo app_lang('description'); ?></label>
                        <div class=" col-md-9">
                            <?php
                            echo form_textarea(array(
                                "id" => "description",
                                "name" => "description",
                                "value" => $description,
                                "class" => "form-control",
                                "placeholder" => app_lang('description')
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-group">
                    <div class="row">
                        <label for="item_rate" class=" col-md-3"><?php echo app_lang('rate'); ?></label>
                        <div class="col-md-4">
                            <?php
                            echo form_input(array(
                                "id" => "item_rate",
                                "name" => "item_rate",
                                "value" => $model_info->rate ? to_decimal_format($model_info->rate) : "",
                                "class" => "form-control",
                                "placeholder" => app_lang('rate'),
                                "data-rule-required" => true,
                                "data-msg-required" => app_lang("field_required"),
                            ));
                            ?>
                        </div>
                        <label for="unit_type" class=" col-md-2"><?php echo app_lang('unit_type'); ?></label>
                        <div class="col-md-3">
                            <?php
                            echo form_input(array(
                                "id" => "unit_type",
                                "name" => "unit_type",
                                "value" => $model_info->unit_type,
                                "class" => "form-control",
                                "placeholder" => 'Ex: hours, pc, etc.'
                            ));
                            ?>
                        </div>
                    </div>
                </div>

                <?php echo view("includes/item_tax_fields", array("model_info" => $model_info, "taxes_in_one_row" => true)); ?>
            </div>


                        <!--<div class="form-group">
                <div class="row">
                    <label for="taxable" class=" col-md-3 col-xs-5 col-sm-4"><?php //echo app_lang('taxable'); 
                                                                                ?></label>
                    <div class=" col-md-9 col-xs-7 col-sm-8">
                        <?php
                        // echo form_checkbox("taxable", "1", $model_info->taxable ? true : false, "id='taxable' class='form-check-input'");
                        ?>                       
                    </div>
                </div>
            </div>-->

            <?php if (get_setting("module_order")) { ?>
                <!-- store images: size that fits the store image ratio setting -->
                <div class="text-off mb10 store-image-size-recommendation">
                    <i data-feather="image" class="icon-16"></i>
                    <?php echo sprintf(app_lang("store_image_size_recommendation"), \App\Libraries\Store_manager::get_recommended_image_size(), \App\Libraries\Store_manager::get_image_ratio()); ?>
                </div>
            <?php } ?>

            <!-- images, videos and video links: one sortable list, the order is posted with item_media[] -->
            <div class="item-media-section">
                <?php $item_media = \App\Libraries\Item_media::get_media_list($model_info->files); ?>
                <div class="item-media-list" id="item-media-list">
                    <?php
                    foreach ($item_media as $media) {
                        echo view("items/media_tile", array("media" => $media));
                    }
                    ?>
                </div>
                <div class="text-off mt10 item-media-help <?php echo $item_media ? "" : "hide"; ?>"><i data-feather="move" class="icon-14"></i> <?php echo app_lang("item_image_sorting_help_message"); ?></div>

                <div class="item-video-link-form hide mt15" id="item-video-link-form">
                    <div class="input-group">
                        <input type="text" class="form-control" id="item-video-link-input" placeholder="<?php echo app_lang("video_link_placeholder"); ?>" autocomplete="off" />
                        <button type="button" class="btn btn-default" id="item-video-link-add-button"><i data-feather="plus-circle" class="icon-16"></i> <?php echo app_lang("add"); ?></button>
                    </div>
                </div>
            </div>

            <!-- dropzone preview template, the previews are moved into the media list -->
            <div class="post-file-dropzone-scrollbar hide item-media-dropzone-previews">
                <div class="post-file-previews">
                    <div class="post-file-upload-row item-media-tile item-media-new" data-type="image">
                        <img data-dz-thumbnail alt="" />
                        <span data-dz-remove class="item-media-delete" title="<?php echo app_lang("delete"); ?>"><i data-feather="x" class="icon-14"></i></span>
                        <div class="progress upload-progress-sm active m0" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-warning" style="width:0%;" data-dz-uploadprogress></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div class="modal-footer">
        <div class="float-start me-auto">
            <button class="btn btn-default upload-file-button round" type="button" style="color:#7988a2"><i data-feather="camera" class="icon-16"></i> <?php echo app_lang("upload_file"); ?></button>
            <button class="btn btn-default round ms-1" id="item-video-link-button" type="button" style="color:#7988a2"><i data-feather="youtube" class="icon-16"></i> <?php echo app_lang("add_video_link"); ?></button>
        </div>
        <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
        <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
    </div>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        var uploadUrl = "<?php echo get_uri("uploader/upload_file"); ?>";
        var validationUri = "<?php echo get_uri("uploader/validate_image_or_video_file"); ?>";

        var dropzone = attachDropzoneWithForm("#items-dropzone", uploadUrl, validationUri);

        //media list: uploaded images/videos and video links in one sortable list
        var $mediaList = $("#item-media-list");

        var updateMediaHelp = function() {
            $(".item-media-help").toggleClass("hide", !$mediaList.children(".item-media-tile").length);
        };

        Sortable.create($mediaList[0], {
            animation: 150,
            chosenClass: "sortable-chosen",
            ghostClass: "sortable-ghost",
            filter: ".item-media-delete, .item-media-fullscreen",
            preventOnFilter: false
        });

        //new uploads: move the dropzone preview into the list, videos get their first frame as the preview
        dropzone.on("addedfile", function(file) {
            var $tile = $(file.previewElement);
            $tile.append($("<input type='hidden' name='item_media[]' />").val("new:" + file.name));

            if (file.type && file.type.indexOf("video/") === 0) {
                var videoUrl = URL.createObjectURL(file);
                $tile.attr({"data-type": "video", "data-src": videoUrl});
                $tile.find("img[data-dz-thumbnail]").replaceWith($("<video preload='metadata' muted playsinline tabindex='-1'></video>").attr("src", videoUrl + "#t=0.1"));
                $tile.append("<span class='media-play-icon'><i data-feather='play' class='icon-14'></i></span><span class='item-media-fullscreen' title='<?php echo app_lang("full_screen"); ?>'><i data-feather='maximize' class='icon-14'></i></span>");
            }

            $mediaList.append($tile);
            feather.replace();
            updateMediaHelp();
        });

        dropzone.on("removedfile", function(file) {
            var videoUrl = $(file.previewElement).attr("data-src");
            if (videoUrl && videoUrl.indexOf("blob:") === 0) {
                URL.revokeObjectURL(videoUrl);
            }
            updateMediaHelp();
        });

        //saved media: a deleted file is posted with delete_file[], a video link is only removed from the list
        $mediaList.on("click", ".item-media-tile:not(.item-media-new) .item-media-delete", function() {
            var $tile = $(this).closest(".item-media-tile"),
                fileName = $(this).attr("data-file_name");

            if (fileName) {
                $tile.after($("<input type='hidden' name='delete_file[]' />").val(fileName));
            }
            $tile.remove();
            updateMediaHelp();
        });

        $mediaList.on("click", ".item-media-fullscreen", function() {
            var $tile = $(this).closest(".item-media-tile");
            showVideoInFullscreen($tile.attr("data-src"), $tile.attr("data-type") === "video_url");
        });

        //video links (youtube, vimeo...)
        var $videoLinkForm = $("#item-video-link-form"),
            $videoLinkInput = $("#item-video-link-input");

        $("#item-video-link-button").on("click", function() {
            $videoLinkForm.toggleClass("hide");
            if (!$videoLinkForm.hasClass("hide")) {
                $videoLinkInput.focus();
            }
        });

        var addVideoLink = function() {
            var videoUrl = $.trim($videoLinkInput.val());
            if (!videoUrl) {
                $videoLinkInput.focus();
                return;
            }

            appAjaxRequest({
                url: "<?php echo get_uri("items/video_link_media"); ?>",
                type: "POST",
                dataType: "json",
                data: {video_url: videoUrl},
                success: function(response) {
                    if (response.success) {
                        $mediaList.append(response.html);
                        feather.replace();
                        updateMediaHelp();
                        $videoLinkInput.val("");
                        $videoLinkForm.addClass("hide");
                    } else {
                        appAlert.error(response.message);
                    }
                }
            });
        };

        $("#item-video-link-add-button").on("click", addVideoLink);
        $videoLinkInput.on("keydown", function(e) {
            if (e.which === 13) {
                e.preventDefault(); //don't submit the item form
                addVideoLink();
            }
        });

        $("#item-form").appForm({
            onSuccess: function(result) {
                if (window.refreshAfterUpdate) {
                    window.refreshAfterUpdate = false;
                    location.reload();
                } else {
                    $("#item-table").appTable({
                        newData: result.data,
                        dataId: result.id
                    });
                }
            }
        });

        $("#item-form .select2").select2();

        $('#item-form [data-bs-toggle="tooltip"]').tooltip();
    });
</script>