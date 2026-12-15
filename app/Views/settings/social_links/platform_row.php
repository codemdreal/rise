<?php
$key = $platform["key"];
$is_custom = !empty($platform["is_custom"]);
?>
<div class="list-group-item social-link-platform-item" data-key="<?php echo esc($key); ?>">
    <input type="hidden" name="platforms[]" value="<?php echo esc($key); ?>" />
    <?php if ($is_custom) { ?>
        <input type="hidden" name="custom_title[<?php echo esc($key); ?>]" value="<?php echo esc($platform["title"]); ?>" />
        <input type="hidden" name="custom_icon[<?php echo esc($key); ?>]" value="<?php echo esc($platform["icon"]); ?>" />
    <?php } ?>

    <span class="move-icon" title="<?php echo app_lang("drag_to_reorder"); ?>"><i data-feather="menu" class="icon-16"></i></span>
    <span class="social-link-platform-icon"><?php echo $social_links->get_icon_html($platform); ?></span>
    <span class="social-link-platform-title">
        <?php echo esc($platform["title"]); ?>
        <?php if ($is_custom) { ?>
            <span class="badge social-link-platform-badge"><?php echo app_lang("custom"); ?></span>
        <?php } ?>
    </span>

    <span class="social-link-platform-actions">
        <?php
        if ($is_custom) {
            echo modal_anchor(get_uri("settings/social_link_platform_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "action-option social-link-platform-edit", "title" => app_lang("edit_custom_link"), "data-post-key" => $key, "data-post-title" => $platform["title"], "data-post-icon_name" => $platform["icon"]));
            echo "<span class='action-option clickable social-link-platform-delete' title='" . app_lang("delete") . "'><i data-feather='x' class='icon-16'></i></span>";
        }
        ?>
        <span class="form-check form-switch mb0">
            <?php echo form_checkbox("enabled[$key]", "1", !empty($platform["enabled"]), "id='social_link_enabled_" . esc($key) . "' class='form-check-input' aria-label='" . esc($platform["title"]) . "'"); ?>
        </span>
    </span>
</div>
