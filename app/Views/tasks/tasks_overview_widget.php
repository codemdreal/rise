<?php
$project_id = isset($project_id) ? $project_id : 0;

//on the project overview, the links open the project's tasks list tab with the same filter
$get_link_attributes = function ($url, $status_id = 0, $priority_id = 0, $deadline = "") use ($project_id) {
    if ($project_id) {
        $filter_url = get_uri("tasks/project_tasks/$project_id/$status_id/$priority_id" . ($deadline ? "/$deadline" : ""));
        return 'href="#" class="text-default js-project-tab-link" data-tab="tasks_list" data-url="' . $filter_url . '"';
    }
    return 'href="' . get_uri($url) . '" class="text-default"';
};
?>
<div class="card bg-white">
    <div class="card-header clearfix">
        <i data-feather="list" class="icon-16"></i> &nbsp;<?php echo $project_id ? app_lang("tasks") : app_lang($type); ?>
    </div>
    <div class="card-body rounded-bottom" id="<?php echo $type; ?>-widget">
        <div class="row">
            <div class="<?php echo $project_id ? "col-5" : "col-md-6"; ?>">
                <canvas id="all-tasks-overview-chart-<?php echo $type; ?>" style="width: 100%; height: 160px;"></canvas>
            </div>
            <div class="<?php echo $project_id ? "col-7" : "col-md-6 pl20"; ?> <?php echo count($task_statuses) > 8 ? "" : "pt-4"; ?>">
                <?php
                foreach ($task_statuses as $task_status) {
                    ?>
                    <a <?php echo $get_link_attributes('tasks/all_tasks/tasks_list/' . $task_status->status_id . "/0/$type", $task_status->status_id); ?>>
                        <div class="pb-2">
                            <div class="color-tag border-circle me-3 wh10" style="background-color: <?php echo $task_status->color; ?>;"></div><?php echo $task_status->key_name ? app_lang($task_status->key_name) : $task_status->title; ?>
                            <span class="strong float-end ps-2" style="color: <?php echo $task_status->color; ?>"><?php echo $task_status->total; ?></span>
                        </div>
                    </a>
                    <?php
                }
                ?>
                <?php if ($expired_tasks) { ?>
                    <a <?php echo $get_link_attributes('tasks/all_tasks/tasks_list/0/0/' . $type . '/expired', 0, 0, "expired"); ?>>
                        <div class="pb-2">
                            <div class="color-tag border-circle me-3 wh10" style="background-color: var(--accent-coral)"></div><?php echo app_lang("expired"); ?>
                            <span class="strong float-end ps-2" style="color: var(--accent-coral)"><?php echo $expired_tasks; ?></span>
                        </div>
                    </a>
                <?php } ?>
            </div>
        </div>
        <div class="<?php echo $project_id ? ($task_priorities ? "border-top pt-3 mt-3" : "") : "position-absolute"; ?> d-flex justify-content-between" <?php echo $project_id ? "" : 'style="bottom: 15px;"'; ?>>
            <?php
            foreach ($task_priorities as $task_priority) {
                ?>
                <span class="<?php echo $project_id ? "" : "me-5"; ?>">
                    <a <?php echo $get_link_attributes('tasks/all_tasks/tasks_list/0/' . $task_priority->priority_id . "/$type", 0, $task_priority->priority_id); ?>>
                        <span title="<?php echo $task_priority->title; ?>"><i data-feather="<?php echo $task_priority->icon; ?>" class="icon-18 me-1" style="color: <?php echo $task_priority->color; ?>"></i><?php echo $task_priority->total; ?></span>
                    </a>
                </span>
                <?php
            }
            ?>
        </div>
    </div>
</div>

<?php
$task_title = array();
$task_data = array();
$task_status_color = array();
foreach ($task_statuses as $task_status) {
    $task_title[] = $task_status->key_name ? app_lang($task_status->key_name) : $task_status->title;
    $task_data[] = $task_status->total;
    $task_status_color[] = $task_status->color;
}
?>
<script type="text/javascript">
    //for task status chart
    var labels = <?php echo json_encode($task_title) ?>;
    var taskData = <?php echo json_encode($task_data) ?>;
    var taskStatuscolor = <?php echo json_encode($task_status_color) ?>;
    var allTasksOverviewChart = document.getElementById("all-tasks-overview-chart-<?php echo $type; ?>");
    new Chart(allTasksOverviewChart, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [
                {
                    data: taskData,
                    backgroundColor: taskStatuscolor,
                    borderWidth: 0
                }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutoutPercentage: 87,
            tooltips: {
                callbacks: {
                    title: function (tooltipItem, data) {
                        return data['labels'][tooltipItem[0]['index']];
                    },
                    label: function (tooltipItem, data) {
                        return "";
                    },
                    afterLabel: function (tooltipItem, data) {
                        var dataset = data['datasets'][0];
                        var percent = Math.round((dataset['data'][tooltipItem['index']] / dataset["_meta"][Object.keys(dataset["_meta"])[0]]['total']) * 100);
                        return '(' + percent + '%)';
                    }
                }
            },
            legend: {
                display: false
            },
            animation: {
                animateScale: true
            }
        }
    });

    <?php if (!$project_id) { ?>
        $(document).ready(function () {
            initScrollbar('#<?php echo $type; ?>-widget', {
                setHeight: 330
            });
        });
    <?php } ?>

</script>