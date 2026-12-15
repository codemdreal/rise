<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "custom_fields";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>
        <div class="col-sm-9 col-lg-10">
            <div class="row">
                <div class="col-md-4 col-lg-3">
                    <div id="custom-field-context-box" class="card bg-white">
                        <div class="page-title clearfix">
                            <h4><?php echo app_lang("custom_fields"); ?></h4>
                        </div>

                        <?php
                        //group the contexts: Clients & leads, Sales, Projects & work, Team, Store...
                        $groups = array();
                        foreach ($contexts as $context_key => $context) {
                            $groups[get_array_value($context, "group") ? $context["group"] : "other"][$context_key] = $context;
                        }
                        ?>

                        <!-- phone: one dropdown instead of the long list -->
                        <div class="p15 d-md-none">
                            <select id="custom-field-context-dropdown" class="form-control">
                                <?php foreach ($groups as $group => $group_contexts) { ?>
                                    <optgroup label="<?php echo app_lang($group); ?>">
                                        <?php foreach ($group_contexts as $context_key => $context) { ?>
                                            <option value="<?php echo $context_key; ?>" <?php echo $context_key === $tab ? "selected" : ""; ?>><?php echo app_lang($context["title"]); ?></option>
                                        <?php } ?>
                                    </optgroup>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="cf-context-list d-none d-md-block">
                            <?php foreach ($groups as $group => $group_contexts) { ?>
                                <div class="cf-context-group-title"><?php echo app_lang($group); ?></div>
                                <ul class="list-group help-catagory">
                                    <?php foreach ($group_contexts as $context_key => $context) {
                                        $count = get_array_value($field_counts, $context_key);
                                        ?>
                                        <a href="<?php echo get_uri("custom_fields/view/" . $context_key); ?>" class="list-group-item cf-context-item clickable <?php echo $context_key === $tab ? "active" : ""; ?>" data-related_to="<?php echo $context_key; ?>" data-title="<?php echo app_lang($context["title"]); ?>">
                                            <span><?php echo app_lang($context["title"]); ?></span>
                                            <span class="cf-context-count js-cf-context-count" data-related_to="<?php echo $context_key; ?>"><?php echo $count ? $count : ""; ?></span>
                                        </a>
                                    <?php } ?>
                                </ul>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-8 col-lg-9">
                    <div class="card bg-white">
                        <div class="page-title clearfix">
                            <h4 id="custom-field-context-title"><?php echo app_lang(get_array_value($contexts[$tab], "title")); ?></h4>
                            <div class="title-button-group">
                                <?php echo modal_anchor(get_uri("custom_fields/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_field'), array("class" => "btn btn-default", "id" => "add-field-button", "data-post-related_to" => $tab, "title" => app_lang('add_field'))); ?>
                            </div>
                        </div>

                        <div class="card-body">
                            <div id="custom-field-list" class="cf-field-list"></div>
                            <div id="custom-field-empty" class="cf-field-empty hide">
                                <i data-feather="layers" class="icon-24"></i>
                                <div class="mt10"><?php echo app_lang("no_record_found"); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var currentRelatedTo = "<?php echo $tab; ?>",
            listUrl = "<?php echo_uri("custom_fields/list_data"); ?>",
            sortUrl = "<?php echo_uri("custom_fields/update_field_sort_values"); ?>",
            viewUrl = "<?php echo_uri("custom_fields/view"); ?>",
            $list = $("#custom-field-list"),
            sortable = null;

        //load the field rows of a context
        window.loadCustomFieldList = function(relatedTo) {
            relatedTo = relatedTo || currentRelatedTo;
            currentRelatedTo = relatedTo;

            appAjaxRequest({
                url: listUrl + "/" + relatedTo,
                type: "POST",
                dataType: "json",
                success: function(response) {
                    if (relatedTo !== currentRelatedTo) {
                        return; //another context was selected meanwhile
                    }

                    $list.html(response.data.join(""));
                    $("#custom-field-empty").toggleClass("hide", response.data.length > 0);
                    $(".js-cf-context-count[data-related_to='" + relatedTo + "']").text(response.count ? response.count : "");
                    feather.replace();
                }
            });
        };

        //select a context: list, title, add button, url
        var selectContext = function(relatedTo) {
            var $item = $(".cf-context-item[data-related_to='" + relatedTo + "']");
            if (!$item.length) {
                return;
            }

            $(".cf-context-item").removeClass("active");
            $item.addClass("active");
            $("#custom-field-context-dropdown").val(relatedTo);
            $("#custom-field-context-title").text($item.attr("data-title"));
            $("#add-field-button").attr("data-post-related_to", relatedTo);

            try {
                history.replaceState(null, "", viewUrl + "/" + relatedTo);
            } catch (e) {}

            $list.html("");
            loadCustomFieldList(relatedTo);
        };

        $(".cf-context-item").click(function(e) {
            e.preventDefault();
            selectContext($(this).attr("data-related_to"));
        });

        $("#custom-field-context-dropdown").change(function() {
            selectContext($(this).val());
        });

        //drag and drop sorting
        sortable = Sortable.create($list[0], {
            animation: 150,
            handle: ".move-icon",
            chosenClass: "sortable-chosen",
            ghostClass: "sortable-ghost",
            onUpdate: function() {
                appLoader.show();

                var data = "";
                $.each($list.find(".field-row"), function(index, ele) {
                    if (data) {
                        data += ",";
                    }
                    data += $(ele).attr("data-id") + "-" + index;
                });

                appAjaxRequest({
                    url: sortUrl + "/" + currentRelatedTo,
                    type: "POST",
                    data: {
                        sort_values: data
                    },
                    success: function() {
                        appLoader.hide();
                    }
                });
            }
        });

        $('body').on('click', 'a[data-action=delete-custom-field]', function(e) {
            deleteConfirmationHandler(e, function() {
                loadCustomFieldList();
            });
        });

        loadCustomFieldList(currentRelatedTo);
    });
</script>
