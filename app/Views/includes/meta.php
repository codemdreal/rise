<link rel="manifest" href="<?php echo get_uri('pwa/manifest'); ?>">
<meta id="theme-color-meta-tag" name="theme-color" content="<?php echo get_setting("pwa_theme_color") ? get_setting("pwa_theme_color") : "#1c2026"; ?>">

<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=Edge">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php
//pages can pass $page_meta (ex: store item page): description, canonical_url, image, type
$page_meta = (isset($page_meta) && is_array($page_meta)) ? $page_meta : array();
$meta_description = get_array_value($page_meta, "description");
?>
<meta name="description" content="<?php echo esc($meta_description ? $meta_description : ""); ?>">
<meta name="author" content="Rise contributors">
<link rel="icon" href="<?php echo get_favicon_url(); ?>" />
<link rel="apple-touch-icon" href="<?php echo get_pwa_icon_url(); ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?php echo esc(get_pwa_short_name()); ?>">

<title>
    <?php
    $router = service('router');
    $controller_name = strtolower(get_actual_controller_name($router));
    $app_title = get_setting('app_title');
    $title = $app_title;

    if (strpos(app_lang($controller_name), '.') === false) {
        $title = app_lang($controller_name) . " | " . $app_title;
    }
    if (isset($custom_page_title)) {
        $title = $custom_page_title . " | " . $app_title;
    }

    echo $title;
    ?>
</title>

<?php
$canonical_url = get_array_value($page_meta, "canonical_url");
if ($canonical_url) {
    $meta_image = get_array_value($page_meta, "image");
    ?>
    <link rel="canonical" href="<?php echo esc($canonical_url); ?>" />
    <meta property="og:type" content="<?php echo esc(get_array_value($page_meta, "type") ? get_array_value($page_meta, "type") : "website"); ?>" />
    <meta property="og:site_name" content="<?php echo esc(get_setting("app_title")); ?>" />
    <meta property="og:title" content="<?php echo isset($custom_page_title) ? $custom_page_title : esc(get_setting("app_title")); ?>" />
    <meta property="og:url" content="<?php echo esc($canonical_url); ?>" />
    <?php if ($meta_description) { ?>
        <meta property="og:description" content="<?php echo esc($meta_description); ?>" />
    <?php } ?>
    <?php if ($meta_image) { ?>
        <meta property="og:image" content="<?php echo esc($meta_image); ?>" />
    <?php } ?>
    <meta name="twitter:card" content="<?php echo $meta_image ? "summary_large_image" : "summary"; ?>" />
<?php } ?>
