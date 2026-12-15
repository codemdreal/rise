<?php echo form_open(get_uri("ai_chats/save_feedback"), array("id" => "ai-chat-feedback-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="chat_id" value="<?php echo $chat_info->id; ?>" />

        <p class="text-off"><?php echo sprintf(app_lang("ai_chat_improve_answer_help"), esc($agent_info->title)); ?></p>

        <div class="form-group">
            <div class="row">
                <label for="prompt" class="col-md-12"><?php echo app_lang("ai_chat_customer_question"); ?></label>
                <div class="col-md-12">
                    <?php
                    echo form_textarea(array(
                        "id" => "prompt",
                        "name" => "prompt",
                        "value" => $question,
                        "class" => "form-control",
                        "rows" => 2,
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required")
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="response" class="col-md-12"><?php echo app_lang("ai_chat_correct_answer"); ?></label>
                <div class="col-md-12">
                    <?php
                    echo form_textarea(array(
                        "id" => "response",
                        "name" => "response",
                        "value" => $answer,
                        "class" => "form-control",
                        "rows" => 7,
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
        $("#ai-chat-feedback-form").appForm({
            onSuccess: function(result) {
                appAlert.success(result.message, {duration: 10000});
            }
        });
        $("#response").focus();
    });
</script>
