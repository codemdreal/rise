<?php
$app_title = esc(get_setting("app_title"));
$action_colors = array(
    "created" => "teal",
    "updated" => "amber",
    "deleted" => "coral",
    "code_reference" => "sky"
);

$is_first_page = isset($is_first_page) ? $is_first_page : false;
if ($is_first_page) {
    echo "<div class='activity-log-list'>";
}

if ($is_first_page && !count($activity_logs)) {
    echo "<div class='activity-log-empty text-off text-center'>" . app_lang("no_record_found") . "</div>";
}

foreach ($activity_logs as $log) {
    $is_code_reference = $log->action === "bitbucket_notification_received" || $log->action === "github_notification_received";
    $changes_array = get_change_logs_array($log->changes, $log->log_type, $log->action);

    //updates without any visible change are not shown
    if ($log->action === "updated" && !count($changes_array)) {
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
    } else if ($log->action === "bitbucket_notification_received") {
        $avatar = get_avatar("bitbucket");
        $created_by = "<strong>Bitbucket</strong>";
    } else if ($log->action === "github_notification_received") {
        $avatar = get_avatar("github");
        $created_by = "<strong>GitHub</strong>";
    } else {
        $avatar = get_avatar("system_bot");
        $created_by = "<strong>" . $app_title . "</strong>";
    }

    //action
    if ($is_code_reference) {
        $action_key = "code_reference";
        $action_caption = app_lang("code_reference");
    } else {
        $action_key = $log->action;
        $action_caption = app_lang($log->action === "created" ? "added" : $log->action);
    }
    $action_color = get_array_value($action_colors, $action_key);
    $action_color = $action_color ? $action_color : "slate";

    //subject
    $subject = "";
    $log_type_title = (string) $log->log_type_title;
    if ($log->log_type === "project_file") {
        $subject = app_lang($log->log_type) . ": " . remove_file_prefix(convert_mentions($log_type_title));
    } else if ($is_code_reference) {
        $subject = app_lang($log->log_type) . ": " . modal_anchor(get_uri("tasks/view"), "#" . $log->log_type_id . " - " . convert_mentions($log_type_title), array("title" => app_lang('task_info') . " #$log->log_type_id", "class" => "dark", "data-post-id" => $log->log_type_id, "data-modal-lg" => "1"));
    } else if ($log->log_type === "task") {
        $subject = app_lang($log->log_type) . ": " . modal_anchor(get_uri("tasks/view"), "#" . $log->log_type_id . " - " . convert_mentions(convert_comment_link(process_images_from_content($log_type_title))), array("title" => app_lang('task_info') . " #$log->log_type_id", "class" => "dark", "data-post-id" => $log->log_type_id, "data-modal-lg" => "1"));
    } else {
        $subject = app_lang($log->log_type) . ": " . convert_mentions(convert_comment_link(process_images_from_content($log_type_title)));
    }

    $commit_summary = "";
    if ($is_code_reference && count($changes_array)) {
        $commit_summary = get_array_value($changes_array, 0);
        unset($changes_array[0]);
    }
    ?>
    <div class="activity-log-item d-flex">
        <div class="activity-log-avatar flex-shrink-0">
            <span class="avatar avatar-xs"><img src="<?php echo $avatar; ?>" alt="..." /></span>
        </div>
        <div class="activity-log-body flex-grow-1 text-break">
            <div class="activity-log-header">
                <?php echo $created_by; ?>
                <span class="badge badge-soft-<?php echo $action_color; ?> activity-log-action"><?php echo $action_caption; ?></span>
                <span class="activity-log-time text-off" title="<?php echo esc(format_to_datetime($log->created_at), "attr"); ?>"><?php echo format_to_relative_time($log->created_at); ?></span>
            </div>

            <div class="activity-log-subject"><?php echo $subject; ?></div>

            <?php if ($commit_summary) { ?>
                <div class="activity-log-meta"><?php echo $commit_summary; ?></div>
            <?php } ?>

            <?php if (count($changes_array)) { ?>
                <ul class="activity-log-changes">
                    <?php
                    foreach ($changes_array as $change) {
                        echo process_images_from_content($change);
                    }
                    ?>
                </ul>
            <?php } ?>

            <?php
            $meta = array();
            if ($log->log_for2 && $log->log_for2 != "customer_feedback") {
                if ($log->log_for2 === "task") {
                    $meta[] = app_lang($log->log_for2) . ": " . modal_anchor(get_uri("tasks/view"), "#" . $log->log_for_id2, array("title" => app_lang('task_info') . " #$log->log_for_id2", "data-post-id" => $log->log_for_id2, "data-modal-lg" => "1"));
                } else {
                    $meta[] = app_lang($log->log_for2) . ": #" . (int) $log->log_for_id2;
                }
            }

            if (isset($log->log_for_title)) {
                $meta[] = app_lang($log->log_for) . ": " . anchor("projects/view/" . (int) $log->log_for_id, esc($log->log_for_title));
            }

            if (count($meta)) {
                echo "<div class='activity-log-meta text-off'>" . implode("<span class='activity-log-separator'>·</span>", $meta) . "</div>";
            }
            ?>
        </div>
    </div>
    <?php
}

$log_for = $log_for ? $log_for : 0;
$log_for_id = $log_for_id ? $log_for_id : 0;

$log_type = $log_type ? $log_type : 0;
$log_type_id = $log_type_id ? $log_type_id : 0;

$next_container_id = "loadproject" . $next_page_offset . $log_for . $log_type; //create unique id
?>
<div id="<?php echo $next_container_id; ?>" class="activity-log-next">
    <?php
    if ($result_remaining > 0) {
        echo ajax_anchor(get_uri("projects/history/" . $next_page_offset . "/" . $log_for . "/" . $log_for_id . "/" . $log_type . "/" . $log_type_id), app_lang("load_more"), array("class" => "btn btn-default w-100 mt15 spinning-btn", "title" => app_lang("load_more"), "data-inline-loader" => "1", "data-real-target" => "#" . $next_container_id));
    }
    ?>
</div>
<?php
if ($is_first_page) {
    echo "</div>";
}
