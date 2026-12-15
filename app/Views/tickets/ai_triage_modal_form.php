<?php echo form_open(get_uri("tickets/save_ai_triage"), array("id" => "ai-triage-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="ticket_id" value="<?php echo $ticket_info->id; ?>" />

        <?php
        $error = get_array_value($suggestions, "error");
        if ($error) {
        ?>
            <div class="ai-unavailable-notice"><i data-feather="alert-triangle" class="icon-16"></i> <?php echo esc($error); ?></div>
        <?php
        } else {
            $options = get_array_value($suggestions, "options");
            $has_field_suggestion = false;

            //the suggested fields: [field, input name, value, text]
            $fields = array();

            $ticket_type_id = get_array_value($suggestions, "ticket_type_id");
            if ($ticket_type_id && $ticket_type_id != $ticket_info->ticket_type_id) {
                $fields[] = array("ticket_type_id", "ticket_type_id", $ticket_type_id, app_lang("ticket_type"), get_array_value($options["ticket_types"], $ticket_type_id));
            }

            $label_ids = array_diff(get_array_value($suggestions, "label_ids"), explode(",", (string) $ticket_info->labels));
            if ($label_ids) {
                $label_titles = array();
                foreach ($label_ids as $label_id) {
                    $label_titles[] = get_array_value($options["labels"], $label_id);
                }
                $fields[] = array("labels", "label_ids", implode(",", $label_ids), app_lang("add") . " " . app_lang("labels"), implode(", ", $label_titles));
            }

            $assigned_to = get_array_value($suggestions, "assigned_to");
            if ($assigned_to && $assigned_to != $ticket_info->assigned_to) {
                $fields[] = array("assigned_to", "assigned_to", $assigned_to, app_lang("assign_to"), get_array_value($options["team_members"], $assigned_to));
            }
        ?>

            <?php if ($fields) { ?>
                <div class="settings-section mb15">
                    <div class="settings-section-header mb10">
                        <strong><?php echo app_lang("ai_suggested_changes"); ?></strong>
                    </div>
                    <?php foreach ($fields as $field) { ?>
                        <div class="form-check mb10">
                            <?php echo form_checkbox("apply_" . $field[0], "1", true, "id='apply_" . $field[0] . "' class='form-check-input'"); ?>
                            <input type="hidden" name="<?php echo $field[1]; ?>" value="<?php echo esc($field[2]); ?>" />
                            <label class="form-check-label" for="apply_<?php echo $field[0]; ?>">
                                <span class="text-off"><?php echo $field[3]; ?>:</span> <?php echo esc($field[4]); ?>
                            </label>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <?php if (get_array_value($suggestions, "summary")) { ?>
                <div class="settings-section mb15">
                    <div class="settings-section-header mb5"><strong><?php echo app_lang("ai_summary"); ?></strong></div>
                    <div><?php echo nl2br(esc($suggestions["summary"])); ?></div>
                </div>
            <?php } ?>

            <?php if (get_array_value($suggestions, "suggested_reply")) { ?>
                <div class="settings-section mb15">
                    <div class="settings-section-header mb5 clearfix">
                        <strong><?php echo app_lang("ai_suggested_reply"); ?></strong>
                        <?php echo js_anchor("<i data-feather='corner-down-left' class='icon-16'></i> " . app_lang("insert_into_reply"), array("class" => "btn btn-default float-end", "id" => "insert-ai-reply-button")); ?>
                    </div>
                    <div id="ai-suggested-reply" class="p10 b-a rounded"><?php echo nl2br(esc($suggestions["suggested_reply"])); ?></div>
                </div>
            <?php } ?>

            <?php if (get_array_value($suggestions, "kb_articles")) { ?>
                <div class="settings-section">
                    <div class="settings-section-header mb5"><strong><?php echo app_lang("related_articles"); ?></strong></div>
                    <?php foreach ($suggestions["kb_articles"] as $article) { ?>
                        <div class="mb5"><?php echo anchor($article["url"], esc($article["title"]), array("target" => "_blank")); ?></div>
                    <?php } ?>
                </div>
            <?php } ?>

            <?php if (!$fields && !get_array_value($suggestions, "summary") && !get_array_value($suggestions, "suggested_reply")) { ?>
                <div class="text-off"><?php echo app_lang("ai_no_suggestions"); ?></div>
            <?php } ?>
        <?php } ?>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <?php if (!$error && $fields) { ?>
        <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('apply'); ?></button>
    <?php } ?>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#ai-triage-form").appForm({
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });
                location.reload();
            }
        });

        $("#insert-ai-reply-button").click(function() {
            //the ticket view inserts it like a template
            $("body").trigger("insert-ticket-reply", [$("#ai-suggested-reply").html()]);
            $("#ajaxModal").modal("hide");
        });
    });
</script>
