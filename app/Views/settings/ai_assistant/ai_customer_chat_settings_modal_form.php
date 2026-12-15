<?php echo form_open(get_uri("settings/save_ai_customer_chat_settings"), array("id" => "ai-customer-chat-settings-form", "class" => "general-form", "role" => "form")); ?>

<div class="modal-body clearfix">
    <div class="container-fluid">
        <?php
        $section_header = function ($title, $description) {
            return "<div class='settings-section-header'><h4 class='settings-section-title'>" . app_lang($title) . "</h4><div class='settings-section-description'>" . app_lang($description) . "</div></div>";
        };

        $switch = function ($name, $label, $help = "") {
            $html = "<div class='form-group form-switch'><div class='row'>";
            $html .= "<label for='$name' class='col-md-5 col-xs-8 col-sm-5'>" . app_lang($label) . ($help ? "<div class='text-off'>" . $help . "</div>" : "") . "</label>";
            $html .= "<div class='col-md-7 col-xs-4 col-sm-7'>" . form_checkbox($name, "1", get_setting($name) ? true : false, "id='$name' class='form-check-input'") . "</div>";
            $html .= "</div></div>";
            return $html;
        };
        ?>

        <!-- who can chat -->
        <div class="settings-section">
            <?php echo $section_header("ai_customer_chat_access", "ai_customer_chat_access_description"); ?>

            <?php
            $chat_types = array(
                "ai_client_chat" => array("agents" => "ai_client_chat_agents", "label" => "ai_customer_chat_client_agents", "switch_label" => "ai_customer_chat_enable_client_chat"),
                "ai_public_chat" => array("agents" => "ai_public_chat_agents", "label" => "ai_customer_chat_public_agents", "switch_label" => "ai_customer_chat_enable_visitor_chat")
            );
            foreach ($chat_types as $switch_name => $chat_type) {
                $name = $chat_type["agents"];
                $label = $chat_type["label"];
            ?>
                <div class="form-group form-switch">
                    <div class="row">
                        <label for="<?php echo $switch_name; ?>" class="col-md-5 col-xs-8 col-sm-5"><?php echo app_lang($chat_type["switch_label"]); ?></label>
                        <div class="col-md-7 col-xs-4 col-sm-7">
                            <?php echo form_checkbox($switch_name, "1", get_setting($name) ? true : false, "id='$switch_name' class='form-check-input js-ai-chat-type-switch' data-agents_field='$name'"); ?>
                        </div>
                    </div>
                </div>
                <div class="form-group js-ai-chat-agents-<?php echo $name; ?>">
                    <div class="row">
                        <label for="<?php echo $name; ?>" class="col-md-5"><?php echo app_lang($label); ?><div class="text-off"><?php echo app_lang($label . "_help"); ?></div></label>
                        <div class="col-md-7">
                            <?php
                            echo form_input(array(
                                "id" => $name,
                                "name" => $name,
                                "value" => get_setting($name),
                                "class" => "form-control",
                                "placeholder" => app_lang("ai_agents")
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <!-- when the ai can't answer -->
        <div class="settings-section">
            <?php echo $section_header("ai_customer_chat_fallback", "ai_customer_chat_fallback_description"); ?>

            <?php
            echo $switch("ai_customer_chat_fallback_kb", "ai_customer_chat_suggest_kb_articles", get_setting("module_knowledge_base") ? "" : app_lang("ai_customer_chat_module_disabled"));
            echo $switch("ai_customer_chat_fallback_ticket", "ai_customer_chat_offer_ticket", get_setting("module_ticket") ? "" : app_lang("ai_customer_chat_module_disabled"));
            ?>

            <div class="form-group js-ai-chat-ticket-fields">
                <div class="row">
                    <label for="ai_customer_chat_ticket_type_id" class="col-md-5"><?php echo app_lang("ticket_type"); ?></label>
                    <div class="col-md-7">
                        <?php echo form_dropdown("ai_customer_chat_ticket_type_id", $ticket_types_dropdown, get_setting("ai_customer_chat_ticket_type_id"), "class='form-control select2' id='ai_customer_chat_ticket_type_id'"); ?>
                    </div>
                </div>
            </div>

            <?php echo $switch("ai_customer_chat_fallback_transfer", "ai_customer_chat_offer_transfer", app_lang("ai_customer_chat_offer_transfer_help")); ?>

            <div class="js-ai-chat-transfer-fields">
                <div class="form-group">
                    <div class="row">
                        <label for="ai_customer_chat_transfer_to" class="col-md-5"><?php echo app_lang("ai_customer_chat_transfer_to"); ?></label>
                        <div class="col-md-7">
                            <?php
                            echo form_input(array(
                                "id" => "ai_customer_chat_transfer_to",
                                "name" => "ai_customer_chat_transfer_to",
                                "value" => get_setting("ai_customer_chat_transfer_to"),
                                "class" => "form-control",
                                "placeholder" => app_lang("team_member")
                            ));
                            ?>
                        </div>
                    </div>
                </div>

                <?php echo $switch("ai_customer_chat_transfer_client_chats_to_manager", "ai_customer_chat_transfer_client_chats_to_manager", app_lang("ai_customer_chat_transfer_client_chats_to_manager_help")); ?>
            </div>
        </div>

        <!-- review -->
        <div class="settings-section">
            <?php echo $section_header("ai_customer_chat_review", "ai_customer_chat_review_description"); ?>

            <div class="form-group">
                <div class="row">
                    <label for="ai_customer_chat_reviewers" class="col-md-5"><?php echo app_lang("ai_customer_chat_reviewers"); ?></label>
                    <div class="col-md-7">
                        <?php
                        echo form_input(array(
                            "id" => "ai_customer_chat_reviewers",
                            "name" => "ai_customer_chat_reviewers",
                            "value" => get_setting("ai_customer_chat_reviewers"),
                            "class" => "form-control",
                            "placeholder" => app_lang("team_members")
                        ));
                        ?>
                    </div>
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
        $("#ai-customer-chat-settings-form").appForm({
            onSuccess: function(result) {
                if (result.success) {
                    location.reload();
                } else {
                    appAlert.error(result.message);
                }
            }
        });

        $("#ai_client_chat_agents, #ai_public_chat_agents").appDropdown({
            list_data: <?php echo $agents_dropdown; ?>,
            multiple: true
        });

        $("#ai_customer_chat_reviewers").appDropdown({
            list_data: <?php echo $members_dropdown; ?>,
            multiple: true
        });

        $("#ai_customer_chat_transfer_to").appDropdown({
            list_data: <?php echo $members_dropdown; ?>
        });

        $("#ai-customer-chat-settings-form .select2").select2();

        function toggleFields() {
            $(".js-ai-chat-ticket-fields").toggleClass("hide", !$("#ai_customer_chat_fallback_ticket").is(":checked"));
            $(".js-ai-chat-transfer-fields").toggleClass("hide", !$("#ai_customer_chat_fallback_transfer").is(":checked"));
            $(".js-ai-chat-type-switch").each(function() {
                $(".js-ai-chat-agents-" + $(this).attr("data-agents_field")).toggleClass("hide", !$(this).is(":checked"));
            });
        }

        $("#ai_customer_chat_fallback_ticket, #ai_customer_chat_fallback_transfer, .js-ai-chat-type-switch").on("change", toggleFields);
        toggleFields();
    });
</script>
