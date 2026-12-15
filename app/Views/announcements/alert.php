<?php
//unread announcements on the dashboard (row + x = mark as read)
foreach ($announcements as $announcement) {
    echo view("announcements/announcement_row", array("announcement" => $announcement, "row_class" => "card announcement-alert", "show_close" => true));
}
