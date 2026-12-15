<?php
//extra link buttons of plugins (Live preview, Docs, Support...) and the buy panel extension hook. $context = page or modal
$context = isset($context) ? $context : "page";
$buttons = \App\Libraries\Store_manager::get_item_details_buttons($model_info, $context);

if ($buttons) {
    ?>
    <div class="store-item-details-buttons store-item-details-buttons-<?php echo $context; ?>">
        <?php
        foreach ($buttons as $button) {
            $icon = $button["icon"] ? "<i data-feather='" . $button["icon"] . "' class='icon-16'></i> " : "";
            $class = "btn btn-" . $button["style"] . ($button["style"] === "default" || strpos($button["style"], "soft-") === 0 ? "" : " text-white") . ($button["full_width"] ? " store-item-details-button-full" : "");
            $target = $button["new_tab"] ? " target='_blank' rel='noopener noreferrer'" : "";

            if ($button["media"]) {
                //opens the item images + videos in the fullscreen file viewer, the hidden links are the other media of the group (prev/next)
                $group = "store-item-media-" . $model_info->id . "-" . $context;
                foreach ($button["media"] as $index => $media) {
                    $viewer_attributes = " data-toggle='app-modal' data-sidebar='0' data-type='" . $media["type"] . "' data-group='$group' data-content_url='" . esc($media["content_url"], "attr") . "' data-title='" . esc($media["title"], "attr") . "'";
                    if ($index === 0) {
                        echo "<a href='" . esc($media["url"], "attr") . "' class='$class'$viewer_attributes>" . $icon . esc($button["title"]) . "</a>";
                    } else {
                        echo "<a href='" . esc($media["url"], "attr") . "' class='hide'$viewer_attributes></a>";
                    }
                }
                continue;
            }

            echo "<a href='" . esc($button["url"], "attr") . "' class='$class'$target>" . $icon . esc($button["title"]) . "</a>";
        }
        ?>
    </div>
    <?php
}

//plugins can add their own html under the buttons
app_hooks()->do_action("app_hook_store_item_details_buy_panel_extension", array("item_info" => $model_info, "context" => $context));
