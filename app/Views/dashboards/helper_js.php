<script>

    //dashboard editor: widget library (search, groups, click to add) + rows. Called once by the editor pages.
    function initDashboardEditor() {
        if (window.dashboardEditorReady) {
            return;
        }
        window.dashboardEditorReady = true;

        var $library = $(".js-widget-container"),
                collapsedGroups = getCollapsedWidgetGroups();

        $library.find(".widget-library-group").each(function () {
            if (collapsedGroups.indexOf($(this).attr("data-category")) > -1) {
                $(this).addClass("collapsed");
            }
        });

        //open/close a group
        $library.on("click", ".widget-library-group-header", function () {
            var $group = $(this).closest(".widget-library-group");
            if ($library.hasClass("searching")) {
                return;
            }

            $group.toggleClass("collapsed");

            var collapsed = [];
            $library.find(".widget-library-group.collapsed").each(function () {
                collapsed.push($(this).attr("data-category"));
            });

            try {
                localStorage.setItem("dashboard_editor_collapsed_groups", JSON.stringify(collapsed));
            } catch (e) {
            }
        });

        //search by widget title or group title
        $("#widget-library-search").on("input", function () {
            filterWidgetLibrary($(this).val());
        }).on("keydown", function (e) {
            if (e.key === "Escape") {
                $(this).val("");
                filterWidgetLibrary("");
            } else if (e.key === "Enter") {
                e.preventDefault(); //it's inside the page, don't submit anything
            }
        });

        //add a widget from the library to the selected column
        $library.on("click", ".widget-item-add", function (e) {
            e.preventDefault();
            addWidgetToDashboard($(this).closest(".widget"));
        });

        //remove a widget from the dashboard (back to the library)
        $("#widget-column-container").on("click", ".widget-item-remove", function (e) {
            e.preventDefault();
            var $from = $(this).closest(".add-column-panel");
            returnWidgetToLibrary($(this).closest(".widget"));
            addEmptyAreaText($from);
            saveWidgetPosition();
            refreshTargetColumn();
        });

        //select the column where the + button adds widgets
        $("#widget-column-container").on("click", ".add-column-panel", function (e) {
            if ($(e.target).closest(".widget-item-action").length) {
                return;
            }
            setTargetColumn($(this));
        });

        //add a new row
        $("#add-column-collapse-panel").on("click", ".column-grid-link", function () {
            addNewColumn($(this).attr("data-column-value"));
            $("#add-column-collapse-panel").collapse("hide");
        });

        //delete a row, its widgets go back to the library
        $("#widget-column-container").on("click", ".delete-widget-row", function () {
            var $row = $(this).closest(".widget-row");

            $row.find(".widget").each(function () {
                returnWidgetToLibrary($(this));
            });

            $row.addClass("removing");
            saveWidgetPosition();

            $row.fadeOut(300, function () {
                $row.remove();
                updateDashboardEditorState();
                refreshTargetColumn();
            });
        });

        initSortable();
        updateWidgetLibrary();
        updateDashboardEditorState();
        refreshTargetColumn();

        //in edit mode, store the existing data to input field
        saveWidgetPosition();
    }

    function getCollapsedWidgetGroups() {
        try {
            var collapsed = JSON.parse(localStorage.getItem("dashboard_editor_collapsed_groups"));
            if ($.isArray(collapsed)) {
                return collapsed;
            }
        } catch (e) {
        }

        return ["navigation"]; //shortcuts make a long list, keep it closed at first
    }

    function filterWidgetLibrary(query) {
        var $library = $(".js-widget-container");
        query = $.trim(query || "").toLowerCase();

        $library.toggleClass("searching", query !== "");

        $library.find(".widget-library-group").each(function () {
            var $group = $(this),
                    groupMatched = $group.find(".widget-library-group-title").text().toLowerCase().indexOf(query) > -1;

            $group.find(".widget").each(function () {
                var matched = !query || groupMatched || $(this).find(".widget-title").text().toLowerCase().indexOf(query) > -1;
                $(this).toggleClass("hide", !matched);
            });
        });

        updateWidgetLibrary();
    }

    //group counts, hide empty groups, "no result" text
    function updateWidgetLibrary() {
        var $library = $(".js-widget-container"),
                visibleGroups = 0;

        $library.find(".widget-library-group").each(function () {
            var $group = $(this),
                    total = $group.find(".widget").length,
                    visible = $group.find(".widget").not(".hide").length;

            $group.find(".widget-library-group-count").text($library.hasClass("searching") ? visible : total);
            $group.toggleClass("hide", visible === 0);

            if (visible) {
                visibleGroups++;
            }
        });

        $library.find(".widget-library-empty").toggleClass("hide", visibleGroups > 0);
    }

    //put a widget back into its group of the library, sorted by title
    function returnWidgetToLibrary($widget) {
        var category = $widget.attr("data-category"),
                $items = $(".js-widget-container").find(".widget-library-group[data-category='" + category + "'] .js-widget-group-items"),
                title = $widget.find(".widget-title").text().toLowerCase(),
                $before = null;

        if (!$items.length) {
            $items = $(".js-widget-container").find(".widget-library-group[data-category='other'] .js-widget-group-items");
        }

        $items.find(".widget").each(function () {
            if (!$before && $(this).find(".widget-title").text().toLowerCase().localeCompare(title) > 0) {
                $before = $(this);
            }
        });

        $widget.removeClass("hide");
        if ($before) {
            $widget.insertBefore($before);
        } else {
            $items.append($widget);
        }

        filterWidgetLibrary($("#widget-library-search").val());
    }

    //the column where the + button of the library adds widgets: the column the user clicked,
    //else the first empty column, else the last column
    function setTargetColumn($panel) {
        $("#widget-column-container .add-column-panel").removeClass("is-picked");
        $panel.addClass("is-picked");
        refreshTargetColumn();
    }

    function getTargetColumn() {
        var $panels = $("#widget-column-container .widget-row").not(".removing").find(".add-column-panel"),
                $target = $panels.filter(".is-picked");

        if (!$target.length) {
            $target = $panels.filter(function () {
                return $(this).find(".widget").length === 0;
            }).first();
        }

        if (!$target.length) {
            $target = $panels.last();
        }

        return $target;
    }

    //highlight the column where the next widget goes
    function refreshTargetColumn() {
        $("#widget-column-container .add-column-panel").removeClass("is-target");
        getTargetColumn().addClass("is-target");
    }

    function addWidgetToDashboard($widget) {
        var $target = getTargetColumn();

        if (!$target.length) {
            //no rows yet, add a full width row
            $target = addNewColumn("12").find(".add-column-panel").first();
        }

        removeEmptyAreaText($target.append($widget));
        $target.find("span.empty-area-text").remove();

        updateWidgetLibrary();
        saveWidgetPosition();
        refreshTargetColumn();

        $widget.addClass("just-added");
        setTimeout(function () {
            $widget.removeClass("just-added");
        }, 1200);
    }

    //show the empty message when there is no row
    function updateDashboardEditorState() {
        var hasRows = $("#widget-column-container .widget-row").length > 0;
        $(".dashboard-editor-empty").toggleClass("hide", hasRows);
    }

    //prepare the columns according to column size, returns the new row
    function addNewColumn(columnValue) {
        var newColumnDiv = "",
                columns = columnValue.split("-");

        for (var i = 0; i < columns.length; i++) {
            newColumnDiv = newColumnDiv + "<div class='widget-column col-md-" + columns[i] + " col-sm-" + columns[i] + "'><div id='add-column-panel-" + getRandomAlphabet(5) + "' class='add-column-panel add-column-drop'><span class='text-off empty-area-text'><?php echo app_lang('drag_and_drop_widgets_here'); ?></span></div></div>";
        }

        var $row = $("<row class='widget-row bg-white' data-column-ratio='" + columnValue + "'><div class='row-controller'><span class='move' title='<?php echo app_lang("move"); ?>'><i data-feather='menu' class='icon-16'></i></span><span class='delete delete-widget-row' title='<?php echo app_lang("delete_row"); ?>'><i data-feather='trash-2' class='icon-16'></i></span></div><div class='row-container row'>" + newColumnDiv + "</div></row>");

        $("#widget-column-container").append($row);

        feather.replace();
        initSortable();
        updateDashboardEditorState();
        refreshTargetColumn();

        return $row;
    }

    //initialize sortable on the library groups, the columns and the rows (only once per element)
    function initSortable() {
        if (typeof Sortable === "undefined") {
            return;
        }

        var options = {
            animation: 150,
            chosenClass: "sortable-chosen",
            ghostClass: "sortable-ghost",
            filter: ".empty-area-text, .widget-item-action",
            preventOnFilter: false,
            onAdd: function (e) {
                if ($(e.to).hasClass("js-widget-group-items")) {
                    //dropped back to the library, move it to its own group
                    returnWidgetToLibrary($(e.item));
                }

                removeEmptyAreaText(e.to);
                addEmptyAreaText(e.to);
                addEmptyAreaText(e.from);
                updateWidgetLibrary();
                refreshTargetColumn();

                //moved to the new column/row. save the widget position
                saveWidgetPosition();
            },
            onUpdate: function (e) {
                //moved to the same column/row. save the widget position
                saveWidgetPosition();
            }
        };

        //make elements sortable
        $(".add-column-panel").each(function () {
            if ($(this).data("sortable-ready")) {
                return;
            }
            $(this).data("sortable-ready", 1);

            var isLibrary = $(this).hasClass("js-widget-group-items");
            Sortable.create(this, $.extend({}, options, {
                group: "add-column-panel",
                sort: !isLibrary
            }));
        });

        //make the widget rows sortable
        var $rows = $("#widget-column-container");
        if ($rows.length && !$rows.data("sortable-ready")) {
            $rows.data("sortable-ready", 1);
            Sortable.create($rows[0], $.extend({}, options, {
                group: "widget-column-container",
                handle: ".move",
                onAdd: null
            }));
        }
    }

    //remove drag/drop text from new added area if there is no elements available
    function removeEmptyAreaText(index) {
        if ($(index).has("div").length > 0 && $(index).attr("id") !== "widget-column-container") {
            $(index).find("span.empty-area-text").remove();
        }
    }

    //add drag/drop text from removed area if there is no elements available
    function addEmptyAreaText(index) {
        var $area = $(index);
        if ($area.hasClass("js-widget-group-items") || $area.attr("id") === "widget-column-container") {
            return; //library groups are hidden when empty
        }

        if ($area.find(".widget").length < 1 && $area.find(".empty-area-text").length < 1) {
            $area.html("<span class='text-off empty-area-text'><?php echo app_lang('drag_and_drop_widgets_here'); ?></span>");
        }
    }

    //save the widget's position
    function saveWidgetPosition() {
        var rows = [];

        $("#widget-column-container .widget-row").not(".removing").each(function () {
            var columns = [],
                    columnRatio = $(this).attr("data-column-ratio");

            $(this).find(".widget-column").each(function () {
                var widgets = [];
                $(this).find(".widget").each(function () {
                    var widgetValue = $(this).attr("data-value");

                    if (widgetValue) {
                        widgets.push({widget: widgetValue, title: $(this).find(".widget-title").text()});
                    }
                });

                if (widgets.length) {
                    columns.push(widgets);
                }
            });

            if (columns.length) {
                rows.push({columns: columns, ratio: columnRatio});
            }
        });

        //convert array to json data and save into an input field
        $("#widgets-data").val(JSON.stringify(rows));
    }
</script>
