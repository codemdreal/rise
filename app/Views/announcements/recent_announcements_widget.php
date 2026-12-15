<?php
//dashboard widget (staff + clients): latest announcements as the same row cards as the client announcements list
//fixed height (list-widget-full-height) with few or no rows; empty = megaphone icon + message
?>
<div class="card bg-white list-widget list-widget-full-height announcements-widget">
    <div class="card-header d-flex align-items-center">
        <span class="flex-grow-1"><i data-feather="megaphone" class="icon-16"></i>&nbsp; <?php echo app_lang("announcements"); ?></span>
        <a href="<?php echo get_uri("announcements"); ?>" class="small"><?php echo app_lang("view_all"); ?></a>
    </div>
    <div class="list-group list-group-flush">
        <?php if (!$announcements) { ?>
            <div class="list-widget-empty-state">
                <?php echo view("announcements/announcement_icon", array("icon_class" => "announcement-icon-empty")); ?>
                <span class="text-off"><?php echo app_lang("no_announcement_yet"); ?></span>
            </div>
        <?php } ?>
        <?php
        foreach ($announcements as $announcement) {
            echo view("announcements/announcement_row", array("announcement" => $announcement, "row_class" => "announcement-list-row", "show_close" => false));
        }
        ?>
    </div>
</div>
