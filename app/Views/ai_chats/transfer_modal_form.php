<?php echo form_open(get_uri("ai_chats/assign"), array("id" => "ai-chat-transfer-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="chat_id" value="<?php echo $chat_info->id; ?>" />
        <div class="form-group">
            <div class="row">
                <label for="ai-chat-assigned-to" class="col-md-3"><?php echo app_lang("team_member"); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "ai-chat-assigned-to",
                        "name" => "assigned_to",
                        "value" => $chat_info->assigned_to ? $chat_info->assigned_to : "",
                        "class" => "form-control",
                        "placeholder" => app_lang("team_member"),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required")
                    ));
                    ?>
                </div>
            </div>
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
        $("#ai-chat-assigned-to").appDropdown({
            list_data: <?php echo $members_dropdown; ?>
        });

        $("#ai-chat-transfer-form").appForm({
            onSuccess: function() {
                if (typeof loadAiChatDetails === "function") {
                    loadAiChatDetails(<?php echo $chat_info->id; ?>);
                }
            }
        });
    });
</script>
