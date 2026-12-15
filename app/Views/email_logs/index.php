<?php echo get_reports_topbar(); ?>

<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <div class="page-title clearfix">
            <h4><?php echo app_lang("email_logs"); ?></h4>
        </div>
        <div class="table-responsive">
            <table id="email-log-table" class="display" cellspacing="0" width="100%">
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#email-log-table").appTable({
            source: '<?php echo_uri("email_logs/list_data") ?>',
            serverSide: true,
            order: [[0, "desc"]],
            filterDropdown: [
                {name: "status", class: "w150", options: <?php
                    echo json_encode(array(
                        array("id" => "", "text" => "- " . app_lang("status") . " -"),
                        array("id" => "sent", "text" => app_lang("sent")),
                        array("id" => "failed", "text" => app_lang("failed")),
                        array("id" => "pending", "text" => app_lang("pending"))
                    ));
                    ?>},
                {name: "context", class: "w200", options: <?php echo $contexts_dropdown; ?>}
            ],
            rangeDatepicker: [{startDate: {name: "start_date", value: ""}, endDate: {name: "end_date", value: ""}, showClearButton: true, label: "<?php echo app_lang("date"); ?>", ranges: ['today', 'yesterday', 'this_month', 'last_month', 'this_year', 'last_year']}],
            selectionHandler: {batchDeleteUrl: "<?php echo get_uri("email_logs/delete"); ?>"},
            columns: [
                {visible: false, searchable: false, order_by: "created_at"},
                {title: "<?php echo app_lang("date"); ?>", "iDataSort": 0, order_by: "created_at", "class": "w150"},
                {title: "<?php echo app_lang("to"); ?>", order_by: "to_email", "class": "text-break"},
                {title: "<?php echo app_lang("subject"); ?>", order_by: "subject", "class": "all"},
                {title: "<?php echo app_lang("related_to"); ?>", order_by: "context"},
                {title: "<?php echo app_lang("status"); ?>", order_by: "status", "class": "w100"},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w100"}
            ],
            printColumns: [1, 2, 3, 4, 5],
            xlsColumns: [1, 2, 3, 4, 5]
        });
    });
</script>
