<?php
/*
 * Life cycle logs of a client/lead, sales record, ticket or expense (Activity_logs::timeline)
 * Same design as the project activity widget (.activity-log-list)
 */
$app_title = esc(get_setting("app_title"));
$action_colors = array(
    "created" => "teal",
    "updated" => "amber",
    "deleted" => "coral",
    "sent" => "sky",
    "notified" => "slate"
);

//language keys of the sub records
$sub_record_labels = array(
    "client_contact" => "contact",
    "client_file" => "file",
    "invoice_item" => "item",
    "estimate_item" => "item",
    "proposal_item" => "item",
    "contract_item" => "item",
    "order_item" => "item",
    "subscription_item" => "item",
    "invoice_payment" => "payment",
    "estimate_comment" => "comment",
    "proposal_comment" => "comment",
    "ticket_comment" => "comment"
);

$get_record_link = function ($log_type, $id, $title) {
    $id = (int) $id;
    $title = esc($title !== "" ? $title : "#" . $id);
    $pages = array(
        "invoice" => "invoices/view/",
        "estimate" => "estimates/view/",
        "proposal" => "proposals/view/",
        "contract" => "contracts/view/",
        "order" => "orders/view/",
        "subscription" => "subscriptions/view/",
        "ticket" => "tickets/view/"
    );

    if (isset($pages[$log_type])) {
        return anchor(get_uri($pages[$log_type] . $id), $title, array("class" => "dark"));
    } else if ($log_type === "expense") {
        return modal_anchor(get_uri("expenses/expense_details"), $title, array("title" => app_lang("expense_details"), "data-post-id" => $id, "class" => "dark", "data-modal-lg" => "1"));
    }

    return $title;
};

$get_changes_from_log = function ($log) {
    $changes = $log->changes ? @unserialize($log->changes, array("allowed_classes" => false)) : array();
    return is_array($changes) ? $changes : array();
};

if ($is_first_page) {
    echo "<div class='activity-log-list'>";
}

if ($is_first_page && !count($activity_logs)) {
    echo "<div class='activity-log-empty text-off text-center'>" . app_lang("no_record_found") . "</div>";
}

foreach ($activity_logs as $log) {
    $changes = $get_changes_from_log($log);
    $client_id = $log->log_for === "client" ? $log->log_for_id : ($log->log_for2 === "client" ? $log->log_for_id2 : 0);
    $currency_symbol = get_array_value($currency_symbols, $client_id);
    $currency_symbol = $currency_symbol ? $currency_symbol : get_setting("currency_symbol");
    $change_lines = get_crm_activity_log_changes($log, $currency_symbol);

    //updates without any visible change are not shown
    if ($log->action === "updated" && !count($change_lines)) {
        continue;
    }

    //avatar and name
    if ($log->created_by_user) {
        $avatar = get_avatar($log->created_by_avatar);
        $name_attributes = array("class" => "dark strong");
        if ($log->user_type === "staff") {
            $created_by = get_team_member_profile_link($log->created_by, esc($log->created_by_user), $name_attributes);
        } else {
            $created_by = get_client_contact_profile_link($log->created_by, esc($log->created_by_user), $name_attributes);
        }
    } else if ($log->created_by == "999999996") {
        $avatar = get_avatar("");
        $created_by = "<strong>" . app_lang("visitor") . "</strong>";
    } else {
        $avatar = get_avatar("system_bot");
        $created_by = "<strong>" . $app_title . "</strong>";
    }

    //action tag
    $action_caption = $log->action === "created" ? "added" : ($log->action === "notified" ? "notification" : $log->action);
    $action_color = get_array_value($action_colors, $log->action);
    $action_color = $action_color ? $action_color : "slate";

    //subject: what the log is about, when it isn't the record of this page
    $subject = "";
    $is_sub_record = isset($sub_log_types[$log->log_type]);
    if ($is_sub_record) {
        $label_key = get_array_value($sub_record_labels, $log->log_type);
        if ($log->log_type === "ticket_comment" && get_array_value(get_array_value($changes, "is_note"), "to")) {
            $label_key = "note";
        }

        $title = (string) $log->log_type_title;
        if ($log->log_type === "invoice_payment" && is_numeric($title)) {
            $title = to_currency($title, $currency_symbol);
        } else {
            $title = esc($title);
        }

        $subject = app_lang($label_key ? $label_key : $log->log_type) . ($title !== "" ? ": " . $title : "");

        //parent record on the client timeline (like the invoice of a payment)
        $parent_type = $sub_log_types[$log->log_type];
        if ($context === "client" && $parent_type !== "client") {
            $parent_title = get_array_value(get_array_value($parent_titles, $log->log_for), $log->log_for_id);
            $subject .= "<span class='activity-log-separator'>·</span>" . app_lang($parent_type) . ": " . $get_record_link($parent_type, $log->log_for_id, $parent_title ? $parent_title : "");
        }
    } else if ($context === "client" && isset($main_log_types[$log->log_type]) && $main_log_types[$log->log_type] !== "client") {
        $title = (string) $log->log_type_title;
        $subject = app_lang($log->log_type) . ": " . ($log->action === "deleted" ? esc($title) : $get_record_link($log->log_type, $log->log_type_id, $title));
    } else if (!isset($main_log_types[$log->log_type])) {
        $subject = esc(app_lang($log->log_type)) . ($log->log_type_title ? ": " . esc($log->log_type_title) : ""); //plugin records
    }

    //sent by email: contacts (no email addresses in the logs), the email log has the details
    if ($log->action === "sent") {
        $contact_ids = (string) get_array_value(get_array_value($changes, "contact_ids"), "to");
        $email_log_id = (int) get_array_value(get_array_value($changes, "email_log_id"), "to");
        $line = "";
        if ($contact_ids) {
            $ids = array_values(array_unique(array_filter(array_map("intval", explode(",", $contact_ids)))));
            $names = get_crm_activity_log_lookup_values("users", "", $contact_ids, true);
            $contact_links = array();
            foreach ($ids as $index => $contact_id) {
                $name = get_array_value($names, $index);
                $contact_links[] = ($name && $name !== "#" . $contact_id) ? get_client_contact_profile_link($contact_id, esc($name)) : esc("#" . $contact_id);
            }
            $line = "<span class='activity-log-change-label'>" . app_lang("to") . ":</span> " . implode(", ", $contact_links);
        }

        if ($email_log_id && $can_view_email_logs) {
            $line .= ($line ? " " : "") . modal_anchor(get_uri("email_logs/view"), $line ? app_lang("details") : app_lang("email_log"), array("title" => app_lang("email_log"), "data-post-id" => $email_log_id, "data-modal-lg" => "1"));
        }

        if ($line) {
            array_unshift($change_lines, "<li>" . $line . "</li>");
        }
    }

    //notification without another activity (reminders, client viewed a proposal...)
    if ($log->action === "notified") {
        $event = get_array_value(get_array_value($changes, "event"), "to");
        if ($event) {
            array_unshift($change_lines, "<li>" . esc(app_lang($event)) . "</li>");
        }
    }

    //notifications sent with this activity
    $meta = array();
    $events = get_array_value($notification_events, $log->id);
    if ($log->action !== "notified" && is_array($events) && count($events)) {
        $event_labels = array();
        foreach ($events as $event) {
            $event_labels[] = esc(app_lang($event));
        }
        $meta[] = "<i data-feather='bell' class='icon-14'></i> " . implode(", ", $event_labels);
    }
    ?>
    <div class="activity-log-item d-flex">
        <div class="activity-log-avatar flex-shrink-0">
            <span class="avatar avatar-xs"><img src="<?php echo $avatar; ?>" alt="..." /></span>
        </div>
        <div class="activity-log-body flex-grow-1 text-break">
            <div class="activity-log-header">
                <?php echo $created_by; ?>
                <span class="badge badge-soft-<?php echo $action_color; ?> activity-log-action"><?php echo app_lang($action_caption); ?></span>
                <span class="activity-log-time text-off" title="<?php echo esc(format_to_datetime($log->created_at), "attr"); ?>"><?php echo format_to_relative_time($log->created_at); ?></span>
            </div>

            <?php if ($subject) { ?>
                <div class="activity-log-subject"><?php echo $subject; ?></div>
            <?php } ?>

            <?php if (count($change_lines)) { ?>
                <ul class="activity-log-changes">
                    <?php echo implode("", $change_lines); ?>
                </ul>
            <?php } ?>

            <?php if (count($meta)) { ?>
                <div class="activity-log-meta text-off"><?php echo implode("<span class='activity-log-separator'>·</span>", $meta); ?></div>
            <?php } ?>
        </div>
    </div>
    <?php
}

$next_container_id = "activity-log-next-" . $context . "-" . (int) $context_id . "-" . (int) $next_before_id;
?>
<div id="<?php echo $next_container_id; ?>" class="activity-log-next">
    <?php
    if ($next_before_id) {
        echo ajax_anchor(get_uri("activity_logs/timeline/" . $context . "/" . (int) $context_id . "/" . (int) $next_before_id), app_lang("load_more"), array("class" => "btn btn-default w-100 mt15 spinning-btn", "title" => app_lang("load_more"), "data-inline-loader" => "1", "data-real-target" => "#" . $next_container_id));
    }
    ?>
</div>
<?php
if ($is_first_page) {
    echo "</div>";
}
?>
<script type="text/javascript">
    $(document).ready(function () {
        feather.replace();
    });
</script>
