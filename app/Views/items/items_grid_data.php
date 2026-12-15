<?php
use App\Libraries\Store_manager;

$grid_column_class = Store_manager::get_grid_column_class();

//sections by category: a title before the first item of each category (load more continues the last section)
$current_category_id = isset($previous_category_id) ? $previous_category_id : null;

if ($items) {
    foreach ($items as $item) {
        if (isset($item->group_category_id) && $item->group_category_id !== $current_category_id) {
            $current_category_id = $item->group_category_id;
            $section_title = $current_category_id ? $item->category_title : app_lang("others");
            echo "<div class='col-12 store-category-title'><h4>" . esc($section_title) . "</h4></div>";
        }

        echo view("items/grid_item", array("item" => $item, "grid_column_class" => $grid_column_class));
    }
    ?>

    <div class="text-center">
        <?php
        if ($result_remaining > 0) {
            echo ajax_anchor(get_uri("store/index/" . $next_page_offset . "/20/" . $category_id . "/" . $search), app_lang("load_more"), array("class" => "btn btn-default mt15 mb15 round pl15 spinning-btn", "title" => app_lang("load_more"), "data-inline-loader" => "1", "data-closest-target" => "#items-container", "data-append" => true));
        }
        ?>
    </div>

<?php
} else {
?>
    <div class="col-12">
        <div class="store-empty-state">
            <!-- shopping bag + magnifier, colors from the theme tokens -->
            <svg class="store-empty-state-image" viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <mask id="store-empty-state-mask">
                    <rect width="160" height="160" fill="#fff" />
                    <circle cx="104" cy="100" r="25" fill="#000" />
                </mask>
                <circle class="store-empty-state-bg" cx="80" cy="80" r="72" />
                <g mask="url(#store-empty-state-mask)">
                    <path class="store-empty-state-bag" d="M42 58h60l4 58a6 6 0 0 1-6 6.5H44a6 6 0 0 1-6-6.5z" />
                    <path class="store-empty-state-line" d="M58 66V52a14 14 0 0 1 28 0v14" />
                </g>
                <circle class="store-empty-state-lens" cx="104" cy="100" r="19" />
                <path class="store-empty-state-line" d="M97 93l14 14M111 93l-14 14" />
                <path class="store-empty-state-handle" d="M118 114l14 14" />
            </svg>
            <div class="store-empty-state-text"><?php echo app_lang("item_empty_message"); ?></div>
        </div>
    </div>
<?php } ?>