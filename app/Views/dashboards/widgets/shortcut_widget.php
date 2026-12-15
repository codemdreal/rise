<?php
$name = get_array_value($item, "name");
$badge = get_array_value($item, "badge");
?>
<a href="<?php echo get_uri(get_array_value($item, "url")); ?>" class="text-default">
    <div class="card dashboard-icon-widget shortcut-widget">
        <div class="card-body">
            <div class="widget-icon <?php echo $color_class; ?>">
                <i data-feather="<?php echo esc(get_array_value($item, "class"), "attr"); ?>" class="icon"></i>
            </div>
            <div class="widget-details">
                <strong class="widget-text text-truncate"><?php echo app_lang($name); ?></strong>
                <span><?php echo app_lang("open"); ?></span>
            </div>
            <?php if ($badge) { ?>
                <span class="badge rounded-pill bg-primary"><?php echo (int) $badge; ?></span>
            <?php } ?>
            <i data-feather="chevron-right" class="icon-16 text-off shortcut-arrow"></i>
        </div>
    </div>
</a>
