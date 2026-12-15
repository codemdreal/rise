<?php
//fields of a display position (see App\Libraries\Custom_field_display::render)
use App\Libraries\Custom_field_display;
?>
<div class="cf-display <?php echo isset($extra_class) && $extra_class ? $extra_class : ""; ?>"<?php echo $position ? " data-position='" . esc($position) . "'" : ""; ?>>
    <?php
    foreach ($fields as $field) {
        echo Custom_field_display::item_html(Custom_field_display::get_field_title($field), view("custom_fields/output_" . $field->field_type, array("value" => $field->value)), $field->display);
    }
    ?>
</div>
