<?php

foreach ($replies as $index => $reply_info) {
    echo view("messages/chat/single_message", array("reply_info" => $reply_info, "prev_info" => $replies[$index - 1] ?? null, "next_info" => $replies[$index + 1] ?? null));
}
