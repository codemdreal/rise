<div id="page-content" class="page-wrapper clearfix dashboard-edit-section">

    <div class="dashboard-editor">
        <div id="widget-container-area">
            <?php echo view("dashboards/custom_dashboards/edit/widgets") ?>
        </div>

        <div id="widget-row-container">
            <div class="card mb0">

                <?php echo form_open(get_uri("dashboard/save"), array("id" => "dashboard-form", "class" => "general-form", "role" => "form")); ?>

                <input type="hidden" name="data" id="widgets-data" value=""/>
                <input type="hidden" name="id" value="<?php echo $dashboard_info->id; ?>" />
                <input type="hidden" name="title" value="<?php echo $dashboard_info->title; ?>" />
                <input type="hidden" name="color" value="<?php echo $dashboard_info->color; ?>" />

                <div class="page-title clearfix">
                    <h4><?php echo app_lang("edit_dashboard") . ": " . $dashboard_info->title; ?></h4>

                    <div class="title-button-group">
                        <button id="save-and-show-button" class="btn btn-default"><span data-feather="eye" class="icon-16"></span> <?php echo app_lang("save_and_show"); ?></button>
                        <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang("save"); ?></button>
                    </div>
                </div>

                <div class="card-body" id="widget-row-area">
                    <?php echo view("dashboards/custom_dashboards/edit/dashboard_rows") ?>
                </div>
                <?php echo form_close(); ?>

            </div>
        </div>
    </div>

</div>

<?php echo view("dashboards/helper_js"); ?>

<script>
    $(document).ready(function () {
        initDashboardEditor();

        $("#dashboard-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 10000});
            }
        });

        //save and show
        $("#save-and-show-button").click(function () {
            $(this).trigger("submit");

            setTimeout(function () {
                window.location = "<?php echo get_uri("dashboard/view/" . $dashboard_info->id); ?>";
            }, 300);
        });
    });

</script>
