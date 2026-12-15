<?php
//the chat input box, shared by the chat box, the ai chat panel, the messages page and the ai chat review
//$form_id, $form_url, $hidden_fields (name => value), $form_extra_html (more fields), $textarea_id, $textarea_name, $placeholder,
//$show_upload (dropzone + attach button), $extra_buttons (html next to the attach button),
//$submit_on_enter (bind enter / send button to submit the form here; the chat panels bind their own)
$form_url = $form_url ?? "";
$hidden_fields = $hidden_fields ?? array();
$textarea_name = $textarea_name ?? "message";
$placeholder = $placeholder ?? app_lang("write_a_message");
$show_upload = $show_upload ?? false;
$extra_buttons = $extra_buttons ?? "";
$form_extra_html = $form_extra_html ?? "";
$submit_on_enter = $submit_on_enter ?? false;
?>
<div class="rise-chat-footer">
    <div id="<?php echo $form_id; ?>-dropzone" class="post-dropzone">
        <?php echo form_open($form_url, array("id" => $form_id, "class" => "general-form", "role" => "form")); ?>

        <?php
        if ($show_upload) {
            echo view("includes/dropzone_preview");
        }

        foreach ($hidden_fields as $name => $value) {
            echo "<input type='hidden' name='" . esc($name) . "' value='" . esc($value) . "' />";
        }

        echo $form_extra_html;
        ?>

        <div class="chat-message-textarea">
            <?php
            echo form_textarea(array(
                "id" => $textarea_id,
                "name" => $textarea_name,
                "data-rule-required" => true,
                "autofocus" => true,
                "data-msg-required" => "",
                "placeholder" => $placeholder
            ));
            ?>
        </div>
        <div class="chat-button-section clearfix">
            <div class="chat-file-upload-icon float-start d-flex align-items-center">
                <?php
                if ($show_upload) {
                    echo view("includes/upload_button", array("upload_button_text" => ""));
                }
                echo $extra_buttons;
                ?>
            </div>
            <span class="btn btn-default float-end round message-send-button"><i data-feather="send" class="icon"></i></span>
        </div>

        <?php echo form_close(); ?>
    </div>
</div>

<?php if ($submit_on_enter) { ?>
    <script type="text/javascript">
        $(document).ready(function() {
            var $form = $("#<?php echo $form_id; ?>"),
                textarea = document.getElementById("<?php echo $textarea_id; ?>");

            //enter to send, shift+enter for a new line
            $(textarea).on("keypress", function(e) {
                if (e.keyCode === 13 && !e.shiftKey) {
                    $form.submit();
                    return false;
                }
            });

            //grow with the text
            $(textarea).on("input", function() {
                this.style.height = "";
                this.style.height = this.scrollHeight + "px";
            });

            $form.find(".message-send-button").on("click", function() {
                $form.submit();
            });
        });
    </script>
<?php } ?>
