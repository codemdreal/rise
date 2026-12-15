<?php echo form_open(get_uri($controller_slag . "/save_from_excel_file"), array("id" => "import-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix import-modal-body">
    <input type="hidden" name="agent_id" value="<?php echo isset($agent_id) ? $agent_id : ""; ?>" />
    <div class="container-fluid">
        <div id="upload-area">
            <?php
            echo view("includes/multi_file_uploader", array(
                "upload_url" => get_uri($controller_slag . "/upload_excel_file"),
                "validation_url" => get_uri($controller_slag . "/validate_import_file"),
                "max_files" => 1,
                "hide_description" => (isset($show_description) && $show_description) ? false : true,
                "disable_button_type" => true
            ));
            ?>
        </div>
        <input type="hidden" name="file_name" id="import_file_name" value="" />
        <div id="preview-area"></div>
    </div>
</div>

<div class="modal-footer">
    <?php echo anchor($controller_slag . "/download_sample_excel_file", "<i data-feather='download' class='icon-16'></i> " . app_lang("download_sample_file"), array("title" => app_lang("download_sample_file"), "class" => "btn btn-default float-start")); ?>
    <button type="button" class="btn btn-default cancel-upload" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button id="form-previous" type="button" class="btn btn-default hide"><span data-feather="arrow-left-circle" class="icon-16"></span> <?php echo app_lang('back'); ?></button>
    <button id="form-next" type="button" disabled="true" class="btn btn-info text-white"><span data-feather="arrow-right-circle" class="icon-16"></span> <?php echo app_lang('next'); ?></button>
    <button id="form-submit" type="button" disabled="true" class="btn btn-primary start-upload hide"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('upload'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        //the rows are saved in batches (see Excel_import::save_from_excel_file), so big files don't hit the server time limit
        $("#import-form").on("submit", function(e) {
            e.preventDefault();
            return false;
        });

        var $uploadArea = $("#upload-area"),
            $previewArea = $("#preview-area"),
            $previousButton = $("#form-previous"),
            $nextButton = $("#form-next"),
            $modalBody = $(".import-modal-body"),
            $submitButton = $("#form-submit"),
            $ajaxModal = $("#ajaxModal");

        //preview step: full screen modal, only the body scrolls so the footer buttons stay visible
        var fullscreenClasses = "d-flex flex-column flex-grow-1 overflow-hidden";

        function addLargeModal() {
            $ajaxModal.find("div.modal-dialog").addClass("modal-fullscreen");
            $("#ajaxModalContent, #import-form").addClass(fullscreenClasses);
            $modalBody.css("height", "");
        }

        function removeLargeModal() {
            $ajaxModal.find("div.modal-dialog").removeClass("modal-fullscreen");
            $("#ajaxModalContent").removeClass(fullscreenClasses);
            $("#import-form").removeClass(fullscreenClasses);
        }

        removeLargeModal(); //reset any full screen state on loading modal
        $ajaxModal.one("hidden.bs.modal", removeLargeModal);

        function showImportProgress(imported, total) {
            var percent = total ? Math.round((imported / total) * 100) : 0;
            $previewArea.find(".import-progress-text").text("<?php echo app_lang('processing'); ?>: " + imported + " / " + total);
            $previewArea.find(".progress-bar").css("width", percent + "%").attr("aria-valuenow", percent);
        }

        function onImportFailed(message) {
            appAlert.error(message || "<?php echo app_lang('error_occurred'); ?>");
            $previousButton.prop("disabled", false);
        }

        function importBatch(offset) {
            var data = $("#import-form").serializeArray();
            data.push({name: "offset", value: offset});

            appAjaxRequest({
                url: "<?php echo get_uri($controller_slag . '/save_from_excel_file') ?>",
                type: 'POST',
                dataType: 'json',
                data: data,
                success: function(result) {
                    if (!result.success) {
                        onImportFailed(result.message);
                        return;
                    }

                    showImportProgress(result.imported, result.total);

                    if (result.done) {
                        appAlert.success(result.message, {duration: 10000});
                        var reopenParent = $("#ajaxModalContent").find(".modal-body").attr("data-trigger-on-modal-close");
                        $ajaxModal.modal("hide");
                        if (!reopenParent) {
                            location.reload();
                        }
                    } else {
                        importBatch(result.imported);
                    }
                },
                error: function() {
                    onImportFailed();
                }
            });
        }

        $submitButton.click(function() {
            $submitButton.prop("disabled", true);
            $previousButton.prop("disabled", true);
            $previewArea.html('<div class="import-progress p20"><div class="import-progress-text mb10"><?php echo app_lang('processing'); ?>...</div><div class="progress"><div class="progress-bar" role="progressbar" style="width: 0%" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div></div></div>');
            importBatch(0);
        });

        //validate the uploaded excel file by clicking next
        $nextButton.click(function() {
            var fileName = $("#uploaded-file-previews").find("input[type=hidden]:eq(1)").val();
            if (!fileName) {
                appAlert.error("<?php echo app_lang('something_went_wrong'); ?>");
                return false;
            }
            appLoader.show({
                container: ".import-modal-body",
                css: "left:0;"
            });
            var $button = $(this);
            $button.attr("disabled", true);

            $("#import_file_name").val(fileName);


            appAjaxRequest({
                url: "<?php echo get_uri($controller_slag . '/validate_import_file_data') ?>",
                type: 'POST',
                dataType: 'json',
                data: {
                    file_name: fileName
                },
                success: function(result) {
                    appLoader.hide();
                    $button.removeAttr('disabled');

                    if (result.success) {
                        $uploadArea.addClass("hide");
                        $nextButton.addClass("hide");
                        $previousButton.removeClass("hide");
                        $submitButton.removeClass("hide");
                        $previewArea.removeClass("hide");

                        $previewArea.html(result.table_data);
                        addLargeModal();

                        if (result.got_error) {
                            $submitButton.prop("disabled", true);
                        } else {
                            $submitButton.prop("disabled", false);
                        }
                    } else {
                        appAlert.error(result.message);
                    }
                }
            });


        });

        $previousButton.click(function() {
            $(this).addClass("hide");
            $submitButton.addClass("hide");
            $uploadArea.removeClass("hide");
            $previewArea.addClass("hide");
            $nextButton.removeClass("hide");

            removeLargeModal();
        });
    });
</script>