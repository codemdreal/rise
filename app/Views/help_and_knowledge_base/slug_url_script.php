<?php
//shows the current readable url in the address bar: old <type>/<page>/<id>, <type>/<page>/<id>-<slug> or an old slug → $path (<type>/<page>/<slug>/<id>)
//the page is found by the id only, so old links keep working
$path_parts = explode("/", $path);
?>
<script type="text/javascript">
    (function () {
        var path = <?php echo json_encode($path); ?>,
                urlPattern = new RegExp("\\/" + <?php echo json_encode($path_parts[0] . "/" . $path_parts[1]); ?> + "\\/(?:[^/?#]+\\/)?\\d+(?:-[^/?#]*)?(?=[?#]|$)"),
                currentUrl = window.location.href,
                match = currentUrl.match(urlPattern);

        if (window.history && history.replaceState && match && match[0] !== "/" + path) {
            history.replaceState(null, "", currentUrl.replace(urlPattern, "/" + path));
        }
    })();
</script>
