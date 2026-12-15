<div class="list-group-item store-featured-item" data-id="<?php echo $item_id; ?>">
    <input type="hidden" name="store_featured_items[]" value="<?php echo $item_id; ?>" />
    <span class="move-icon" title="<?php echo app_lang("drag_to_reorder"); ?>"><i data-feather="menu" class="icon-16"></i></span>
    <span class="store-featured-item-title"><?php echo esc($item_title); ?></span>
    <button type="button" class="store-featured-item-remove" title="<?php echo app_lang("delete"); ?>" aria-label="<?php echo app_lang("delete"); ?>"><i data-feather="x" class="icon-16"></i></button>
</div>
