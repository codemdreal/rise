<?php
//on/off option: switch, title and an optional one line description
$switch_row = function ($name, $label, $checked, $help = "", $container_id = "", $value = "1", $input_id = "") {
    $input_id = $input_id ? $input_id : $name;
    $help_html = $help ? "<span class='cf-switch-option-description'>" . app_lang($help) . "</span>" : "";
    $container = $container_id ? " id='$container_id'" : "";
    return "<div class='form-check form-switch cf-switch-option'$container>"
        . form_checkbox($name, $value, $checked ? true : false, "id='$input_id' class='form-check-input'")
        . "<label for='$input_id' class='form-check-label'><span class='cf-switch-option-title'>" . app_lang($label) . "</span>" . $help_html . "</label>"
        . "</div>";
};

$client_related_contexts = \App\Libraries\Custom_field_display::CLIENT_CONTEXTS;
$has_where_to_show = $document_flags || $positions;
?>

<?php echo form_open(get_uri("custom_fields/save"), array("id" => "custom-field-form", "class" => "general-form custom-field-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="related_to" value="<?php echo $related_to; ?>" />

        <!-- general -->
        <div class="settings-section">
            <?php
            echo view("custom_fields/form/input_fields", array("parts" => array("general")));
            ?>
        </div>

        <!-- behavior -->
        <div class="settings-section">
            <?php
            echo $switch_row("required", "required", $model_info->required);

            if ($related_to != "events") {
                echo $switch_row("add_filter", "add_filter", $model_info->add_filter, "", "add_filter_container");
            }

            if ($related_to != "events") {
                echo $switch_row("show_in_table", "show_in_table", $model_info->show_in_table);
            }

            if ($related_to === "leads" || $related_to === "tasks") {
                echo $switch_row("show_on_kanban_card", "show_on_kanban_card", $model_info->show_on_kanban_card);
            }

            if ($related_to === "leads") {
                echo $switch_row("show_in_embedded_form", "show_in_embedded_form", $model_info->show_in_embedded_form);
            }
            ?>
        </div>

        <!-- visibility -->
        <?php if ($related_to != "events") { ?>
            <div class="settings-section">
                <?php
                echo $switch_row("visible_to_admins_only", "visible_to_admins_only", $model_info->visible_to_admins_only, "", "visible_to_admins_only_container");

                if (in_array($related_to, $client_related_contexts)) {
                    echo $switch_row("hide_from_clients", "hide_from_clients", $model_info->hide_from_clients, "", "hide_from_clients_container");
                }

                if ($related_to === "clients" || $related_to === "client_contacts") {
                    echo $switch_row("disable_editing_by_clients", "disable_editing_by_clients", $model_info->disable_editing_by_clients, "", "disable_editing_by_clients_container");
                }

                echo $switch_row("editable_by_admins_only", "editable_by_admins_only", $model_info->editable_by_admins_only, "", "editable_by_admins_only_container");
                ?>
                <div id="cf-visibility-document-note" class="text-off font-12 hide"><i data-feather="info" class="icon-14"></i> <?php echo app_lang("cf_visibility_document_note"); ?></div>
            </div>
        <?php } ?>

        <!-- where to show -->
        <?php if ($has_where_to_show) { ?>
            <div class="settings-section">
                <?php

                foreach ($document_flags as $flag => $flag_title) {
                    echo $switch_row($flag, $flag_title, $model_info->$flag);
                }

                foreach ($positions as $position_key => $position) {
                    echo $switch_row("display_positions[]", get_array_value($position, "title"), in_array($position_key, $display_settings["positions"]), get_array_value($position, "description"), "", $position_key, "display_position_" . $position_key);
                }
                ?>
            </div>
        <?php } ?>

        <!-- display: how the field looks on the details pages, documents and the places above -->
        <div class="settings-section" id="cf-display-section">
            <?php
            echo $switch_row("display_show_label", "label", $display_settings["show_label"]);
            ?>

            <div class="form-group">
                <div class="row">
                    <label for="display_style" class="col-md-3"><?php echo app_lang("style"); ?></label>
                    <div class="col-md-9">
                        <?php
                        echo form_dropdown("display_style", array(
                            "list" => app_lang("list"),
                            "stacked" => app_lang("cf_style_stacked"),
                            "highlight" => app_lang("cf_style_highlight")
                        ), $display_settings["style"], "class='select2' id='display_style'");
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="display_icon" class="col-md-3"><?php echo app_lang("icon"); ?></label>
                    <div class="col-md-9">
                        <?php echo view("includes/icon_dropdown", array("name" => "display_icon", "selected_icon" => $display_settings["icon"])); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- advanced -->
        <div class="settings-section">
            <?php echo view("custom_fields/form/input_fields", array("parts" => array("advanced"))); ?>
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

        $("#custom-field-form").appForm({
            onSuccess: function(result) {
                if (typeof window.loadCustomFieldList === "function") {
                    window.loadCustomFieldList("<?php echo $related_to; ?>");
                } else {
                    window.location = "<?php echo get_uri("custom_fields/view/" . $related_to); ?>";
                }
            }
        });

        $("#display_style").select2();

        //document places (invoice, estimate...) are seen by clients, so the visibility options don't apply there
        var documentFlags = "#show_in_invoice, #show_in_estimate, #show_in_proposal, #show_in_contract, #show_in_subscription, #show_in_order";

        function showHideFields() {
            $("#hide_from_clients_container").show();
            $("#visible_to_admins_only_container").show();
            $("#disable_editing_by_clients_container").show();
            $("#editable_by_admins_only_container").show();

            var inDocument = $(documentFlags).filter(":checked").length > 0;
            $("#cf-visibility-document-note").toggleClass("hide", !inDocument);

            if (inDocument) {
                $("#hide_from_clients_container").hide();
                $("#visible_to_admins_only_container").hide();
            }

            if ($("#visible_to_admins_only").is(":checked")) {
                $("#hide_from_clients_container").hide();
                $("#disable_editing_by_clients_container").hide();
                $("#editable_by_admins_only_container").hide(); //only admins can see it, so only admins can edit it
            }

            //only admins can edit it, so clients can't edit it either
            if ($("#hide_from_clients").is(":checked") || $("#editable_by_admins_only").is(":checked")) {
                $("#disable_editing_by_clients_container").hide();
            }

        }

        showHideFields();
        $(documentFlags + ", #visible_to_admins_only, #hide_from_clients, #editable_by_admins_only").click(function() {
            showHideFields();
        });

        $("#template_variable_name").on('input', function() {
            $(this).val($(this).val().toUpperCase().replace(/[^A-Z0-9_]/g, ''));
        });
    });
</script>
