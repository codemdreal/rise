<div class="card bg-white quick-links-widget">
    <div class="card-header">
        <i data-feather="grid" class="icon-16"></i>&nbsp; <?php echo app_lang("quick_links"); ?>
    </div>
    <div class="card-body">
        <div class="quick-links-grid">
            <?php foreach ($items as $name => $item) { ?>
                <a href="<?php echo get_uri(get_array_value($item, "url")); ?>" class="quick-link">
                    <span class="widget-icon <?php echo get_array_value($item, "color_class"); ?>">
                        <i data-feather="<?php echo esc(get_array_value($item, "class"), "attr"); ?>" class="icon"></i>
                        <?php if (get_array_value($item, "badge")) { ?>
                            <span class="badge rounded-pill bg-primary"><?php echo (int) get_array_value($item, "badge"); ?></span>
                        <?php } ?>
                    </span>
                    <span class="quick-link-title text-truncate"><?php echo app_lang($name); ?></span>
                </a>
            <?php } ?>
        </div>
    </div>
</div>
