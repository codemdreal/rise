<?php
/*
 * item media gallery: swipeable slides (images, videos, video links) + thumbnail strip
 * $gallery = array("media" => Item_media::get_media_list(), "alt" => item title, "show_placeholder" => true)
 */
$media_list = get_array_value($gallery, "media");
$media_list = is_array($media_list) ? $media_list : array();
$alt = esc(strip_tags((string) get_array_value($gallery, "alt")));
$gallery_id = "item-gallery-" . make_random_string(8);

if (!$media_list && !get_array_value($gallery, "show_placeholder")) {
    return;
}
?>

<div class="store-item-gallery" id="<?php echo $gallery_id; ?>">
    <div class="store-item-gallery-slides">
        <?php if ($media_list) { ?>
            <?php foreach ($media_list as $index => $media) { ?>
                <div class="store-item-gallery-slide <?php echo $media["type"] === "image" ? "" : "store-item-gallery-video-slide"; ?>">
                    <?php if ($media["type"] === "image") { ?>
                        <img src="<?php echo esc($media["image_url"]); ?>" alt="<?php echo $alt . ($index ? " - " . ($index + 1) : ""); ?>" <?php echo $index ? "loading='lazy' decoding='async'" : "fetchpriority='high'"; ?> />
                    <?php } else if ($media["type"] === "video") { ?>
                        <video src="<?php echo esc($media["url"]); ?>" controls playsinline preload="metadata"></video>
                    <?php } else { ?>
                        <iframe src="<?php echo esc($media["embed_url"]); ?>" title="<?php echo $alt; ?>" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    <?php } ?>

                    <?php if ($media["type"] !== "image") { ?>
                        <button type="button" class="media-fullscreen-button" title="<?php echo app_lang("full_screen"); ?>"><i data-feather="maximize" class="icon-16"></i></button>
                    <?php } ?>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="store-item-gallery-slide">
                <img src="<?php echo get_store_item_image(""); ?>" alt="<?php echo $alt; ?>" fetchpriority="high" />
            </div>
        <?php } ?>
    </div>

    <?php if (count($media_list) > 1) { ?>
        <div class="store-item-gallery-thumbs-wrap">
            <button type="button" class="store-item-gallery-arrow" data-direction="-1" title="<?php echo app_lang("previous"); ?>"><i data-feather="chevron-left" class="icon-16"></i></button>
            <div class="store-item-gallery-thumbs">
                <?php foreach ($media_list as $index => $media) { ?>
                    <button type="button" class="store-item-gallery-thumb <?php echo $index ? "" : "active"; ?>" data-index="<?php echo $index; ?>" title="<?php echo esc($media["title"]); ?>">
                        <?php echo view("items/media_thumbnail", array("media" => $media)); ?>
                    </button>
                <?php } ?>
            </div>
            <button type="button" class="store-item-gallery-arrow" data-direction="1" title="<?php echo app_lang("next"); ?>"><i data-feather="chevron-right" class="icon-16"></i></button>
        </div>
    <?php } ?>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        //the preview is a swipeable strip, thumbnails select the slide
        var $gallery = $("#<?php echo $gallery_id; ?>"),
            slides = $gallery.find(".store-item-gallery-slides")[0],
            $thumbs = $gallery.find(".store-item-gallery-thumb"),
            $thumbsWrap = $gallery.find(".store-item-gallery-thumbs-wrap"),
            thumbsStrip = $gallery.find(".store-item-gallery-thumbs")[0],
            activeIndex = 0,
            scrollTimer;

        //a video keeps playing when it's swiped away: pause it (a video link is reloaded, the players don't share an api)
        var stopSlideMedia = function(index) {
            var $slide = $(slides).children().eq(index);
            $slide.find("video").each(function() {
                this.pause();
            });
            $slide.find("iframe").each(function() {
                this.src = this.src;
            });
        };

        var setActiveThumb = function(index) {
            if (index !== activeIndex) {
                stopSlideMedia(activeIndex);
                activeIndex = index;
            }

            var $thumb = $thumbs.removeClass("active").eq(index).addClass("active");

            //keep the active thumbnail visible in the strip (scrollIntoView would scroll the page too)
            if ($thumb.length && thumbsStrip) {
                var thumb = $thumb[0];
                if (thumb.offsetLeft < thumbsStrip.scrollLeft) {
                    thumbsStrip.scrollTo({left: thumb.offsetLeft, behavior: "smooth"});
                } else if (thumb.offsetLeft + thumb.offsetWidth > thumbsStrip.scrollLeft + thumbsStrip.clientWidth) {
                    thumbsStrip.scrollTo({left: thumb.offsetLeft + thumb.offsetWidth - thumbsStrip.clientWidth, behavior: "smooth"});
                }
            }
        };

        $thumbs.on("click", function() {
            slides.scrollTo({left: $(this).attr("data-index") * slides.clientWidth, behavior: "smooth"});
            setActiveThumb($thumbs.index(this));
        });

        $(slides).on("scroll", function() {
            clearTimeout(scrollTimer);
            scrollTimer = setTimeout(function() {
                setActiveThumb(Math.round(slides.scrollLeft / slides.clientWidth));
            }, 80);
        });

        $gallery.find(".media-fullscreen-button").on("click", function() {
            showElementInFullscreen($(this).closest(".store-item-gallery-slide")[0]);
        });

        //arrows are shown only when the thumbnails don't fit in one line
        var updateThumbArrows = function() {
            if (!thumbsStrip) {
                return;
            }

            var maxScroll = thumbsStrip.scrollWidth - thumbsStrip.clientWidth;
            $thumbsWrap.toggleClass("has-overflow", maxScroll > 1);
            $thumbsWrap.find("[data-direction='-1']").prop("disabled", thumbsStrip.scrollLeft <= 1);
            $thumbsWrap.find("[data-direction='1']").prop("disabled", thumbsStrip.scrollLeft >= maxScroll - 1);
        };

        $thumbsWrap.find(".store-item-gallery-arrow").on("click", function() {
            thumbsStrip.scrollBy({left: $(this).attr("data-direction") * thumbsStrip.clientWidth * 0.8, behavior: "smooth"});
        });

        $(thumbsStrip).on("scroll", updateThumbArrows);
        $(window).on("resize", updateThumbArrows);
        updateThumbArrows();

        //in a modal the strip has no width until the modal is shown
        $gallery.closest(".modal").one("shown.bs.modal", updateThumbArrows);
    });
</script>
