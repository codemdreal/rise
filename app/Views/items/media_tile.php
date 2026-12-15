<?php
//a saved media in the sortable list of the item modal: $media = Item_media::get_media()
$file_name = (string) get_array_value($media["file"], "file_name");
?>
<div class="item-media-tile" data-type="<?php echo $media["type"]; ?>" data-src="<?php echo esc($media["type"] === "video_url" ? $media["embed_url"] : $media["url"]); ?>" title="<?php echo esc($media["title"]); ?>">
    <input type="hidden" name="item_media[]" value="<?php echo esc($media["token"]); ?>" />
    <?php echo view("items/media_thumbnail", array("media" => $media)); ?>
    <?php if ($media["type"] !== "image") { ?>
        <span class="item-media-fullscreen" title="<?php echo app_lang("full_screen"); ?>"><i data-feather="maximize" class="icon-14"></i></span>
    <?php } ?>
    <span class="item-media-delete" data-file_name="<?php echo esc($file_name); ?>" title="<?php echo app_lang("delete"); ?>"><i data-feather="x" class="icon-14"></i></span>
</div>
