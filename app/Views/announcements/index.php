<div id="page-content" class="page-wrapper clearfix">
    <div class="card announcements-page">
        <div class="page-title clearfix">
            <h1><?php echo app_lang('announcements'); ?></h1>
            <div class="title-button-group">
                <?php
                if ($show_add_button) {
                    echo anchor(get_uri("announcements/form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_announcement'), array("class" => "btn btn-default", "title" => app_lang('add_announcement')));
                };
                ?>
            </div>
        </div>
        <?php $is_client = $login_user->user_type === "client"; ?>
        <div class="table-responsive">
            <table id="announcement-table" class="display <?php echo $is_client ? "no-thead no-hover hide-dtr-control announcement-list-table" : ""; ?>" cellspacing="0" width="100%">
            </table>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function () {
        //clients: one column of row cards (title, date and view link inside), no header, no print
        var isClient = <?php echo $is_client ? "true" : "false"; ?>,
                showOption = <?php echo (!$is_client && $show_option) ? "true" : "false"; ?>;

        $("#announcement-table").appTable({
            source: '<?php echo_uri("announcements/list_data") ?>',
            //clients: no header to sort by → keep the server order (newest start date, then newest id; a desc sort here reversed same-date rows)
            order: isClient ? [] : [[2, "desc"]],
            columns: [
                {title: '<?php echo app_lang("title") ?>', "class": "all"},
                {visible: !isClient, title: '<?php echo app_lang("created_by") ?>'},
                {visible: false, searchable: false},
                {visible: !isClient, title: '<?php echo app_lang("start_date") ?>', "iDataSort": 2},
                {visible: false, searchable: false},
                {visible: !isClient, title: '<?php echo app_lang("end_date") ?>', "iDataSort": 4},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w100", visible: showOption}
            ],
            columnShowHideOption: !isClient,
            stateSave: !isClient, //a saved state of the old client table would show the hidden date columns again
            printColumns: isClient ? [] : [0, 1, 3, 5]
        });
    });
</script>
