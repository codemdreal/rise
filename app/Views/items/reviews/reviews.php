<?php
foreach ($reviews as $review) {
    echo view("items/reviews/review", array("review" => $review, "can_manage" => $can_manage));
}

if ($total > $next_offset) {
    ?>
    <div class="text-center store-feedback-load-more">
        <?php echo js_anchor(app_lang("load_more"), array("class" => "btn btn-default btn-sm round js-store-feedback-load-more", "data-url" => get_uri("store_reviews/reviews/" . $item_info->id . "/" . $next_offset))); ?>
    </div>
<?php } ?>
