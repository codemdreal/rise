<div id="page-content" class="page-wrapper clearfix grid-button">
    <div class="card">
        <div class="page-title clearfix items-page-title">
            <h1> <?php echo app_lang('items'); ?></h1>
            <div class="title-button-group">
                <?php echo modal_anchor(get_uri("items/import_modal_form"), "<i data-feather='upload' class='icon-16'></i> " . app_lang('import_items'), array("class" => "btn btn-default", "title" => app_lang('import_items'))); ?>
                <?php echo modal_anchor(get_uri("items/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_item'), array("class" => "btn btn-default", "title" => app_lang('add_item'))); ?>
            </div>
        </div>
        <div class="table-responsive">
            <table id="item-table" class="display" cellspacing="0" width="100%">            
            </table>
        </div>
    </div>
</div>

<?php $module_order = get_setting("module_order"); ?>
<script type="text/javascript">
    $(document).ready(function () {
        $("#item-table").appTable({
            source: '<?php echo_uri("items/list_data") ?>',
            order: [[0, 'desc']],
            filterDropdown: [
                {name: "category_id", class: "w200", options: <?php echo $categories_dropdown; ?>},
                <?php if ($module_order) { ?>
                {name: "store_status", class: "w200", options: <?php echo json_encode(array(array("id" => "", "text" => "- " . app_lang("store") . " -"), array("id" => "available", "text" => app_lang("available_in_store")), array("id" => "not_available", "text" => app_lang("not_available_in_store")))); ?>},
                <?php } ?>
                <?php echo $custom_field_filters; ?>
            ],
            columns: [
                {title: "<?php echo app_lang('title') ?> ", "class": "all"},
                {title: "<?php echo app_lang('description') ?>"},
                <?php if ($module_order) { ?>
                {title: "<?php echo app_lang('store') ?>", "class": "text-center w50"},
                <?php } ?>
                {title: "<?php echo app_lang('category') ?>"},
                {title: "<?php echo app_lang('unit_type') ?>"},
                {title: "<?php echo app_lang('rate') ?>", "class": "text-right"}
                <?php echo $custom_field_headers; ?>,
                {title: "<i data-feather='menu' class='icon-16'></i>", "class": "text-center option w150"}
            ],
            printColumns: combineCustomFieldsColumns(<?php echo $module_order ? "[0, 1, 3, 4, 5]" : "[0, 1, 2, 3, 4]"; ?>, '<?php echo $custom_field_headers; ?>'),
            xlsColumns: combineCustomFieldsColumns(<?php echo $module_order ? "[0, 1, 3, 4, 5]" : "[0, 1, 2, 3, 4]"; ?>, '<?php echo $custom_field_headers; ?>')
        });
    });
</script>