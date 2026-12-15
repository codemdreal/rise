<div id="widget-column-container">
    <?php
    if ($widget_sortable_rows) {
        echo $widget_sortable_rows;
    }
    ?>
</div>

<div class="dashboard-editor-empty text-center text-off <?php echo $widget_sortable_rows ? "hide" : ""; ?>">
    <i data-feather="layout" class="icon-32"></i>
    <div><?php echo app_lang("empty_dashboard_editor_message"); ?></div>
</div>

<div id="add-column-button" class="clickable" data-bs-toggle="collapse" data-bs-target="#add-column-collapse-panel"><i data-feather="plus-circle" class="icon-16"></i> <?php echo app_lang("add_row"); ?></div>
<div class="collapse <?php echo $widget_sortable_rows ? "" : "show"; ?>" id="add-column-collapse-panel">
    <div class="row-layout-picker">
        <div class="row-layout-picker-title text-off"><?php echo app_lang("choose_row_layout"); ?></div>
        <div class="row-layout-options">
            <?php
            $columns_array = array(
                "12" => "1",
                "6-6" => "1/2-1/2",
                "4-4-4" => "1/3-1/3-1/3",
                "3-3-3-3" => "1/4-1/4-1/4-1/4",
                "4-8" => "1/3-2/3",
                "8-4" => "2/3-1/3",
                "3-9" => "1/4-3/4",
                "9-3" => "3/4-1/4",
                "3-6-3" => "1/4-2/4-1/4",
                "3-3-6" => "1/4-1/4-1/2",
                "6-3-3" => "1/2-1/4-1/4"
            );

            foreach ($columns_array as $key => $value) {
                $content = "<span class='row-layout-preview'>";
                $columns = explode("-", $key);
                $column_captions = explode("-", $value);

                foreach ($columns as $column_key => $column) {
                    $content .= "<span class='grid-bg' style='flex: $column'>" . get_array_value($column_captions, $column_key) . "</span>";
                }

                $content .= "</span>";

                echo js_anchor($content, array("class" => "column-grid-link", "data-column-value" => $key));
            }
            ?>
        </div>
    </div>
</div>
