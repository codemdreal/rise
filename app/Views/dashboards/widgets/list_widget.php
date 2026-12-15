<?php
//full_height: the list keeps its full height with few or no rows; empty_icon + empty_message: centered empty state (+ empty_link_url/empty_link_text: a link under the message)
//page_size: shows this many rows first, a Load more row shows the next ones
//header_html: shown at the right of the title (ex: a status badge); footer_html: shown under the rows; card_class: extra classes of the card
$page_size = !empty($page_size) ? (int) $page_size : 0;
?>
<div class="card bg-white list-widget <?php echo !empty($full_height) ? "list-widget-full-height" : ""; ?> <?php echo !empty($card_class) ? $card_class : ""; ?>">
    <div class="card-header d-flex align-items-center">
        <span class="flex-grow-1"><i data-feather="<?php echo $icon; ?>" class="icon-16"></i>&nbsp; <?php echo $title; ?></span>
        <?php if (isset($view_all_url) && $view_all_url) { ?>
            <a href="<?php echo $view_all_url; ?>" class="small"><?php echo app_lang("view_all"); ?></a>
        <?php } ?>
        <?php echo !empty($header_html) ? $header_html : ""; ?>
    </div>
    <div class="list-group list-group-flush">
        <?php if (!$rows && !empty($empty_icon)) { ?>
            <div class="list-widget-empty-state">
                <span class="list-widget-empty-icon"><i data-feather="<?php echo $empty_icon; ?>" class="icon-22"></i></span>
                <span class="text-off"><?php echo !empty($empty_message) ? esc($empty_message) : app_lang("no_record_found"); ?></span>
                <?php if (!empty($empty_link_url)) { ?>
                    <?php echo anchor($empty_link_url, esc(!empty($empty_link_text) ? $empty_link_text : $empty_link_url) . "<i data-feather='arrow-right' class='icon-16'></i>", array("class" => "list-widget-empty-link")); ?>
                <?php } ?>
            </div>
        <?php } else if (!$rows) { ?>
            <div class="list-group-item text-off text-center p20"><?php echo app_lang("no_record_found"); ?></div>
        <?php } ?>
        <?php
        //row with url = the whole row is a link; optional image_url shows a thumbnail before the title; without url: title_url links the title only (rows can then hold buttons/dropdowns in value_html)
        //details_html: html under the subtitle, not truncated (ex: notes of an order item)
        foreach ($rows as $row_index => $row) {
            $row_url = get_array_value($row, "url");
            $title_url = get_array_value($row, "title_url");
            $row_tag = $row_url ? "a" : "div";
            $more_row_class = ($page_size && $row_index >= $page_size) ? "list-widget-more-row d-none" : "";
            ?>
            <<?php echo $row_tag; ?> <?php echo $row_url ? "href='" . $row_url . "'" : ""; ?> class="list-group-item <?php echo $row_url ? "list-group-item-action" : ""; ?> d-flex align-items-center gap-3 <?php echo $more_row_class; ?>">
                <?php if (get_array_value($row, "image_url")) { ?>
                    <span class="list-widget-thumb"><img src="<?php echo get_array_value($row, "image_url"); ?>" alt="" loading="lazy" /></span>
                <?php } ?>
                <span class="flex-grow-1 min-w-0">
                    <?php if (!$row_url && $title_url) { ?>
                        <?php echo anchor($title_url, esc(get_array_value($row, "title")), array("class" => "d-block text-truncate strong")); ?>
                    <?php } else { ?>
                        <span class="d-block text-truncate strong"><?php echo esc(get_array_value($row, "title")); ?></span>
                    <?php } ?>
                    <?php if (get_array_value($row, "subtitle")) { ?>
                        <small class="d-block text-off text-truncate"><?php echo esc(get_array_value($row, "subtitle")); ?></small>
                    <?php } ?>
                    <?php echo get_array_value($row, "details_html"); ?>
                </span>
                <?php if (get_array_value($row, "value")) { ?>
                    <span class="text-nowrap strong <?php echo get_array_value($row, "value_class"); ?>"><?php echo esc(get_array_value($row, "value")); ?></span>
                <?php } ?>
                <?php echo get_array_value($row, "value_html"); ?>
            </<?php echo $row_tag; ?>>
        <?php } ?>
        <?php if ($page_size && count($rows) > $page_size) { ?>
            <button type="button" class="list-group-item list-group-item-action text-center text-off list-widget-load-more" data-page_size="<?php echo $page_size; ?>"><?php echo app_lang("load_more"); ?></button>
        <?php } ?>
    </div>
    <?php if (!empty($footer_html)) { ?>
        <div class="card-footer bg-transparent"><?php echo $footer_html; ?></div>
    <?php } ?>
</div>
<?php if ($page_size && count($rows) > $page_size) { ?>
    <script>
        //one delegated handler for every paged list widget (widgets can be loaded again by ajax)
        if (!window.listWidgetLoadMoreReady) {
            window.listWidgetLoadMoreReady = true;
            $(document).on("click", ".list-widget-load-more", function () {
                var $button = $(this),
                        $rows = $button.closest(".list-group").find(".list-widget-more-row.d-none");

                $rows.slice(0, parseInt($button.attr("data-page_size"), 10) || 15).removeClass("d-none");
                if ($rows.length <= (parseInt($button.attr("data-page_size"), 10) || 15)) {
                    $button.remove();
                }
            });
        }
    </script>
<?php } ?>
