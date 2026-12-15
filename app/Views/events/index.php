<?php
load_css(array(
    "assets/js/fullcalendar/fullcalendar.min.css"
));

load_js(array(
    "assets/js/fullcalendar/fullcalendar.min.js",
    "assets/js/fullcalendar/locales-all.min.js"
));

$client = "";
if (isset($client_id)) {
    $client = $client_id;
}

$is_mobile = isset($is_mobile) ? $is_mobile : false;
$view_type = isset($view_type) ? $view_type : "";
?>
<div id="page-content<?php echo $client; ?>" class="page-wrapper<?php echo $client; ?> clearfix">
    <div class="card xs-full-width-button">
        <?php if ($is_mobile) { ?>
            <div class="card-header">
                <span class="fw-bold mt-1 d-inline-block"><i data-feather="calendar" class="icon-16"></i> &nbsp;<?php echo app_lang("events"); ?></span>
                <div class="float-end">
                    <?php echo modal_anchor(get_uri("events/modal_form"), "<i data-feather='plus' class='icon-16'></i> " . app_lang('add_event'), array("class" => "mr5", "title" => app_lang('add_event'), "data-post-client_id" => $client)); ?>

                    <?php if ($view_type) { ?>
                        <?php echo view("clients/layout_settings_dropdown", array("view_type" => $view_type, "context" => "client_details_events")); ?>
                    <?php } ?>
                </div>
            </div>
            <?php if ($calendar_filter_dropdown) { ?>
                <div id="calendar-filter-dropdown" class="float-start hide"></div>
            <?php } ?>
        <?php } else { ?>
            <div class="page-title clearfix">
                <h1><?php echo app_lang('event_calendar'); ?></h1>
                <div class="title-button-group custom-toolbar events-title-button">
                    <?php
                    if ($view_type) {
                        echo view("clients/layout_settings_dropdown", array("view_type" => $view_type, "context" => "client_details_events"));
                    }
                    ?>

                    <?php
                    echo form_input(array(
                        "id" => "event-labels-dropdown",
                        "name" => "event-labels-dropdown",
                        "class" => "select2 w200 mr10 float-start mt15"
                    ));
                    ?>

                    <?php if ($calendar_filter_dropdown) { ?>
                        <div id="calendar-filter-dropdown" class="float-start <?php echo (count($calendar_filter_dropdown) == 1) ? "hide" : ""; ?>"></div>
                    <?php } ?>

                    <?php echo modal_anchor(get_uri("labels/modal_form"), "<i data-feather='tag' class='icon-16'></i> " . app_lang('manage_labels'), array("class" => "btn btn-default", "title" => app_lang('manage_labels'), "data-post-type" => "event")); ?>

                    <?php
                    if (get_setting("enable_google_calendar_api") && (get_setting("google_calendar_authorized") || get_setting('user_' . $login_user->id . '_google_calendar_authorized'))) {
                        echo modal_anchor(get_uri("events/google_calendar_settings_modal_form"), "<i data-feather='settings' class='icon-16'></i> " . app_lang('google_calendar_settings'), array("class" => "btn btn-default", "title" => app_lang('google_calendar_settings')));
                    }
                    ?>

                    <?php echo modal_anchor(get_uri("events/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_event'), array("class" => "btn btn-default add-btn", "title" => app_lang('add_event'), "data-post-client_id" => $client)); ?>
                </div>
            </div>
        <?php } ?>

        <?php echo modal_anchor(get_uri("events/modal_form"), "", array("class" => "hide", "id" => "add_event_hidden", "title" => app_lang('add_event'), "data-post-client_id" => $client)); ?>
        <?php echo modal_anchor(get_uri("events/view"), "", array("class" => "hide", "id" => "show_event_hidden", "data-post-client_id" => $client, "data-post-cycle" => "0", "data-post-editable" => "1", "title" => app_lang('event_details'))); ?>
        <?php echo modal_anchor(get_uri("leaves/application_details"), "", array("class" => "hide", "data-post-id" => "", "id" => "show_leave_hidden")); ?>
        <?php echo modal_anchor(get_uri("tasks/view"), "", array("class" => "hide", "data-post-id" => "", "id" => "show_task_hidden", "data-modal-lg" => "1")); ?>

        <div class="card-body <?php echo $is_mobile ? "calender-mobile-view" : ""; ?>">
            <div id="event-calendar"></div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var filterValues = "",
            eventLabel = "",
            calendar = null,
            eventCalendar = document.getElementById("event-calendar"),
            eventsUrl = "<?php echo_uri("events/calendar_events/"); ?>",
            timeFormat = AppHelper.settings.timeFormat === "24_hours" ? "HH:mm" : (AppHelper.settings.timeFormat === "small" ? "h:mm a" : "h:mm A");

        //feather svg as a string, so the events don't need a feather.replace() of the whole page
        var getIconSvg = function(icon, className) {
            return (icon && feather.icons[icon]) ? feather.icons[icon].toSvg({"class": className || "icon-14"}) : "";
        };

        var setNavigationIcons = function() {
            $(eventCalendar).find(".fc-prev-button").html(getIconSvg("chevron-left", "icon-16"));
            $(eventCalendar).find(".fc-next-button").html(getIconSvg("chevron-right", "icon-16"));
        };

        var getCalendarHeight = function() {
            if (isMobile()) {
                return "auto";
            }

            return Math.max(560, $(window).height() - $(eventCalendar).offset().top - 40);
        };

        var loadCalendar = function() {
            if (calendar) {
                calendar.refetchEvents(); //keep the current view and date, only load the events again
                return;
            }

            if (window.fullCalendar && window.fullCalendar.el !== eventCalendar && typeof window.fullCalendar.destroy === "function") {
                window.fullCalendar.destroy(); //calendar of a previously loaded tab
            }

            calendar = new FullCalendar.Calendar(eventCalendar, {
                locale: AppLanguage.locale,
                height: getCalendarHeight(),
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
                },
                events: function(info, successCallback, failureCallback) {
                    $.ajax({
                        url: eventsUrl + (filterValues || "events") + "/" + (eventLabel || "0") + "/<?php echo $client ? $client : "0"; ?>",
                        data: {start: info.startStr, end: info.endStr},
                        dataType: "json",
                        success: successCallback,
                        error: failureCallback
                    });
                },
                eventDisplay: "block",
                dayMaxEvents: $(window).width() < 576 ? 2 : true, //show "+n more" when a day is full
                nowIndicator: true,
                dateClick: function(date) {
                    $("#add_event_hidden").attr("data-post-start_date", moment(date.date).format("YYYY-MM-DD"));
                    var startTime = moment(date.date).format("HH:mm:ss");
                    if (startTime === "00:00:00") {
                        startTime = "";
                    }
                    $("#add_event_hidden").attr("data-post-start_time", startTime);
                    var endDate = moment(date.date).add(1, 'hours');

                    $("#add_event_hidden").attr("data-post-end_date", endDate.format("YYYY-MM-DD"));
                    var endTime = "";
                    if (startTime != "") {
                        endTime = endDate.format("HH:mm:ss");
                    }

                    $("#add_event_hidden").attr("data-post-end_time", endTime);
                    $("#add_event_hidden").trigger("click");
                },
                eventClick: function(calEvent) {
                    calEvent = calEvent.event.extendedProps;
                    if (calEvent.event_type === "event") {
                        $("#show_event_hidden").attr("data-post-id", calEvent.encrypted_event_id);
                        $("#show_event_hidden").attr("data-post-cycle", calEvent.cycle);
                        $("#show_event_hidden").trigger("click");

                    } else if (calEvent.event_type === "leave") {
                        $("#show_leave_hidden").attr("data-post-id", calEvent.leave_id);
                        $("#show_leave_hidden").trigger("click");

                    } else if (calEvent.event_type === "project_deadline" || calEvent.event_type === "project_start_date") {
                        window.location = "<?php echo site_url('projects/view'); ?>/" + calEvent.project_id;
                    } else if (calEvent.event_type === "task_deadline" || calEvent.event_type === "task_start_date") {

                        $("#show_task_hidden").attr("data-post-id", calEvent.task_id);
                        $("#show_task_hidden").trigger("click");
                    }
                },
                eventContent: function(arg) {
                    var event = arg.event,
                        html = getIconSvg(event.extendedProps.icon, "icon-14 event-icon");

                    //month view: show the start time of timed events (full day items start at 00:00)
                    if (arg.view.type === "dayGridMonth" && event.start && (event.start.getHours() || event.start.getMinutes()) && arg.isStart) {
                        html += "<span class='event-time'>" + moment(event.start).format(timeFormat) + "</span>";
                    }

                    html += "<span class='event-title'>" + $("<span>").text(event.title).html() + "</span>";

                    return {
                        html: "<span class='event-content clickable'>" + html + "</span>"
                    };
                },
                datesSet: setNavigationIcons,
                loading: function(isLoading) {
                    if (isLoading) {
                        appLoader.show();
                    } else {
                        appLoader.hide();
                    }
                },
                firstDay: AppHelper.settings.firstDayOfWeek
            });

            window.fullCalendar = calendar;
            calendar.render();
            setNavigationIcons();
        };

        $("#calendar-filter-dropdown").appMultiSelect({
            text: "<?php echo app_lang('event_type'); ?>",
            options: <?php echo json_encode($calendar_filter_dropdown); ?>,
            onChange: function(values) {
                filterValues = values.join('-');
                loadCalendar();
                setCookie("calendar_filters_of_user_<?php echo $login_user->id; ?>", values.join('-')); //save filters on browser cookie
            },
            onInit: function(values) {
                filterValues = values.join('-');
                loadCalendar();
            }
        });

        //autoload the event popover
        var encrypted_event_id = "<?php echo isset($encrypted_event_id) ? $encrypted_event_id : ''; ?>";
        if (encrypted_event_id) {
            $("#show_event_hidden").attr("data-post-id", encrypted_event_id);
            $("#show_event_hidden").trigger("click");
        }

        $("#event-labels-dropdown").select2({
            data: <?php echo $event_labels_dropdown; ?>
        }).on("change", function() {
            eventLabel = $(this).val();
            loadCalendar();
        });
    });
</script>
