<?php
use App\Libraries\Store_manager;
use App\Libraries\Store_feedback;

//one item card of the store grid ($item, optional $grid_column_class), used by the grid and the featured section
$show_item_details_in_page = get_setting("store_item_view") === "page";
$is_buy_now = Store_manager::get_store_page_button() === "buy_now";
if (!isset($grid_column_class) || !$grid_column_class) {
    $grid_column_class = Store_manager::get_grid_column_class();
}

$item_details_url = Store_manager::get_item_url($item);
$has_checkout_fields = Store_manager::get_checkout_fields($item) ? true : false;
?>
<div class="store-grid-col <?php echo $grid_column_class; ?>">
    <div class="card">
        <div class="card-body p0">
            <!-- details page: the whole card opens the item (title link is stretched over the card) -->
            <div class="cart-grid-item <?php echo $show_item_details_in_page ? "cart-grid-item-clickable" : ""; ?>">
                <?php
                $item_cover_image = \App\Libraries\Item_media::get_cover_image_url($item->files);
                $item_image_url = $item_cover_image ? $item_cover_image : get_store_item_image("");
                ?>
                <div class="cart-grid-item-image-container <?php echo $item_cover_image ? "" : "no-item-image"; ?>">
                    <!-- blurred copy fills the empty sides when the image isn't 16:9, the image itself is shown in full (same url, downloaded once) -->
                    <?php $image_loading_attributes = Store_manager::get_grid_image_loading_attributes(); ?>
                    <img class="cart-grid-item-image-backdrop" src="<?php echo esc($item_image_url); ?>" alt="" aria-hidden="true" <?php echo $image_loading_attributes; ?> />
                    <img class="cart-grid-item-image" src="<?php echo esc($item_image_url); ?>" alt="<?php echo esc(strip_tags((string) $item->title)); ?>" <?php echo $image_loading_attributes; ?> />
                    <?php
                    //the same buttons on the image (tablets/desktop) and below the details (phones), see _mobile_app.scss
                    ob_start();
                    ?>
                        <div class="add-to-cart-btn">
                            <?php
                            $button_icon = $is_buy_now ? "zap" : "shopping-cart";
                            $button_text = "<i data-feather='$button_icon' class='icon-16'></i> " . app_lang($is_buy_now ? "buy_now" : "add_to_cart");

                            if ($has_checkout_fields && $show_item_details_in_page) {
                                //buyer has to fill some inputs (ex: domain name), open the details first
                                echo anchor($item_details_url, $button_text, array("class" => "btn btn-primary"));
                            } else if ($has_checkout_fields) {
                                echo modal_anchor(get_uri("store/item_view"), $button_text, array("class" => "btn btn-primary", "data-modal-title" => app_lang("item_details"), "data-post-id" => $item->id));
                            } else if ($is_buy_now) {
                                echo js_anchor($button_text, array("class" => "btn btn-primary item-buy-now-btn", "data-item_id" => $item->id));
                            } else if (isset($item->added_to_cart) && $item->added_to_cart) {
                                echo js_anchor("<i data-feather='shopping-bag' class='icon-16'></i> " . app_lang("added_to_cart"), array("class" => "btn btn-primary", "data-item_id" => $item->id, "disabled" => "disabled"));
                            } else {
                                echo js_anchor($button_text, array("class" => "btn btn-primary item-add-to-cart-btn", "data-item_id" => $item->id));
                            }
                            ?>
                        </div>
                        <?php if (!$show_item_details_in_page) { ?>
                            <div class="cart-item-details-btn ml10">
                                <?php echo modal_anchor(get_uri("store/item_view"), "<span class='view-item-details-link-btn btn btn-default'><i data-feather='eye' class='icon-16'></i></span>", array("data-modal-title" => app_lang("item_details"), "data-post-id" => $item->id)); ?>
                            </div>
                        <?php } ?>
                    <?php
                    $grid_item_buttons = ob_get_clean();
                    ?>
                    <div class="cart-grid-item-buttons"><?php echo $grid_item_buttons; ?></div>
                    <?php
                    //bottom right of the image: wishlist heart (clients, visitors) or count (managers) + hidden badge (staff)
                    $corner_html = Store_manager::get_wishlist_button_html($item);
                    if (!$item->show_in_client_portal) {
                        //staff only see these: the item is not visible to clients in the store
                        $corner_html .= "<span class='cart-grid-item-hidden-badge' title='" . app_lang("not_available_in_store") . "' aria-label='" . app_lang("not_available_in_store") . "'>" . "<i data-feather='shopping-bag-off' class='icon-16'></i>" . "</span>";
                    }
                    if ($corner_html) {
                        ?>
                        <div class="cart-grid-item-corner"><?php echo $corner_html; ?></div>
                    <?php } ?>
                </div>
                <div class="cart-grid-item-details-section p15">
                    <div class="font-16 text-wrap-ellipsis strong"><?php echo $show_item_details_in_page ? anchor($item_details_url, $item->title, array("class" => "text-default stretched-link")) : $item->title; ?></div>
                    <div class="text-wrap-ellipsis text-off mt5"><?php echo $item->description ? process_images_from_content($item->description) : "-"; ?></div>
                    <?php
                    //sales count on the right of the rating, or of the price when there is no review yet (nothing without sales)
                    $sales_count_html = Store_manager::get_item_sales_count_html($item);

                    $has_reviews = Store_feedback::reviews_enabled() && isset($item->review_count) && $item->review_count;
                    if ($has_reviews) {
                        ?>
                        <div class="mt10 store-grid-meta">
                            <div class="store-grid-rating">
                                <?php echo Store_feedback::get_stars_html($item->review_average); ?>
                                <span class="text-off font-12"><?php echo "(" . $item->review_count . ")"; ?></span>
                            </div>
                            <?php echo $sales_count_html; ?>
                        </div>
                    <?php } ?>
                    <div class="mt10 cart-item-rate">
                        <div class="cart-item-rate-price">
                            <?php echo Store_manager::get_item_old_rate_html($item, "font-12 mr5"); ?><span class="cart-item-price"><?php echo to_currency($item->rate); ?></span>
                            <?php echo Store_manager::get_billing_cycle_badge($item, "ml5"); ?>
                        </div>
                        <?php echo $has_reviews ? "" : $sales_count_html; ?>
                    </div>
                </div>
                <div class="cart-grid-item-buttons-below"><?php echo $grid_item_buttons; ?></div>
            </div>
        </div>
    </div>
</div>
