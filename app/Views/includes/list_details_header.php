<?php
//header of the details pane of a list/details page (.list-details-view): title, subtitle and an actions menu
//the back arrow (phones only) returns to the list
$subtitle = $subtitle ?? "";
$menu_items = $menu_items ?? array(); //html of each dropdown item
?>
<div class="list-details-header">
    <a href="javascript:;" class="list-details-back js-list-details-back" title="<?php echo app_lang("back"); ?>"><i data-feather="chevron-left" class="icon-18"></i></a>
    <div class="list-details-header-content">
        <div class="list-details-title"><?php echo $title; ?></div>
        <?php if ($subtitle) { ?>
            <div class="list-details-subtitle text-off"><?php echo $subtitle; ?></div>
        <?php } ?>
    </div>
    <?php if ($menu_items) { ?>
        <div class="list-details-actions dropdown">
            <div class="action-option" data-bs-toggle="dropdown" aria-expanded="true">
                <i data-feather="more-horizontal" class="icon-16"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end" role="menu">
                <?php foreach ($menu_items as $menu_item) { ?>
                    <li role="presentation"><?php echo $menu_item; ?></li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>
</div>
