<?php
//store banner (image or custom html), on top of the store grid or full width (Store_manager::get_store_banner())
$banner_class = "store-banner" . (get_array_value($store_banner, "full_width") ? " store-banner-full" : "");
?>
<?php if (get_array_value($store_banner, "type") === "image") { ?>
    <div class="<?php echo $banner_class; ?> store-banner-image">
        <img src="<?php echo get_array_value($store_banner, "content"); ?>" alt="<?php echo app_lang("store"); ?>" />
    </div>
<?php } else if (get_array_value($store_banner, "type") === "html") { ?>
    <!-- custom html: rendered in a shadow root, so its css can't change the app and the app css can't change it -->
    <div class="<?php echo $banner_class; ?> store-banner-html" id="store-banner-html"></div>
    <template id="store-banner-html-template"><?php echo get_array_value($store_banner, "content"); ?></template>
    <script>
        (function() {
            var host = document.getElementById("store-banner-html"),
                content = document.getElementById("store-banner-html-template").content.cloneNode(true);

            if (!host.attachShadow) {
                host.appendChild(content);
                return;
            }

            var root = host.attachShadow({mode: "open"}),
                style = document.createElement("style");

            style.textContent = ":host { display: block; } *, *::before, *::after { box-sizing: border-box; } img, video, iframe, svg { max-width: 100%; } img, video { height: auto; }";
            root.appendChild(style);
            root.appendChild(content);
        })();
    </script>
<?php } ?>
