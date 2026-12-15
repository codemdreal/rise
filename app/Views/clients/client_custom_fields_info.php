<?php
$fields = "";
if (count($custom_fields_list)) {
    foreach ($custom_fields_list as $data) {
        if ($data->value) {
            $fields .= "<li class='list-group-item first-child-no-top-style'>"
                . \App\Libraries\Custom_field_display::render_field($data, array("bold_label" => true, "type_icon" => true))
                . "</li>";
        }
    }
}

if ($fields) {
?>
    <div class="card">
        <div class="card-header fw-bold">
            <span class="d-inline-block mt-1">
                <i data-feather="list" class="icon-16"></i> &nbsp;<?php echo app_lang("custom_fields"); ?>
            </span>

            <div class="float-end">
                <?php
                $in_left_section = isset($custom_fields_card_layout) && $custom_fields_card_layout == "left_section";
                $layout_options = $in_left_section ? array("right_panel" => app_lang("move_to_right_panel")) : array("left_section" => app_lang("move_to_left_section"));
                echo view("clients/layout_settings_dropdown", array("view_type" => "overview", "context" => "client_details_custom_fields", "layout_options" => $layout_options), array("saveData" => false));
                ?>
            </div>
        </div>
        <div class="card-body">
            <ul class="list-group info-list pt0">
                <?php echo $fields; ?>
            </ul>
        </div>
    </div>
<?php } ?>