<?php
//left menu of the help/kb pages. Plain list when there is no sub category, otherwise an accordion like the settings menu.
$has_sub_categories = false;
foreach ($categories as $category) {
    if ($category->sub_categories) {
        $has_sub_categories = true;
        break;
    }
}

if (!$has_sub_categories) {
?>
    <ul class="list-group help-catagory mt20">
        <?php
        foreach ($categories as $category) {
            $active_class = ($category->id === $selected_category_id) ? "active" : "";
            echo anchor(get_help_category_url($type, $category->id, $category->title), $category->title, array("class" => "list-group-item $active_class"));
        }
        ?>
    </ul>
<?php } else { ?>
    <div id="help-left-menu-accordion" class="nav nav-tabs vertical settings d-block mt20">
        <?php
        foreach ($categories as $category) {
            $category_url = get_help_category_url($type, $category->id, $category->title);

            if (!$category->sub_categories) {
                $active_class = ($category->id === $selected_category_id) ? "active" : "";
                echo anchor($category_url, $category->title, array("class" => "clearfix settings-anchor hide-collapse $active_class"));
                continue;
            }

            $is_open = ($category->id === $selected_category_id) || in_array($selected_category_id, array_column($category->sub_categories, "id"), true);
            $collapse_in = $is_open ? "show" : "";
            $collapsed_class = $is_open ? "" : "collapsed";
        ?>
            <div class="clearfix settings-anchor <?php echo $collapsed_class; ?>" data-bs-toggle="collapse" data-bs-target="#help-category-<?php echo $category->id; ?>">
                <?php echo $category->title; ?>
            </div>

            <div id="help-category-<?php echo $category->id; ?>" class="collapse <?php echo $collapse_in; ?>" data-bs-parent="#help-left-menu-accordion">
                <ul class="list-group help-catagory">
                    <?php
                    $active_class = ($category->id === $selected_category_id) ? "active" : "";
                    echo anchor($category_url, $category->title, array("class" => "list-group-item $active_class"));

                    foreach ($category->sub_categories as $sub_category) {
                        $active_class = ($sub_category->id === $selected_category_id) ? "active" : "";
                        echo anchor(get_help_category_url($type, $sub_category->id, $sub_category->title), $sub_category->title, array("class" => "list-group-item $active_class"));
                    }
                    ?>
                </ul>
            </div>
        <?php } ?>
    </div>
<?php } ?>
