<?php

$show_in_kanban = get_setting("show_in_kanban");
$show_in_kanban_items = explode(',', $show_in_kanban);
$kanban_custom_fields_of_items = get_kanban_custom_fields_data("tasks", $items);
foreach ($items as $task) {
    echo view("tasks/kanban/task_card", array("task" => $task, "show_in_kanban_items" => $show_in_kanban_items, "kanban_custom_fields" => $kanban_custom_fields_of_items[$task->id] ?? array()));
}
