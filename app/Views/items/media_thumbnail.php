<?php
//small preview of an item media (gallery thumbnails, item modal tiles): $media = Item_media::get_media()
if ($media["type"] === "image") {
    echo "<img src='" . esc($media["thumbnail"]) . "' alt='" . esc($media["title"]) . "' loading='lazy' />";
} else {
    if ($media["type"] === "video") {
        //the first frame is the preview
        echo "<video src='" . esc($media["url"]) . "#t=0.1' preload='metadata' muted playsinline tabindex='-1'></video>";
    } else if ($media["thumbnail"]) {
        echo "<img src='" . esc($media["thumbnail"]) . "' alt='" . esc($media["title"]) . "' loading='lazy' />";
    } else {
        echo "<span class='media-thumbnail-placeholder'>" . esc($media["title"]) . "</span>"; //provider name, under the play icon
    }

    echo "<span class='media-play-icon'><i data-feather='play' class='icon-14'></i></span>";
}
