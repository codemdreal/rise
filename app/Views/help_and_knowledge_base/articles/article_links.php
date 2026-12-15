<?php
//list of article links: $articles (id, title), $type, optional $heading
if ($articles) {
?>
    <div class="help-article-section">
        <?php if (isset($heading) && $heading) { ?>
            <h4 class="help-section-title"><?php echo $heading; ?></h4>
        <?php } ?>

        <div class="help-article-list">
            <?php
            foreach ($articles as $article) {
                echo anchor(get_help_article_url($type, $article->id, $article->title), "<i data-feather='file-text' class='icon-16 help-article-icon'></i><span class='help-article-title'>" . $article->title . "</span><i data-feather='chevron-right' class='icon-16 help-article-arrow'></i>", array("class" => "help-article-link"));
            }
            ?>
        </div>
    </div>
<?php } ?>
