<?php
//shared ticket form: used by the embedded page (external_tickets) and by get_ticket_embedded_form() in pages/plugins
//only one form per page (fixed element ids)
$hidden_fields = isset($hidden_fields) && is_array($hidden_fields) ? $hidden_fields : array();
$ticket_type_id = isset($ticket_type_id) ? $ticket_type_id : "";
?>
<style>
    #external-ticket-form-container {
        max-width: 1200px;
        margin: auto;
    }

    #external-ticket-form-container #description {
        height: 250px;
    }

    #external-ticket-form-container label {
        color: #666666;
        font-weight: bold;
    }

    #external-ticket-form-container .form-control {
        padding: 20px 10px !important;
    }
</style>

<div id="external-ticket-form-container">

    <?php echo form_open(get_uri("external_tickets/save"), array("id" => "ticket-form", "class" => "general-form", "role" => "form")); ?>
    <div id="new-ticket-dropzone" class="p10 no-border clearfix post-dropzone">

        <?php if (isset($show_title) && $show_title) { ?>
            <h3 class="pr10 pb20 b-b"> <?php echo app_lang("how_can_we_help"); ?></h3>
        <?php } ?>

        <?php if (!in_array("title", $hidden_fields)) { ?>
            <div class="form-group">
                <label for="title"><?php echo app_lang('in_a_few_words_tell_us_what_your_enquiry_is_about'); ?></label>
                <div>
                    <?php
                    echo form_input(array(
                        "id" => "title",
                        "name" => "title",
                        "value" => "",
                        "class" => "form-control",
                        "placeholder" => app_lang('title'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
        <?php } ?>

        <?php if (in_array("ticket_type", $hidden_fields)) { ?>
            <input type="hidden" name="ticket_type_id" value="<?php echo esc($ticket_type_id); ?>" />
        <?php } else { ?>
            <div class="form-group">
                <label for="ticket_type_id"><?php echo app_lang('what_can_we_help_you_with'); ?></label>
                <div>
                    <?php
                    echo form_dropdown("ticket_type_id", $ticket_types_dropdown, $ticket_type_id, "class='select2' id='ticket_type_id'");
                    ?>
                </div>
            </div>
        <?php } ?>

        <div class="form-group">
            <label for="description"><?php echo app_lang('provide_a_detailed_description'); ?></label>
            <div>
                <?php
                echo form_textarea(array(
                    "id" => "description",
                    "name" => "description",
                    "class" => "form-control",
                    "placeholder" => app_lang('description'),
                    "data-rule-required" => true,
                    "data-msg-required" => app_lang("field_required"),
                    "data-rich-text-editor" => true,
                    "data-height" => 205
                ));
                ?>
            </div>
        </div>

        <?php echo view("custom_fields/form/prepare_context_fields", array("custom_fields" => $custom_fields, "label_column" => "", "field_column" => "")); ?>

        <div class="form-group">
            <label for="email"><?php echo app_lang('your_email'); ?></label>
            <div>
                <?php
                echo form_input(array(
                    "id" => "email",
                    "name" => "email",
                    "class" => "form-control p10",
                    "placeholder" => app_lang('email'),
                    "data-rule-email" => true,
                    "data-msg-email" => app_lang("enter_valid_email"),
                    "data-rule-required" => true,
                    "data-msg-required" => app_lang("field_required"),
                ));
                ?>
            </div>
        </div>

        <?php if (!in_array("name", $hidden_fields)) { ?>
            <div class="form-group">
                <label for="name"><?php echo app_lang('your_name'); ?></label>
                <div>
                    <?php
                    echo form_input(array(
                        "id" => "name",
                        "name" => "name",
                        "value" => "",
                        "class" => "form-control",
                        "placeholder" => app_lang('name'),
                    ));
                    ?>
                </div>
            </div>
        <?php } ?>

        <div class="hide" aria-hidden="true">
            <input type="text" name="contact_website" value="" tabindex="-1" autocomplete="off" />
        </div>

        <div>
            <?php echo view("signin/re_captcha"); ?>
        </div>

        <?php if (!in_array("attachments", $hidden_fields)) { ?>
            <div class="clearfix pl10 pr10 b-b">
                <?php echo view("includes/dropzone_preview"); ?>
            </div>
        <?php } ?>

        <div class="pt20 pb20 clearfix">
            <?php if (!in_array("attachments", $hidden_fields)) { ?>
                <div class="float-start">
                    <?php echo view("includes/upload_button", array("upload_button_text" => app_lang("add_attachment"), "upload_url" => get_uri("uploader/upload_ticket_file"), "validation_url" => get_uri("uploader/validate_ticket_file"))); ?>
                </div>
            <?php } ?>

            <button type="submit" class="btn btn-primary float-end"><span data-feather="send" class="icon-16"></span> <?php echo app_lang('submit'); ?></button>
        </div>
    </div>
    <?php echo form_close(); ?>

</div>

<script type="text/javascript">
    $(document).ready(function() {

        $("#ticket-form").appForm({
            isModal: false,
            onSubmit: function() {
                appLoader.show();
                $("#ticket-form").find('[type="submit"]').attr('disabled', 'disabled');
            },
            onSuccess: function(result) {
                appLoader.hide();
                $("#external-ticket-form-container").html("");
                appAlert.success(result.message, {
                    container: "#external-ticket-form-container",
                    animate: false
                });
                $('.scrollable-page').scrollTop(0); //scroll to top
            },
            onError: function() {
                appLoader.hide();
                return true;
            }
        });

        <?php if (isset($autofocus) && $autofocus) { ?>
            setTimeout(function() {
                $("#ticket-form").find("input[type=text], input:not([type])").first().focus();
            }, 200);
        <?php } ?>

        $("#ticket-form .select2").select2();
    });
</script>
