<?php
//one announcement row: icon tile + title + date, the row opens the announcement
//used by the dashboard alert (row_class announcement-alert + close button = mark as read) and the client announcements list (announcement-list-row)
//always pass every key: announcement, row_class, show_close
$row_id = "announcement-" . $announcement->id;
?>
<div id="<?php echo $show_close ? $row_id : ""; ?>" class="announcement-row <?php echo $row_class; ?>">
    <a href="<?php echo get_uri("announcements/view/" . $announcement->id); ?>" class="announcement-row-link">
        <?php echo view("announcements/announcement_icon", array("icon_class" => "")); ?>
        <span class="announcement-row-text">
            <span class="announcement-row-title"><?php echo esc($announcement->title); ?></span>
            <small class="text-off"><?php echo app_lang("announcement") . " · " . format_to_date($announcement->start_date, false); ?></small>
        </span>
        <span class="announcement-row-view"><?php echo app_lang("view"); ?> <i data-feather="arrow-right" class="icon-14"></i></span>
    </a>
    <?php
    if ($show_close) {
        echo ajax_anchor(get_uri("announcements/mark_as_read/" . $announcement->id), "<i data-feather='x' class='icon-16'></i>", array("class" => "action-option announcement-row-close flex-shrink-0", "title" => app_lang("close"), "data-remove-on-click" => "#$row_id"));
    }
    ?>
</div>
