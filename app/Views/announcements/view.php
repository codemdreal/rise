<div id="page-content" class="page-wrapper clearfix">
    <div class="view-container announcement-view">
        <div class="mb15">
            <?php echo anchor(get_uri("announcements"), "<i data-feather='arrow-left' class='icon-16'></i> " . app_lang("announcements"), array("class" => "announcement-back")); ?>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="announcement-view-header">
                    <?php echo view("announcements/announcement_icon", array("icon_class" => "announcement-icon-lg")); ?>
                    <div class="flex-grow-1 min-w-0">
                        <h1 class="announcement-view-title"><?php echo esc($announcement->title); ?></h1>
                        <div class="announcement-view-meta">
                            <?php if ($show_author) { ?>
                                <span class="d-inline-flex align-items-center">
                                    <span class="avatar avatar-xxs mr5"><img src="<?php echo get_avatar($announcement->created_by_avatar); ?>" alt="..." /></span>
                                    <?php echo get_team_member_profile_link($announcement->created_by, esc($announcement->created_by_user)); ?>
                                </span>
                            <?php } ?>
                            <span class="d-inline-flex align-items-center" title="<?php echo app_lang($can_edit ? "start_date" : "date"); ?>">
                                <i data-feather="calendar" class="icon-14 mr5"></i>
                                <?php
                                echo format_to_date($announcement->start_date, false);
                                if ($can_edit) {
                                    echo " – " . format_to_date($announcement->end_date, false);
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    <?php
                    if ($can_edit) {
                        echo anchor(get_uri("announcements/form/" . $announcement->id), "<i data-feather='edit' class='icon-16'></i>", array("class" => "action-option align-self-start flex-shrink-0", "title" => app_lang("edit_announcement")));
                    }
                    ?>
                </div>

                <div class="help-article-body announcement-view-content">
                    <?php echo process_images_from_content($announcement->description); ?>
                </div>

                <?php
                $files = $announcement->files ? unserialize($announcement->files) : array();
                $total_files = is_array($files) ? count($files) : 0;
                if ($total_files) {
                    $download_caption = $total_files > 1 ? sprintf(app_lang('download_files'), $total_files) : app_lang('download');
                    ?>
                    <div class="announcement-view-files">
                        <div class="d-flex align-items-center mb10">
                            <strong class="flex-grow-1"><i data-feather="paperclip" class="icon-16 mr5"></i><?php echo app_lang("files"); ?></strong>
                            <?php echo anchor(get_uri("announcements/download_announcement_files/" . $announcement->id), "<i data-feather='download' class='icon-16 mr5'></i>" . $download_caption, array("class" => "btn btn-default btn-sm", "title" => $download_caption)); ?>
                        </div>
                        <?php echo view("includes/timeline_preview", array("files" => $files)); ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
