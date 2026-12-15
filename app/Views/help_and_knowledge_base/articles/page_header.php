<?php
//header of the category and article pages: breadcrumb, title and the manage actions
//$type, $breadcrumbs = array(array("title" => "", "url" => "")), $title, $title_icon (icon tile html), $actions (html)
?>
<div class="help-content-header">
    <div class="d-flex align-items-center">
        <nav aria-label="breadcrumb" class="help-breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo get_uri($type); ?>"><i data-feather='home' class='icon-14 mr5'></i><?php echo app_lang($type); ?></a></li>
                <?php foreach ($breadcrumbs as $breadcrumb) { ?>
                    <li class="breadcrumb-item"><a href="<?php echo $breadcrumb["url"]; ?>"><?php echo $breadcrumb["title"]; ?></a></li>
                <?php } ?>
            </ol>
        </nav>

        <?php if ($actions) { ?>
            <div class="help-content-actions"><?php echo $actions; ?></div>
        <?php } ?>
    </div>

    <?php if ($title) { ?>
        <h1 class="help-content-title">
            <?php if ($title_icon) { ?>
                <?php echo $title_icon; ?>
            <?php } ?>
            <span><?php echo $title; ?></span>
        </h1>
    <?php } ?>
</div>
