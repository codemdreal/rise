<div class="modal-body clearfix">
    <div class="container-fluid">
        <table class="table table-borderless mb15">
            <tbody>
                <?php
                $rows = array(
                    "status" => $status_label . ($model_info->error ? "<div class='text-danger mt5 text-break'>" . nl2br(esc($model_info->error)) . "</div>" : ""),
                    "date" => esc(format_to_datetime($model_info->created_at)) . ($model_info->sent_at ? " <span class='text-off'>(" . app_lang("sent") . ": " . esc(format_to_datetime($model_info->sent_at)) . ")</span>" : ""),
                    "from" => esc($model_info->from_email),
                    "to" => esc($model_info->to_email),
                    "cc" => esc($model_info->cc),
                    "bcc" => esc($model_info->bcc),
                    "reply_to" => esc($model_info->reply_to),
                    "subject" => esc($model_info->subject),
                    "related_to" => $context_html,
                    "template" => esc($template_title),
                    "files" => $attachments ? esc(implode(", ", $attachments)) : "",
                    "protocol" => esc($model_info->protocol),
                    "created_by" => $sender_html
                );

                foreach ($rows as $key => $value) {
                    if (!$value) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td class="w150 text-off"><?php echo app_lang($key); ?></td>
                        <td class="text-break"><?php echo $value; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <?php if ($model_info->message_hidden) { ?>
            <div class="alert alert-info mb0"><?php echo app_lang("email_log_message_hidden"); ?></div>
        <?php } else if ($model_info->message) { ?>
            <?php
            //the message is shown in a sandboxed frame: no scripts (sandbox + CSP), links open in a new tab
            //allow-same-origin only lets this page read the height, the frame grows to the full email (one scrollbar on the modal)
            $message_document = "<!DOCTYPE html><html><head><meta charset='utf-8'>"
                    . "<meta http-equiv='Content-Security-Policy' content=\"default-src 'none'; script-src 'none'; img-src data: https: http:; style-src 'unsafe-inline'; font-src data: https:\">"
                    . "<style>html{overflow-y:hidden;}body{margin:0;padding:12px;background:#fff;color:#000;font-family:sans-serif;}</style><base target='_blank'></head><body>" . $model_info->message . "</body></html>";
            ?>
            <iframe id="email-log-message" class="email-log-message w-100" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" srcdoc="<?php echo htmlspecialchars($message_document, ENT_QUOTES, "UTF-8"); ?>"></iframe>

            <script type="text/javascript">
                $(document).ready(function () {
                    var frame = document.getElementById("email-log-message");

                    var fitFrameHeight = function () {
                        try {
                            var body = frame.contentDocument && frame.contentDocument.body;
                            if (body && body.childNodes.length && frame.getBoundingClientRect().width) {
                                var border = frame.offsetHeight - frame.clientHeight;
                                frame.style.height = (Math.ceil(body.getBoundingClientRect().height) + border) + "px";
                            }
                        } catch (e) {
                        }
                    };

                    var initFrame = function () {
                        fitFrameHeight();

                        try {
                            //images change the height
                            $(frame.contentDocument).find("img").on("load error", fitFrameHeight);

                            //the modal body scrolls by perfect-scrollbar, wheel events in the frame don't reach it
                            frame.contentDocument.addEventListener("wheel", function (e) {
                                var scroller = $(frame).closest(".ps")[0];
                                if (!scroller || e.ctrlKey) {
                                    return; //native scrolling (or zoom) handles it
                                }

                                var lineHeight = e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? scroller.clientHeight : 1);
                                scroller.scrollTop += e.deltaY * lineHeight;
                                e.preventDefault();
                            }, {passive: false});
                        } catch (e) {
                        }
                    };

                    frame.addEventListener("load", initFrame);
                    initFrame();

                    //the modal is hidden while loading, measure again when it's shown and when the width changes
                    $(frame).closest(".modal").one("shown.bs.modal", fitFrameHeight);
                    if (window.ResizeObserver) {
                        new ResizeObserver(fitFrameHeight).observe(frame);
                    }
                });
            </script>
        <?php } ?>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
</div>
