<?php echo form_open(get_uri("help/save_imported_articles"), array("id" => "import-articles-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="type" value="<?php echo esc($type); ?>" />
        <div class="form-group">
            <div class="row">
                <label for="import_category_id" class="col-md-3"><?php echo app_lang('category'); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_dropdown("category_id", $categories_dropdown, "", "class='select2 validate-hidden' id='import_category_id' data-rule-required='true' data-msg-required='" . app_lang('field_required') . "'");
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="import_html_files" class="col-md-3"><?php echo app_lang('html_files'); ?></label>
                <div class="col-md-9">
                    <div id="import-html-dropzone" class="help-import-dropzone" role="button" tabindex="0">
                        <i data-feather="upload-cloud" class="icon"></i>
                        <div><?php echo app_lang('file_upload_instruction'); ?></div>
                        <div class="text-off font-12">.html, .htm</div>
                    </div>
                    <input type="file" id="import_html_files" class="hide" accept=".html,.htm,text/html" multiple />
                    <input type="hidden" id="import_files_count" name="files_count" value="" class="validate-hidden" data-rule-required="true" data-msg-required="<?php echo app_lang('field_required'); ?>" />
                    <div id="import-files-data" class="help-import-file-list"></div>
                    <div class="text-off mt5"><?php echo app_lang('import_articles_help_message'); ?></div>

                    <div id="import-file-template" class="hide">
                        <div class="help-import-file">
                            <span class="widget-icon bg-secondary help-category-icon"><i data-feather="file-text" class="icon"></i></span>
                            <div class="help-import-file-info">
                                <div class="help-import-file-title"></div>
                                <div class="help-import-file-name"></div>
                            </div>
                            <a href="#" class="action-option delete align-self-center flex-shrink-0 ml10 js-remove-import-file" title="<?php echo app_lang('delete'); ?>"><i data-feather="x" class="icon-16"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang('status'); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_radio(array(
                        "id" => "import_status_active",
                        "name" => "status",
                        "class" => "form-check-input",
                    ), "active", true);
                    ?>
                    <label for="import_status_active" class="mr15"><?php echo app_lang('active'); ?></label>
                    <?php
                    echo form_radio(array(
                        "id" => "import_status_inactive",
                        "name" => "status",
                        "class" => "form-check-input",
                    ), "inactive", false);
                    ?>
                    <label for="import_status_inactive"><?php echo app_lang('inactive'); ?></label>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="upload" class="icon-16"></span> <?php echo app_lang('import'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        var $form = $("#import-articles-form"),
                $submit = $form.find("[type='submit']");

        $form.appForm({
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 10000});
                if ($("#article-table").length) {
                    $("#article-table").appTable({reload: true});
                } else {
                    location.reload();
                }
            }
        });

        $("#import_category_id").select2();

        //read the files in the browser and post the html as text, one row (with its hidden inputs) per file
        var maxFiles = <?php echo (int) \App\Controllers\Help::IMPORT_MAX_FILES; ?>,
                maxFileSize = <?php echo (int) \App\Controllers\Help::IMPORT_MAX_FILE_SIZE; ?>,
                $dropzone = $("#import-html-dropzone"),
                $fileInput = $("#import_html_files"),
                $fileList = $("#import-files-data"),
                $fileTemplate = $("#import-file-template"),
                pending = 0;

        function formatFileSize(bytes) {
            return bytes < 1024 * 1024 ? Math.max(1, Math.round(bytes / 1024)) + " KB" : (bytes / 1024 / 1024).toFixed(1) + " MB";
        }

        //same title rule as the server: <title>, else the first h1, else the file name (DOMParser doesn't run scripts)
        function getArticleTitle(html, fileName) {
            var doc = new DOMParser().parseFromString(html, "text/html"),
                    titleNode = doc.querySelector("title"),
                    h1Node = doc.querySelector("body h1"),
                    title = titleNode ? $.trim(titleNode.textContent.replace(/\s+/g, " ")) : "";

            if (!title && h1Node) {
                title = $.trim(h1Node.textContent.replace(/\s+/g, " "));
            }
            if (!title) {
                title = $.trim(fileName.replace(/\.html?$/i, "").replace(/[\s_-]+/g, " "));
                title = title.charAt(0).toUpperCase() + title.slice(1);
            }
            return title;
        }

        function updateFilesCount() {
            $("#import_files_count").val($fileList.children().length || "").valid();
        }

        function addFiles(fileList) {
            $.each(Array.prototype.slice.call(fileList || []), function (index, file) {
                if (!/\.html?$/i.test(file.name) || file.size > maxFileSize) {
                    appAlert.error(file.name + ": <?php echo app_lang('invalid_file_type'); ?>");
                    return;
                }

                var fileKey = file.name + "|" + file.size;
                if ($fileList.children().filter(function () {
                    return $(this).data("file_key") === fileKey;
                }).length || $fileList.children().length + pending >= maxFiles) {
                    return; //already added or limit reached
                }

                pending++;
                $submit.prop("disabled", true);

                var reader = new FileReader();
                reader.onload = function (e) {
                    var $row = $fileTemplate.children().first().clone().data("file_key", fileKey); //cloned on use: the icons are rendered by then
                    $row.find(".help-import-file-title").text(getArticleTitle(e.target.result, file.name));
                    $row.find(".help-import-file-name").text(file.name + " · " + formatFileSize(file.size));
                    $("<input type='hidden' name='file_names[]' />").val(file.name).appendTo($row);
                    $("<input type='hidden' name='file_contents[]' data-encode_ajax_post_data='1' />").val(e.target.result).appendTo($row);
                    $fileList.append($row);
                };
                reader.onloadend = function () {
                    pending--;
                    if (!pending) {
                        updateFilesCount();
                        $submit.prop("disabled", false);
                    }
                };
                reader.readAsText(file);
            });
        }

        $dropzone.on("click", function () {
            $fileInput.trigger("click");
        }).on("keydown", function (e) {
            if (e.which === 13 || e.which === 32) {
                e.preventDefault();
                $fileInput.trigger("click");
            }
        }).on("dragenter dragover", function (e) {
            e.preventDefault();
            $dropzone.addClass("is-dragover");
        }).on("dragleave drop", function (e) {
            e.preventDefault();
            $dropzone.removeClass("is-dragover");
        }).on("drop", function (e) {
            addFiles(e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files);
        });

        $fileInput.on("change", function () {
            addFiles(this.files);
            this.value = ""; //allow selecting the same file again after removing it
        });

        $fileList.on("click", ".js-remove-import-file", function (e) {
            e.preventDefault();
            $(this).closest(".help-import-file").remove();
            updateFilesCount();
        });
    });
</script>
