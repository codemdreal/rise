<?php
//fields of a display position for documents/PDF: inline styles only, no icons (see App\Libraries\Custom_field_display::render)
use App\Libraries\Custom_field_display;
?>
<table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
    <?php foreach ($fields as $field) {
        $display = $field->display;
        $title = Custom_field_display::get_field_title($field);
        $value = view("custom_fields/output_" . $field->field_type, array("value" => $field->value));
        ?>
        <tr>
            <?php if ($display["style"] === "highlight") { ?>
                <td style="padding: 8px 10px; background-color: #f4f5f7; color: #444;">
                    <?php if ($display["show_label"]) { ?><strong><?php echo $title; ?></strong><br /><?php } ?>
                    <?php echo $value; ?>
                </td>
            <?php } else if ($display["style"] === "stacked") { ?>
                <td style="padding: 4px 0; color: #444;">
                    <?php if ($display["show_label"]) { ?><span style="color: #888; font-size: 90%;"><?php echo $title; ?></span><br /><?php } ?>
                    <?php echo $value; ?>
                </td>
            <?php } else { ?>
                <td style="padding: 3px 0; color: #444;">
                    <?php if ($display["show_label"]) { ?><strong><?php echo $title; ?>:</strong> <?php } ?>
                    <?php echo $value; ?>
                </td>
            <?php } ?>
        </tr>
        <tr>
            <td style="height: 4px; line-height: 4px; font-size: 4px;">&nbsp;</td>
        </tr>
    <?php } ?>
</table>
