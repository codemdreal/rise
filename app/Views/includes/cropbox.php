<?php
load_js(array(
    "assets/js/cropbox/cropbox-min.js"
));
?>
<div class="modal fade" id="cropModal" tabindex="-1" role="dialog" aria-labelledby="cropModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="crop-box">
                    <div class="thumb-box"></div>
                    <div class="spinner" style="display: none">Loading...</div>
                </div>
            </div>
            <div class="modal-footer clearfix">
                <button id="image-zoomout-button" type="button" class="btn btn-default float-start mr10"><i data-feather="minus" class="icon-16"></i></button>
                <button id="image-zoomin-button" type="button" class="btn btn-default float-start"><i data-feather="plus" class="icon-16"></i></button>

                <button type="button" class="btn btn-default close-cropbox-modal"> <i data-feather="x" class="icon-16"></i> <?php echo app_lang("close"); ?></button>
                <button id="image-crop-button" type="button" class="btn btn-primary close-cropbox-modal"> <i data-feather="check-circle" class="icon-16"></i> <?php echo app_lang("crop"); ?></button>
            </div>
        </div>
    </div>
</div>


<script type="text/javascript">
    //the crop box can be included more than once (page + modal): keep one in the body, set it up only once
    (function() {
        var $cropModals = $("[id=cropModal]"),
            $readyCropModal = $cropModals.filter(".js-cropbox-ready");

        if ($readyCropModal.length) {
            $cropModals.not($readyCropModal).remove();
            return;
        }

        $cropModals.not(":first").remove();
        $cropModals.first().addClass("js-cropbox-ready").appendTo("body");

        var options = {
            thumbBox: '.thumb-box',
            spinner: '.spinner',
            imgSrc: ''
        };
        var cropper = $('.crop-box').cropbox(options),
            freeSize = false; //no fixed size (logos): the crop frame fits the image, saved at the image's own size

        //the plugin binds the drag/zoom events on every new image: drop the old ones, else they add up
        var createCropper = function() {
            $('.crop-box').off("mousedown mousemove mousewheel DOMMouseScroll");
            cropper = $('.crop-box').cropbox(options);
        };

        //free size: a frame with the image's shape that fits the crop area, the whole image shown in it
        var fitFreeSizeFrame = function() {
            var $box = $('.crop-box'),
                imageWidth = cropper.image.width,
                imageHeight = cropper.image.height;
            if (!cropper.image.complete || !imageWidth || !imageHeight) {
                setTimeout(fitFreeSizeFrame, 100); //big image still loading
                return;
            }

            var fit = Math.min(($box.width() - 40) / imageWidth, ($box.height() - 40) / imageHeight),
                width = Math.round(imageWidth * fit),
                height = Math.round(imageHeight * fit);

            $(options.thumbBox).css({
                "width": width + "px",
                "height": height + "px",
                "margin-top": (height / 2) * -1 + "px",
                "margin-left": (width / 2) * -1 + "px"
            });

            //zoomOut multiplies the ratio by 0.9 and redraws
            cropper.ratio = fit / 0.9;
            cropper.zoomOut();
        };

        //free size: the plugin draws the frame at screen size, draw it again at the image's size (max 1200px wide)
        var getFreeSizeDataURL = function() {
            var $box = $('.crop-box'),
                $thumb = $(options.thumbBox),
                position = $box.css("background-position").split(" "),
                scale = Math.min(1 / cropper.ratio, 1200 / $thumb.width()),
                canvas = document.createElement("canvas");

            canvas.width = Math.round($thumb.width() * scale);
            canvas.height = Math.round($thumb.height() * scale);
            canvas.getContext("2d").drawImage(cropper.image,
                (parseInt(position[0]) - $box.width() / 2 + $thumb.width() / 2) * scale,
                (parseInt(position[1]) - $box.height() / 2 + $thumb.height() / 2) * scale,
                cropper.image.width * cropper.ratio * scale,
                cropper.image.height * cropper.ratio * scale);

            return canvas.toDataURL("image/png");
        };

        window.showCropBox = function(element) {
            var $selector = $(element),
                file = element.files ? element.files[0] : "";
            if (file) {
                var height = Number($selector.attr("data-height") || 200),
                    width = Number($selector.attr("data-width") || 200),
                    previewCntainer = $selector.attr('data-preview-container'),
                    inputField = $selector.attr('data-input-field');
                $('#image-crop-button').attr('data-preview-container', previewCntainer);
                $('#image-crop-button').attr('data-input-field', inputField);
                appLoader.show();
                var fileTypes = ["image/jpeg", "image/png", "image/gif"];
                if (fileTypes.indexOf(file.type) === -1) {
                    appAlert.error("<?php echo app_lang("invalid_file_type"); ?>");
                    appLoader.hide();
                    return false;
                } else if (file.size / 1024 > 3072) {
                    appAlert.error("<?php echo app_lang("max_file_size_3mb_message"); ?>");
                    appLoader.hide();
                    return false;
                }

                freeSize = !width || !height;
                if (freeSize) {
                    width = 200;
                    height = 200;
                }

                if (typeof FileReader == 'function') {
                    $(options.thumbBox).css({
                        "width": width + "px",
                        "height": height + "px",
                        "margin-top": (height / 2) * -1 + "px",
                        "margin-left": (width / 2) * -1 + "px"
                    });
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        options.imgSrc = e.target.result;
                        createCropper();
                    };
                    reader.readAsDataURL(file);

                    if (Number(width) > 500) {
                        $("#cropModal").find(".modal-dialog").addClass("modal-lg");
                    }

                    if (Number(height) > 400) {
                        $("#cropModal").find(".crop-box").css("height", Number(height) + 40 + "px");
                    }

                    if (Number(height) > 500) {
                        $("#cropModal").find(".modal-body").css("height", height + "px");
                    }

                    setTimeout(function() {
                        var cropModal = new bootstrap.Modal($('#cropModal')[0]);
                        cropModal.show();

                        var modalBackdrop = $('.modal-backdrop').last();
                        if (modalBackdrop.length) {
                            modalBackdrop.css('z-index', '1056');
                        }

                        $('#cropModal').css('z-index', '1060');

                        setTimeout(function() {
                            if (freeSize) {
                                fitFreeSizeFrame();
                            } else {
                                cropper.zoomIn();
                                cropper.zoomOut();
                            }
                            appLoader.hide();
                        }, 500);
                    }, 500);
                    $selector.val("");
                } else {
                    //FileReader is not supported....
                }
            }
        };

        $(document).ready(function() {
            $('#image-crop-button').on('click', function() {
                var img = freeSize ? getFreeSizeDataURL() : cropper.getDataURL(),
                    previewCntainer = $(this).attr('data-preview-container'),
                    inputField = $(this).attr('data-input-field');
                $(previewCntainer).attr("src", img);
                $(inputField).val(img).trigger("change");
            });
            $('#image-zoomin-button').on('click', function() {
                cropper.zoomIn();
            });
            $('#image-zoomout-button').on('click', function() {
                cropper.zoomOut();
            });

            //opened over another modal (e.g. a form): keep the page locked for that one
            $('#cropModal').on('hidden.bs.modal', function() {
                if ($('.modal.show').length) {
                    $('body').addClass('modal-open');
                }
            });

            $('.close-cropbox-modal').on('click', function() {
                var cropModalInstance = bootstrap.Modal.getInstance($('#cropModal')[0]);
                cropModalInstance.hide();
            });
        });
    })();
</script>