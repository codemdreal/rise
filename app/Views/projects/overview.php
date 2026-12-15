<div class="clearfix">

    <div class="row">
        <div class="col-md-6">
            <div class="row">
                <div class="col-xxl-6 col-12">
                    <?php echo view("projects/project_progress_chart_info"); ?>
                </div>
                <div class="col-xxl-6 col-12">
                    <?php echo view("tasks/tasks_overview_widget", array("type" => "project_tasks_overview")); ?>
                </div>

                <?php if (get_setting('module_project_timesheet')) { ?>
                    <div class="col-md-12 col-sm-12">
                        <?php echo view("projects/widgets/total_hours_worked_widget"); ?>
                    </div>
                <?php } ?>

                <div class="col-md-12 col-sm-12 project-custom-fields">
                    <?php echo view('projects/custom_fields_list', array("custom_fields_list" => $custom_fields_list)); ?>
                </div>

                <?php if ($project_info->estimate_id) { ?>
                    <div class="col-md-12 col-sm-12">
                        <?php echo view("projects/estimates/index"); ?>
                    </div>
                <?php } ?>

                <?php if ($project_info->order_id) { ?>
                    <div class="col-md-12 col-sm-12">
                        <?php echo view("projects/orders/index"); ?>
                    </div>
                <?php } ?>

                <?php if ($project_info->proposal_id) { ?>
                    <div class="col-md-12 col-sm-12">
                        <?php echo view("projects/proposals/index"); ?>
                    </div>
                <?php } ?>

                <?php if ($can_add_remove_project_members) { ?>
                    <div class="col-md-12 col-sm-12">
                        <?php echo view("projects/project_members/index"); ?>
                    </div>
                <?php } ?>

                <?php if ($can_access_clients && $project_info->project_type === "client_project") { ?>
                    <div class="col-md-12 col-sm-12">
                        <?php echo view("projects/client_contacts/index"); ?>
                    </div>
                <?php } ?>

                <div class="col-md-12 col-sm-12">
                    <?php echo view("projects/project_description"); ?>
                </div>

            </div>
        </div>
        <div class="col-md-6">
            <div class="card project-activity-section">
                <div class="card-header">
                    <h4><?php echo app_lang('activity'); ?></h4>
                </div>
                <?php echo view("projects/history/index"); ?>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        //open the related project tab (ex. tasks list) from the overview
        $(".js-project-tab-link").each(function () {
            var $link = $(this),
                    $tab = $("#project-tabs [data-bs-target='#project-" + $link.attr("data-tab") + "-section']");

            if ($tab.length) {
                $link.on("click", function (e) {
                    e.preventDefault();

                    var filterUrl = $link.attr("data-url");
                    if (filterUrl) {
                        //reload the tab with the link's filter, then keep the tab's own url
                        var tabUrl = $tab.attr("href");
                        $($tab.attr("data-bs-target")).html("");
                        $tab.attr("href", filterUrl).trigger("click").attr("href", tabUrl);
                    } else {
                        $tab.trigger("click");
                    }
                });
            } else {
                //the tab is not available for this user
                $link.contents().unwrap();
            }
        });
    });
</script>
