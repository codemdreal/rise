<div id="page-content" class="page-wrapper clearfix help-page-container <?php echo "main_" . $type ?>">
    <div class="view-container-large">

        <div class="help-hero">
            <?php if (isset($can_manage_help_and_kb) && $can_manage_help_and_kb) { ?>
                <div class="help-hero-actions">
                    <?php echo anchor("help/{$type}_articles", "<i data-feather='book-open' class='icon-16'></i> " . app_lang("articles"), array("class" => "btn btn-default")) ?>
                    <?php echo anchor("help/{$type}_categories", "<i data-feather='codepen' class='icon-16'></i> " . app_lang("categories"), array("class" => "btn btn-default")) ?>
                </div>
            <?php } ?>

            <div class="help-search-box-container">
                <h2><?php echo ($type === "knowledge_base") ? app_lang("how_can_we_help") : app_lang("help_page_title"); ?></h2>
                <?php echo view("help_and_knowledge_base/search_box", array("type" => $type)); ?>
            </div>
        </div>

        <div class="help-category-grid">
            <?php foreach ($categories as $category) { ?>
                <div class="card help-category-card">
                    <div class="d-flex align-items-start">
                        <?php echo get_help_category_icon($category); ?>
                        <div class="help-category-heading">
                            <a href="<?php echo get_help_category_url($type, $category->id, $category->title); ?>" class="help-category-title stretched-link"><?php echo $category->title; ?></a>
                            <div class="help-category-count"><?php echo $category->total_articles . " " . app_lang("articles"); ?></div>
                        </div>
                    </div>

                    <?php if ($category->description) { ?>
                        <div class="help-category-description"><?php echo custom_nl2br(process_images_from_content($category->description)); ?></div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
