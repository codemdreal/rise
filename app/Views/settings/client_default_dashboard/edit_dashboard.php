<div id="page-content" class="page-wrapper clearfix dashboard-edit-section">

    <div class="dashboard-editor">
        <div id="widget-container-area">
            <?php echo view("dashboards/custom_dashboards/edit/widgets", array("view_type" => "client")) ?>
        </div>

        <div id="widget-row-container">
            <div class="card mb0">

                <?php echo form_open(get_uri("dashboard/save_client_default_dashboard"), array("id" => "dashboard-form", "class" => "general-form", "role" => "form")); ?>

                <input type="hidden" name="data" id="widgets-data" value="" />

                <div class="page-title clearfix">
                    <h4><?php echo app_lang("edit_dashboard"); ?></h4>

                    <div class="title-button-group">
                        <?php echo anchor(get_uri("dashboard/client_default_dashboard"), "<span data-feather='x' class='icon-16'></span> " . app_lang("cancel"), array("class" => "btn btn-default")); ?>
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
    $(document).ready(function() {
        initDashboardEditor();

        $("#dashboard-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });
                window.location = "<?php echo get_uri("dashboard/client_default_dashboard"); ?>";
            }
        });
    });
</script>
