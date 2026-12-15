<?php
$isMobile = preg_match('/(android|iphone|ipad|windows phone)/i', (string) get_array_value($_SERVER, 'HTTP_USER_AGENT'));
$extra_menu_items = $extra_menu_items ?? ""; //ex: customer actions of the ai chat
$show_window_options = !$isMobile && !($is_public_chat ?? false);
?>
<div class="chat-close chat-topbar-btn" id="chat-close-icon" data-type="open">
    <i data-feather="x" class="icon"></i>
</div>

<?php if ($show_window_options || $extra_menu_items) { ?>
    <div class="more-options chat-topbar-btn" data-bs-toggle="dropdown" aria-expanded="true">
        <i data-feather="more-horizontal" class="icon-16"></i>
    </div>
    <ul class="dropdown-menu dropdown-menu-end" role="menu">
        <?php echo $extra_menu_items; ?>
        <?php if ($show_window_options) { ?>
            <a role="presentation" href="javascript:;" class="dropdown-item reset-chat-dimension"><i data-feather="refresh-cw" class="icon-16 me-1"></i> <?php echo app_lang('reset_window'); ?></a>
            <a role="presentation" href="javascript:;" class="dropdown-item chat-full-screen"><i data-feather="maximize" class="icon-16 me-1"></i> <?php echo app_lang('full_screen'); ?></a>
            <a role="presentation" href="javascript:;" class="dropdown-item chat-exit-full-screen hide"><i data-feather="minimize" class="icon-16 me-1"></i> <?php echo app_lang('exit_full_screen'); ?></a>
        <?php } ?>
    </ul>
<?php } ?>
