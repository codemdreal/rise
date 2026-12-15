<?php
//minimal UI client portal (no left menu): every page of the left menu in a grid dropdown
if (isset($login_user) && $login_user->id) {
    $Left_menu = new \App\Libraries\Left_menu();
    $menu_grid_items = $Left_menu->get_shortcut_items();
    if ($menu_grid_items) {
        ?>
        <li class="nav-item dropdown">
            <?php
            //3x3 dots (app launcher, feather-extra.js): the 2x2 feather grid is the page actions button of the phone bottom menu
            $launcher_icon = "<i data-feather='grid-dots' class='icon quick-links-icon'></i>";
            echo js_anchor($launcher_icon, array("id" => "menu-grid-icon", "class" => "nav-link dropdown-toggle", "data-bs-toggle" => "dropdown", "title" => app_lang("quick_links"), "aria-label" => app_lang("quick_links"))); ?>
            <div class="dropdown-menu dropdown-menu-end menu-grid-dropdown quick-links-widget">
                <div class="quick-links-grid">
                    <?php echo anchor(get_uri("dashboard"), "<span class='widget-icon " . get_shortcut_color_class("dashboard") . "'><i data-feather='monitor' class='icon'></i></span><span class='quick-link-title text-truncate'>" . app_lang("dashboard") . "</span>", array("class" => "quick-link")); ?>
                    <?php foreach ($menu_grid_items as $name => $item) { ?>
                        <a href="<?php echo get_uri(get_array_value($item, "url")); ?>" class="quick-link">
                            <span class="widget-icon <?php echo get_shortcut_color_class($name); ?>">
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
        </li>

        <script type="text/javascript">
            $(document).ready(function () {
                //phones: the button moves to the bottom menu (first slot, there is no left menu to open)
                var $slot = $("#mobile-quick-links-button");
                if ($slot.length && $("#mobile-bottom-menu").is(":visible")) {
                    var $li = $("#menu-grid-icon").closest("li");
                    $slot.append($li.children());
                    $li.remove();
                    addMobileBottomMenuLabel($slot.find(".dropdown-toggle"), $slot.attr("data-label"));
                }
            });
        </script>
        <?php
    }
}
