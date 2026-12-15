<?php
if ($last_announcement) {
    $link = get_uri("announcements/view/" . $last_announcement->id);
    $title = $last_announcement->title;
} else {
    $link = get_uri("announcements");
    $title = app_lang("no_announcement_yet");
}
?>

<a href="<?php echo $link; ?>" class="text-default">
    <div class="card dashboard-icon-widget">
        <div class="card-body">
            <div class="widget-icon bg-primary">
                <i data-feather="mic" class="icon"></i>
            </div>
            <div class="widget-details">
                <strong class="widget-text text-truncate" title="<?php echo esc($title, "attr"); ?>"><?php echo esc($title); ?></strong>
                <span><?php echo app_lang("last_announcement"); ?></span>
            </div>
        </div>
    </div>
</a>