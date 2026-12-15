<script>
    //wishlist heart (store cards + item page): visitors go to the sign in page and come back, client contacts add/remove the item
    $(document).ready(function() {
        $("body").on("click", ".store-wishlist-btn", function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $button = $(this),
                itemId = $button.attr("data-item_id");

            if ($button.attr("data-mode") === "visitor") {
                window.location.href = "<?php echo get_uri("signin"); ?>?redirect=" + encodeURIComponent(window.location.href.split("#")[0]);
                return;
            }

            if ($button.hasClass("loading")) {
                return;
            }

            $button.addClass("loading");
            appAjaxRequest({
                url: "<?php echo get_uri('store/toggle_wishlist'); ?>",
                data: {item_id: itemId},
                type: 'POST',
                dataType: 'json',
                success: function(response) {
                    $button.removeClass("loading");
                    if (response.success) {
                        //the item can be in the featured section and in the grid
                        $(".store-wishlist-btn[data-item_id='" + itemId + "']")
                                .toggleClass("active", response.wishlisted)
                                .attr({"title": response.title, "aria-label": response.title, "aria-pressed": response.wishlisted ? "true" : "false"});
                    } else {
                        appAlert.error(response.message);
                    }
                },
                error: function() {
                    $button.removeClass("loading");
                }
            });
        });
    });
</script>
