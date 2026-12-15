<?php $view_type = isset($view_type) && $view_type == "client" ? "client" : ""; ?>

<div class="card widget-library mb0">
    <div class="widget-library-header">
        <h4 class="mb0"><?php echo app_lang("widgets"); ?></h4>
        <?php echo modal_anchor(get_uri("dashboard/custom_widget_modal_form/0/" . $view_type), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('custom_widget'), array("class" => "btn btn-default", "title" => app_lang('add_widget'))); ?>
    </div>

    <div class="widget-library-search">
        <i data-feather="search" class="icon-16"></i>
        <input type="text" id="widget-library-search" class="form-control" placeholder="<?php echo app_lang("search_widgets"); ?>" autocomplete="off" />
    </div>

    <div class="widget-library-help text-off"><?php echo app_lang("widget_library_help_message"); ?></div>

    <div class="widget-library-list js-widget-container">
        <?php echo $widgets; ?>
        <div class="widget-library-empty text-off hide"><?php echo app_lang("no_result_found"); ?></div>
    </div>
</div>
