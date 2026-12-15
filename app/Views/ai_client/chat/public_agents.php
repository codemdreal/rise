<div class="chat-topbar box">
    <h4 class="strong chat-topbar-title"><?php echo app_lang("ai_chat_ask_us"); ?></h4>

    <?php echo view("messages/chat/chat_header_actions", array("is_public_chat" => true)); ?>
</div>

<div class="rise-ai-chat-body clearfix full-height">
    <div class="text-off p15 pb0"><?php echo app_lang("ai_chat_choose_an_assistant"); ?></div>
    <?php echo view("ai_client/chat/ai_agents", array("agents" => $agents)); ?>
</div>
