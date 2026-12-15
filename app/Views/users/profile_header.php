<?php
/**
 * Profile header of a team member, client contact or lead contact.
 * $user_info, $login_user, optional: $show_job_info, $show_cotact_info, $show_social_links, $social_link, $hide_send_message_button,
 * $client_info (client contact) / $lead_info (lead contact) for the company details
 */

$user_type = $user_info->user_type;
$is_team_viewer = $login_user->user_type === "staff";
$full_name = trim($user_info->first_name . " " . $user_info->last_name);
$job_title = trim((string) $user_info->job_title);
if (strtolower($job_title) === "untitled") {
    $job_title = "";
}

//company of a client or lead contact
$company_info = null;
$company_url = "";
$controller = "team_members";
if ($user_type === "client") {
    $company_info = $client_info ?? null;
    $controller = "clients";
} else if ($user_type === "lead") {
    $company_info = $lead_info ?? null;
    $controller = "leads";
}

if ($company_info && $is_team_viewer) {
    $company_url = get_uri($controller . "/view/" . $company_info->id);
}

$show_company = $company_info && $company_info->company_name && ($is_team_viewer || $company_info->type != "person");

$can_change_image = $login_user->is_admin || $user_info->id === $login_user->id;
$tenure = $user_type === "staff" && !empty($show_job_info) ? get_time_span_text($user_info->date_of_hire) : "";
$show_last_seen = $user_type !== "lead"; //lead contacts can't sign in
if ($login_user->user_type === "client" && $user_info->id == $login_user->id) {
    $show_last_seen = false; //a client contact doesn't need their own last seen
}

$show_message_button = $user_info->id != $login_user->id && get_setting("module_message") && empty($hide_send_message_button);
if ($user_type === "client") {
    //only the members who can send/receive messages to/from clients
    $show_message_button = $show_message_button && in_array($login_user->id, explode(",", (string) get_setting("client_message_users")));
} else if ($user_type === "lead") {
    $show_message_button = false;
}

$show_reminder_button = $user_type === "staff" && can_access_reminders_module();

//rows of the contact popup
$contact_rows = array(
    array("icon" => "mail", "label" => app_lang("email"), "value" => $user_info->email, "href" => "mailto:"),
    array("icon" => "phone", "label" => app_lang("phone"), "value" => $user_info->phone, "href" => "tel:"),
    array("icon" => "phone", "label" => app_lang("alternative_phone"), "value" => $user_info->alternative_phone, "href" => "tel:"),
);

if ($user_type === "staff") {
    $contact_rows[] = array("icon" => "map-pin", "label" => app_lang("address"), "value" => $user_info->address);
    $contact_rows[] = array("icon" => "map-pin", "label" => app_lang("alternative_address"), "value" => $user_info->alternative_address);
} else if ($company_info) {
    $address_parts = array();
    foreach (array("address", "city", "state", "zip", "country") as $address_field) {
        $address_part = trim((string) $company_info->$address_field);
        if ($address_part) {
            $address_parts[] = $address_part;
        }
    }

    $contact_rows[] = array("icon" => "map-pin", "label" => app_lang("address"), "value" => implode("\n", $address_parts));
    $contact_rows[] = array("icon" => "globe", "label" => app_lang("website"), "value" => $company_info->website, "url" => true);
    $contact_rows[] = array("icon" => "file-text", "label" => app_lang("vat_number"), "value" => $company_info->vat_number);
    if (isset($company_info->gst_number)) {
        $contact_rows[] = array("icon" => "file-text", "label" => app_lang("gst_number"), "value" => $company_info->gst_number);
    }
}
?>
<div class="card mb0 rounded-bottom-0 profile-header" id="profile-image-section">
    <div class="profile-header-cover">
        <?php if ($company_url) { ?>
            <a href="<?php echo $company_url; ?>" class="profile-header-back" title="<?php echo app_lang("back"); ?>" aria-label="<?php echo app_lang("back"); ?>"><i data-feather="chevron-left" class="icon-18"></i></a>
        <?php } ?>
    </div>

    <div class="profile-header-body">
        <div class="profile-header-left">
            <?php if ($show_last_seen) { ?>
                <div class="profile-header-meta">
                    <span class="profile-header-meta-icon"><i data-feather="clock" class="icon-16"></i></span>
                    <span class="profile-header-meta-label"><?php echo app_lang("last_seen"); ?></span>
                    <span class="profile-header-meta-value">
                        <?php
                        if (is_online_user($user_info->last_online)) {
                            echo "<span class='profile-header-online'>" . app_lang("online") . "</span>";
                        } else {
                            echo $user_info->last_online ? strip_tags(format_to_time_ago($user_info->last_online)) : app_lang("never");
                        }
                        ?>
                    </span>
                </div>
            <?php } ?>

            <?php if ($tenure) { ?>
                <div class="profile-header-meta">
                    <span class="profile-header-meta-icon"><i data-feather="briefcase" class="icon-16"></i></span>
                    <span class="profile-header-meta-label"><?php echo app_lang("tenure"); ?></span>
                    <span class="profile-header-meta-value"><?php echo $tenure; ?></span>
                </div>
            <?php } ?>

            <?php if ($show_company) { ?>
                <?php echo $company_url ? "<a href='" . $company_url . "' class='profile-header-meta profile-header-meta-link'>" : "<div class='profile-header-meta'>"; ?>
                <span class="profile-header-meta-icon"><i data-feather="briefcase" class="icon-16"></i></span>
                <span class="profile-header-meta-label"><?php echo app_lang("company"); ?></span>
                <span class="profile-header-meta-value profile-header-meta-text"><?php echo esc($company_info->company_name); ?></span>
                <?php echo $company_url ? "</a>" : "</div>"; ?>
            <?php } ?>

            <?php if (!empty($show_cotact_info)) { ?>
                <div class="dropdown">
                    <a href="#" class="profile-header-meta profile-header-meta-link" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="profile-header-meta-icon"><i data-feather="book-open" class="icon-16"></i></span>
                        <span class="profile-header-meta-label"><?php echo app_lang("contact"); ?></span>
                        <span class="profile-header-meta-value"><?php echo app_lang("view_details"); ?></span>
                    </a>
                    <div class="dropdown-menu profile-contact-popup">
                        <div class="profile-contact-popup-title"><?php echo esc($full_name); ?></div>
                        <?php
                        foreach ($contact_rows as $row) {
                            $value = trim((string) $row["value"]);
                            if (!$value) {
                                continue;
                            }

                            $value_html = nl2br(esc($value));
                            if (get_array_value($row, "href")) {
                                $value_html = "<a href='" . $row["href"] . esc($value, "attr") . "'>" . esc($value) . "</a>";
                            } else if (get_array_value($row, "url")) {
                                $value_html = "<a href='" . esc(to_url($value), "attr") . "' target='_blank' rel='noopener'>" . esc($value) . "</a>";
                            }
                            ?>
                            <div class="profile-contact-row">
                                <i data-feather="<?php echo $row["icon"]; ?>" class="icon-16"></i>
                                <div>
                                    <div class="profile-contact-label"><?php echo $row["label"]; ?></div>
                                    <div class="profile-contact-value"><?php echo $value_html; ?></div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="profile-header-center">
            <?php echo form_open(get_uri($controller . "/save_profile_image/" . $user_info->id), array("id" => "profile-image-form", "class" => "general-form", "role" => "form")); ?>
            <div class="profile-header-avatar">
                <span class="avatar"><img id="profile-image-preview" src="<?php echo get_avatar($user_info->image); ?>" alt="..."></span>

                <?php
                if ($can_change_image) {
                    echo view("includes/image_upload", array(
                        "name" => "profile_image",
                        "preview" => "#profile-image-preview",
                        "button" => "icon",
                        "auto_submit" => true
                    ));
                }
                ?>
            </div>
            <?php echo form_close(); ?>

            <h4 class="profile-header-name"><?php echo esc($full_name); ?></h4>
            <?php if ($job_title) { ?>
                <div class="profile-header-job-title"><?php echo esc($job_title); ?></div>
            <?php } ?>
        </div>

        <div class="profile-header-right">
            <?php
            if (!empty($show_social_links) && !empty($social_link)) {
                echo social_links_widget($social_link);
            }

            if ($show_reminder_button) {
                echo modal_anchor(get_uri("events/reminders"), "<i data-feather='clock' class='icon-16'></i>", array("class" => "profile-header-icon-button", "id" => "reminder-icon", "data-post-related_user_id" => $user_info->id, "data-post-reminder_view_type" => "related_user", "title" => app_lang('reminders') . " (" . app_lang('private') . ")"));
            }

            if ($show_message_button) {
                echo modal_anchor(get_uri("messages/modal_form/" . $user_info->id), "<i data-feather='send' class='icon-16'></i>", array("class" => "profile-header-icon-button", "title" => app_lang('send_message')));
            }
            ?>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $("#profile-image-section .profile-header-right [title], #profile-image-section .profile-header-back").tooltip({container: "body"});

        var $profileImagePreview = $("#profile-image-preview"),
            savedProfileImage = $profileImagePreview.attr("src"),
            resetProfileImageInputs = function() {
                $("#profile-image-form").find(".js-image-upload-direct, .js-image-upload-value").val("");
            };

        $("#profile-image-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });

                savedProfileImage = result.image_url || $profileImagePreview.attr("src");
                $profileImagePreview.attr("src", savedProfileImage);
                resetProfileImageInputs();
            },
            onError: function() {
                //wrong image: show the saved one again
                $profileImagePreview.attr("src", savedProfileImage);
                resetProfileImageInputs();
                return true;
            }
        });
    });
</script>
