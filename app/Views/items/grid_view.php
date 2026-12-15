<?php
use App\Libraries\Store_manager;

$checkout_button = "hide";
if ($cart_items_count) {
    $checkout_button = "";
}

$store_banner = Store_manager::get_store_banner();
$is_full_width_banner = $store_banner && get_array_value($store_banner, "full_width");
?>

<?php
if ($is_full_width_banner) {
    //edge to edge, right below the top bar (outside the padded page wrapper)
    echo view("items/store_banner", array("store_banner" => $store_banner));
}
?>

<!-- staff, clients and visitors see the same store page (width, banner) -->
<div id="page-content" class="page-wrapper clearfix <?php echo Store_manager::get_image_ratio_class(); ?>">

    <div class="store-grid-page">
        <?php
        if ($store_banner && !$is_full_width_banner) {
            echo view("items/store_banner", array("store_banner" => $store_banner));
        }
        ?>

        <?php echo view("orders/checkout_paused_notice"); ?>

        <div class="clearfix store-page-header">
            <!-- same icon tile as the quick links widget -->
            <h4 class="float-start store-page-title">
                <?php echo page_title_icon("shopping-bag", "store"); ?>
                <?php echo app_lang('store'); ?>
            </h4>

            <div class="float-end">
                <?php echo anchor(get_uri("store/process_order"), "<i data-feather='check-circle' class='icon-16'></i> " . app_lang("checkout"), array("id" => "item-checkout-button", "class" => "btn btn-success $checkout_button ml15")); ?>
            </div>

            <div class="float-end item-search-box-section">
                <?php
                echo form_input(array(
                    "id" => "item-search-box",
                    "class" => "form-control custom-filter-search item-search-box",
                    "placeholder" => app_lang('search'),
                ));
                ?>
            </div>
            <div class="float-end custom-toolbar item-categories-filter-section">
                <?php
                echo form_input(array(
                    "id" => "item-categories-filter",
                    "name" => "item-categories-filter",
                    "class" => "select2 w200 mr15"
                ));
                ?>
            </div>
        </div>

        <?php if (!empty($featured_items)) { ?>
            <!-- hidden while searching or filtering by category -->
            <div id="store-featured-items" class="store-featured-items">
                <h4 class="store-featured-items-title"><?php echo app_lang("featured"); ?></h4>
                <div class="row">
                    <?php
                    foreach ($featured_items as $featured_item) {
                        echo view("items/grid_item", array("item" => $featured_item, "grid_column_class" => ""));
                    }
                    ?>
                </div>
            </div>
        <?php } ?>

        <div class="row" id="items-container">
            <?php echo view("items/items_grid_data"); ?>
        </div>
    </div>
</div>

<?php echo view("items/cart/add_to_cart_script"); ?>

<?php echo view("items/wishlist_script"); ?>

<script>
    $(document).ready(function() {
        var $searchBox = $("#item-search-box");

        $searchBox.on("keyup", function(e) {
            if (!(e.which >= 37 && e.which <= 40)) {
                //witi 200 ms to request ajax cll
                clearTimeout($.data(this, 'timer'));
                var wait = setTimeout(getItemSuggestions, 200);
                $(this).data('timer', wait);
            }
        });

        var $itemCategoriesFilter = $("#item-categories-filter");
        $itemCategoriesFilter.select2({
            data: <?php echo $categories_dropdown; ?>
        }).on("change", function() {
            getItemSuggestions();
        });

        function getItemSuggestions() {
            appLoader.show();

            appAjaxRequest({
                url: "<?php echo get_uri('store/index/'); ?>",
                data: {
                    search: $searchBox.val(),
                    item_search: true,
                    category_id: $itemCategoriesFilter.val()
                },
                cache: false,
                type: 'POST',
                dataType: 'json',
                success: function(response) {
                    appLoader.hide();

                    if (response.success) {
                        $("#items-container").html(response.data);
                        $("#store-featured-items").toggleClass("hide", !!($searchBox.val() || $itemCategoriesFilter.val()));
                    }
                }
            });
        }


        window.refreshAfterUpdate = true;
    });
</script>