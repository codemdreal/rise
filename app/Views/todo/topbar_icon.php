<?php if (can_access_todo($login_user->user_type == "client")) { ?>
    <li class="nav-item hidden-xs">
        <a href="<?php echo_uri('todo'); ?>" class=" nav-link dropdown-toggle"><i data-feather="check-circle"  class="icon"></i></a>
    </li>
<?php } ?>
