<?php

use App\Libraries\Custom_field_display;

if (count($custom_fields_list)) {
    $fields = "";
    foreach ($custom_fields_list as $data) {
        if ($data->value) {
            $display = Custom_field_display::get_settings($data);
            if ($display["style"] === "list" && $display["show_label"]) {
                //title line with the icon (fields saved before display settings: box icon), value below it
                $icon = $display["icon"] ? $display["icon"] : ($display["saved"] ? "" : "box");
                $fields .= "<div class='p10'>" . ($icon ? "<i data-feather='" . $icon . "' class='icon-16'></i> " : "") . Custom_field_display::get_field_title($data) . " </div>";
                $fields .= "<div class='p10 pt0 b-b" . ($icon ? " ml15" : "") . "'>" . view("custom_fields/output_" . $data->field_type, array("value" => $data->value)) . "</div>";
            } else {
                $fields .= "<div class='p10 b-b'>" . Custom_field_display::render_field($data) . "</div>";
            }
        }
    }
    if ($fields) {
        ?>

        <div class="card">
            <div class="pnel-body no-padding">
                <?php
                echo $fields;
                ?>
            </div>
        </div>

        <?php
    }
}
?>