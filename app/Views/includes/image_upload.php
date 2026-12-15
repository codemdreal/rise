<?php
/**
 * Shared image upload control (profile pictures, logos, icons): a button with a dropdown of
 * "Upload and crop" and "Upload (W x H px)". Place it inside the form that saves the image.
 *
 * Posts $name (the cropped image as a data uri, ":" replaced with "~") or $name . "_file" (the uploaded file).
 * Save it with Security_Controller::get_posted_image_file($name, ...).
 *
 * Params:
 * $name         field name, e.g. "profile_image" (required)
 * $width        image width in px (default 200), 0 = any size (logos): free crop, no size check on upload
 * $height       image height in px (default 200), 0 = any size
 * $preview      selector of the preview <img> (default "#<name>-preview")
 * $auto_submit  submit the form once an image is chosen (default false)
 * $button       "icon" = round camera button over an avatar, "default" = normal button with text (default "default")
 * $button_text  text of the default button (default "Upload")
 * $crop         show "Upload and crop" (default true)
 * $direct       show "Upload" (default true)
 * $default_image url of the default image: shows "Remove", which posts $name = "remove" and shows this image
 */

$name = $name ?? "image";
$width = (int) ($width ?? 200);
$height = (int) ($height ?? 200);
$free_size = !$width || !$height;
$preview = $preview ?? "#" . $name . "-preview";
$auto_submit = !empty($auto_submit);
$button = $button ?? "default";
$crop = $crop ?? true;
$direct = $direct ?? true;
$default_image = $default_image ?? "";
$size_text = $width . "x" . $height . " px";

echo view("includes/cropbox");
?>
<div class="dropdown image-upload-dropdown <?php echo $button === "icon" ? "image-upload-icon" : "d-inline-block"; ?>" data-auto-submit="<?php echo $auto_submit ? "1" : ""; ?>">
    <?php if ($button === "icon") { ?>
        <button type="button" class="btn image-upload-icon-button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?php echo app_lang("change_photo"); ?>">
            <i data-feather="camera" class="icon-16"></i>
        </button>
    <?php } else { ?>
        <button type="button" class="btn btn-default" data-bs-toggle="dropdown" aria-expanded="false">
            <i data-feather="upload" class="icon-16"></i> <?php echo $button_text ?? app_lang("upload"); ?>
        </button>
    <?php } ?>
    <ul class="dropdown-menu <?php echo $button === "icon" ? "dropdown-menu-end" : ""; ?>">
        <?php if ($crop) { ?>
            <li>
                <a href="#" class="dropdown-item js-image-upload-pick" data-file-input="#<?php echo $name; ?>_file"><i data-feather="crop" class="icon-16 mr10"></i><?php echo app_lang("upload_and_crop"); ?></a>
            </li>
        <?php } ?>
        <?php if ($direct) { ?>
            <li>
                <a href="#" class="dropdown-item js-image-upload-pick" data-file-input="#<?php echo $name; ?>_file_upload"><i data-feather="upload" class="icon-16 mr10"></i><?php echo app_lang("upload") . ($free_size ? "" : " (" . $size_text . ")"); ?></a>
            </li>
        <?php } ?>
        <?php if ($default_image) { ?>
            <li>
                <a href="#" class="dropdown-item js-image-upload-remove" data-default-image="<?php echo esc($default_image, "attr"); ?>" data-preview-container="<?php echo esc($preview, "attr"); ?>"><i data-feather="x" class="icon-16 mr10"></i><?php echo app_lang("remove_picture"); ?></a>
            </li>
        <?php } ?>
    </ul>
    <?php if ($crop) { ?>
        <input id="<?php echo $name; ?>_file" class="hide js-image-upload-crop" type="file" accept="image/png,image/jpeg,image/gif" data-width="<?php echo $width; ?>" data-height="<?php echo $height; ?>" data-preview-container="<?php echo esc($preview, "attr"); ?>" data-input-field="#<?php echo $name; ?>" />
    <?php } ?>
    <?php if ($direct) { ?>
        <input id="<?php echo $name; ?>_file_upload" class="hide js-image-upload-direct" name="<?php echo $name; ?>_file" type="file" accept="image/*" data-preview-container="<?php echo esc($preview, "attr"); ?>" />
    <?php } ?>
    <input type="hidden" id="<?php echo $name; ?>" name="<?php echo $name; ?>" class="js-image-upload-value" value="" />
</div>

<script type="text/javascript">
    //bind once per page, the control can be loaded many times (modals)
    if (!window.appImageUploadInitialized) {
        window.appImageUploadInitialized = true;

        //links, not labels: form label styles break the dropdown items
        $(document).on("click", ".js-image-upload-pick", function(e) {
            e.preventDefault();
            $($(this).attr("data-file-input")).trigger("click");
        });

        $(document).on("change", ".js-image-upload-crop", function() {
            showCropBox(this);
        });

        //an uploaded file: show it in the preview, drop a cropped image chosen before
        $(document).on("change", ".js-image-upload-direct", function() {
            var input = this,
                file = input.files ? input.files[0] : null,
                $wrapper = $(input).closest(".image-upload-dropdown");

            if (!file) {
                return;
            }

            $wrapper.find(".js-image-upload-value").val("");

            if (typeof FileReader == "function" && file.type.indexOf("image/") === 0) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $($(input).attr("data-preview-container")).attr("src", e.target.result);
                };
                reader.readAsDataURL(file);
            }

            if ($wrapper.attr("data-auto-submit")) {
                $(input).closest("form").trigger("submit");
            }
        });

        //back to the default image
        $(document).on("click", ".js-image-upload-remove", function(e) {
            e.preventDefault();
            var $link = $(this);
            $($link.attr("data-preview-container")).attr("src", $link.attr("data-default-image"));
            $link.closest(".image-upload-dropdown").find(".js-image-upload-value").val("remove").trigger("change");
        });

        //a cropped image (data uri): the colons are posted as "~", drop a file uploaded before
        $(document).on("change", ".js-image-upload-value", function() {
            var $input = $(this),
                $wrapper = $input.closest(".image-upload-dropdown");

            $input.val(($input.val() || "").split(":").join("~"));
            $wrapper.find(".js-image-upload-direct").val("");

            if ($input.val() && $wrapper.attr("data-auto-submit")) {
                $input.closest("form").trigger("submit");
            }
        });
    }
</script>
