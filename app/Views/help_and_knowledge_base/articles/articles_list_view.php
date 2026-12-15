<?php
$type = $category_info->type;

$breadcrumbs = array();
if ($category_info->parent_id && $category_info->parent_title) {
    $breadcrumbs[] = array("title" => $category_info->parent_title, "url" => get_help_category_url($type, $category_info->parent_id, $category_info->parent_title));
}

$actions = "";
if (isset($can_manage_help_and_kb) && $can_manage_help_and_kb) {
    $actions .= anchor(get_uri("help/" . $type . "_articles"), "<i data-feather='book-open' class='icon-16'></i> " . app_lang('articles'), array("class" => "btn btn-default", "title" => app_lang('articles')));
    $actions .= anchor(get_uri("help/" . $type . "_categories"), "<i data-feather='codepen' class='icon-16'></i> " . app_lang('categories'), array("class" => "btn btn-default", "title" => app_lang('categories')));
    $actions .= modal_anchor(get_uri("help/category_modal_form/" . $type), "<i data-feather='edit' class='icon-16'></i>", array("class" => "action-option", "title" => app_lang('edit_category'), "data-post-id" => $category_info->id));
}

//the banner image usually shows the title
echo view("help_and_knowledge_base/articles/page_header", array(
    "type" => $type,
    "breadcrumbs" => $breadcrumbs,
    "title" => $category_info->banner_image ? "" : $category_info->title,
    "title_icon" => get_help_category_icon($category_info),
    "actions" => $actions
));
?>

<?php if ($category_info->description) { ?>
    <div class="help-content-description"><?php echo custom_nl2br(process_images_from_content($category_info->description)); ?></div>
<?php } ?>

<?php if ($sub_categories) { ?>
    <div class="help-sub-category-grid">
        <?php foreach ($sub_categories as $sub_category) { ?>
            <a href="<?php echo get_help_category_url($type, $sub_category->id, $sub_category->title); ?>" class="help-sub-category-card">
                <?php echo get_help_category_icon($sub_category); ?>
                <span class="help-category-heading">
                    <span class="help-category-title"><?php echo $sub_category->title; ?></span>
                    <span class="help-category-count"><?php echo $sub_category->total_articles . " " . app_lang("articles"); ?></span>
                </span>
            </a>
        <?php } ?>
    </div>
<?php } ?>

<?php
echo view("help_and_knowledge_base/articles/article_links", array("articles" => $articles, "type" => $type, "heading" => ""));

if (!$articles && !$sub_categories) {
    echo "<div class='help-empty-state'><i data-feather='file-text' class='icon-32'></i><div>" . app_lang("no_result_found") . "</div></div>";
}

echo view("help_and_knowledge_base/articles/article_links", array("articles" => $related_articles, "type" => $type, "heading" => app_lang("related_articles")));
?>

<?php echo view("help_and_knowledge_base/slug_url_script", array("path" => get_help_page_path($type, "category", $category_info->id, $category_info->title))); ?>
