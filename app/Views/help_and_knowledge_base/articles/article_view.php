<?php
$breadcrumbs = array();
if ($article_info->category_parent_id && $article_info->parent_category_title) {
    $breadcrumbs[] = array("title" => $article_info->parent_category_title, "url" => get_help_category_url($article_info->type, $article_info->category_parent_id, $article_info->parent_category_title));
}
$breadcrumbs[] = array("title" => $article_info->category_title, "url" => get_help_category_url($article_info->type, $article_info->category_id, $article_info->category_title));

$actions = "";
if (isset($can_manage_help_and_kb) && $can_manage_help_and_kb) {
    $actions .= anchor(get_uri("help/" . $type . "_articles"), "<i data-feather='book-open' class='icon-16'></i> " . app_lang('articles'), array("class" => "btn btn-default", "title" => app_lang('articles')));
    $actions .= anchor(get_uri("help/article_form/" . $type . "/" . $article_info->id), "<i data-feather='edit' class='icon-16'></i>", array("class" => "action-option", "title" => app_lang('edit_article')));
}

echo view("help_and_knowledge_base/articles/page_header", array(
    "type" => $article_info->type,
    "breadcrumbs" => $breadcrumbs,
    "title" => $article_info->title,
    "title_icon" => "",
    "actions" => $actions
));

//used in the class attribute: drop the characters which can break it (quotes, <, >, white spaces)
$category_class = preg_replace('/["\'<>\s]+/', '', str_replace(' ', '-', strtolower((string) $article_info->category_title)));
?>

<div id="help-page-view-content-area" class="article-category-<?php echo $category_class; ?> <?php echo $article_label_classes; ?>">
    <div class="help-article-body">
        <?php echo process_images_from_content($article_info->description); ?>
    </div>

    <?php
    if ($article_info->files) {
        $files = unserialize($article_info->files);
        $total_files = count($files);

        if ($total_files) {
            $download_caption = app_lang('download');
            if ($total_files > 1) {
                $download_caption = sprintf(app_lang('download_files'), $total_files);
            }
    ?>
            <div class="help-article-files">
                <?php echo view("includes/timeline_preview", array("files" => $files)); ?>
                <?php echo anchor(get_uri($article_info->type . "/download_files/" . $article_info->id), "<i data-feather='download' class='icon-16'></i> " . $download_caption, array("class" => "btn btn-default", "title" => $download_caption)); ?>
            </div>
    <?php
        }
    }
    ?>
</div>

<?php if ($article_info->type == "knowledge_base" && !$article_info->article_helpful_status) { ?>
    <div class="help-article-feedback">
        <div class="feedback-section">
            <span class="help-feedback-question"><?php echo app_lang("was_this_article_helpful"); ?></span>
            <span class="help-feedback-buttons">
                <?php echo js_anchor("<i data-feather='thumbs-up' class='icon-16'></i> " . app_lang('yes'), array("class" => "btn btn-default article_vote_button", "data-action-url" => get_uri($article_info->type . "/article_helpful_status/" . $article_info->id . "/yes"), "data-article-id" => "$article_info->id", "data-feedback-status" => "yes")); ?>
                <?php echo js_anchor("<i data-feather='thumbs-down' class='icon-16'></i> " . app_lang('no'), array("class" => "btn btn-default article_vote_button", "data-action-url" => get_uri($article_info->type . "/article_helpful_status/" . $article_info->id . "/no"), "data-article-id" => "$article_info->id", "data-feedback-status" => "no")); ?>
            </span>
        </div>

        <div id="article-feedback-reason" class="hide">
            <div class="help-feedback-question mb-2"><?php echo app_lang("how_can_we_improve_this_article"); ?></div>
            <textarea id="article-feedback-text" class="form-control mb-2" rows="3" maxlength="1000" placeholder="<?php echo app_lang("how_can_we_improve_this_article"); ?>"></textarea>
            <button type="button" id="article-feedback-send" class="btn btn-default mr5"><i data-feather='send' class='icon-16'></i> <?php echo app_lang("send"); ?></button>
            <button type="button" id="article-feedback-skip" class="btn btn-default"><?php echo app_lang("skip"); ?></button>
        </div>
    </div>
<?php } ?>

<?php
echo view("help_and_knowledge_base/articles/article_links", array("articles" => isset($related_articles) ? $related_articles : array(), "type" => $article_info->type, "heading" => app_lang("related_articles")));
?>

<?php
if ($article_info->description && preg_match('/<textarea[^>]*class=["\'][^"\']*xml-code-view[^"\']*["\'][^>]*>/i', $article_info->description) === 1) {
    load_css(array(
        "assets/js/codemirror/codemirror.min.css",
        "assets/js/codemirror/material.min.css",

    ));

    load_js(array(
        "assets/js/codemirror/codemirror.min.js",
        "assets/js/codemirror/xml.min.js",
        "assets/js/codemirror/matchbrackets.min.js",
        "assets/js/codemirror/closebrackets.min.js",
    ));
?>
    <script type="text/javascript">
        $(document).ready(function() {
            $("textarea.xml-code-view").each(function() {
                var editor = CodeMirror.fromTextArea(this, {
                    mode: "xml",
                    theme: "material",
                    lineNumbers: true,
                    matchBrackets: true,
                    autoCloseBrackets: true,
                    readOnly: true
                });
                editor.setSize(null, "500px");
            });
        });
    </script>
<?php
}

?>
<?php echo view("help_and_knowledge_base/slug_url_script", array("path" => get_help_page_path($article_info->type, "view", $article_info->id, $article_info->title))); ?>
