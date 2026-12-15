<?php if ($login_user->is_admin) {
    //$layout_options: [value => label], defaults to the overview/tab switch
    if (!isset($layout_options)) {
        $layout_options = $view_type != "overview" ? array("right_panel" => app_lang('move_to_overview')) : array("tab" => app_lang('move_to_tab'));
    }
?>
    <div class="action-option <?php echo $view_type != 'overview' ? 'btn square-btn float-start me-3' : '' ?>" data-bs-toggle="dropdown" aria-expanded="true">
        <i data-feather="more-horizontal" class="icon-16"></i>
    </div>
    <ul class="dropdown-menu" role="menu">
        <?php foreach ($layout_options as $value => $label) { ?>
            <li role="presentation"><?php echo ajax_anchor(get_uri("settings/save_details_page_layout_settings"), "<i data-feather='layout' class='icon-16'></i> " . $label, array("class" => "dropdown-item", "data-post-context" => $context, "data-post-value" => $value, "data-reload-on-success" => true)); ?></li>
        <?php } ?>
    </ul>
<?php } ?>
