<?php
$fields = "";
if (isset($proposal_info->custom_fields) && $proposal_info->custom_fields) {
    foreach ($proposal_info->custom_fields as $field) {
        if ($field->value) {
            $fields .= "<li class='list-group-item first-child-no-top-style'>"
                . \App\Libraries\Custom_field_display::render_field($field, array("bold_label" => true, "type_icon" => true))
                . "</li>";
        }
    }
}

if ($fields) {
?>
    <div class="card">
        <div class="card-body">
            <ul class="list-group info-list pt0">
                <?php echo $fields; ?>
            </ul>
        </div>
    </div>
<?php } ?>