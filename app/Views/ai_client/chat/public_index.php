<?php //AI chat of the public visitors: floating button + chat panel (the chat view is shared with the team members' chatbox) ?>
<script type="text/javascript">
    $(document).ready(function() {
        if (!$("#js-rise-ai-assistant-wrapper").length) {
            $("body").append('<div id="js-rise-ai-assistant-wrapper" class="rise-chat-wrapper ai-public-chat-wrapper hide"></div>');
        }

        var $chatButton = $('<div id="js-ai-chat-floating-button" class="init-chat-icon ai-chat-floating-button" title="<?php echo app_lang("ai_chat_ask_us"); ?>"><i data-feather="message-circle" class="icon"></i></div>');
        $("body").append($chatButton);
        feather.replace();

        $chatButton.on("click", function() {
            var $wrapper = $("#js-rise-ai-assistant-wrapper");
            if (!$wrapper.hasClass("hide")) {
                closePublicAiChat();
                return;
            }

            openPublicAiChat();
        });

        $(document).on("click", "#js-rise-ai-assistant-wrapper #chat-close-icon", function() {
            closePublicAiChat();
        });

        $("body").on("click", "#js-rise-ai-assistant-wrapper .js-chat-row-of-ai-agent", function() {
            loadPublicAiChat("<?php echo get_uri("ai_public_chat/new_chat"); ?>", {ai_agent_id: $(this).attr("data-id")});
        });

        //reopen on the next page
        if (getCookie("ai_public_chat_open")) {
            openPublicAiChat();
        }
    });

    function openPublicAiChat() {
        $("#js-rise-ai-assistant-wrapper").removeClass("hide");
        $("body").addClass("ai-public-chat-open");
        setCookie("ai_public_chat_open", "1");

        if (!$.trim($("#js-rise-ai-assistant-wrapper").html())) {
            loadPublicAiChat("<?php echo get_uri("ai_public_chat"); ?>");
        }
    }

    function closePublicAiChat() {
        $("#js-rise-ai-assistant-wrapper").addClass("hide");
        $("body").removeClass("ai-public-chat-open");
        setCookie("ai_public_chat_open", "");
    }

    function loadPublicAiChat(url, data) {
        appLoader.show({
            container: "#js-rise-ai-assistant-wrapper",
            css: "bottom: 40%; right: 40%;"
        });

        appAjaxRequest({
            url: url,
            type: data ? "POST" : "GET",
            data: data || {},
            success: function(response) {
                appLoader.hide();

                if (response == "access_denied") {
                    closePublicAiChat();
                    $("#js-rise-ai-assistant-wrapper").html("");
                    return;
                }

                $("#js-rise-ai-assistant-wrapper").html(response);
                feather.replace();
                setTimeout(adjustAiChatBodyHeight, 50);
            }
        });
    }

    //the chat view's back button (public: list of agents)
    function loadAiAssistantTabs() {
        loadPublicAiChat("<?php echo get_uri("ai_public_chat/new_chat"); ?>", {});
    }

    function adjustAiChatBodyHeight() {
        var $wrapper = $("#js-rise-ai-assistant-wrapper");
        var headerHeight = $wrapper.find(".rise-chat-header, .chat-topbar").outerHeight() || 60;
        var statusHeight = $wrapper.find(".ai-chat-status-bar:visible").outerHeight() || 0;
        var footerHeight = $wrapper.find(".rise-chat-footer").outerHeight() || 77;

        $wrapper.find(".rise-ai-chat-body").height($wrapper.height() - (headerHeight + statusHeight + footerHeight));
    }
</script>
