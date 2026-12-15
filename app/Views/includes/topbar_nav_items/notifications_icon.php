 <?php
    if (isset($login_user) && $login_user->id) { ?>

     <li class="nav-item dropdown">
         <?php echo js_anchor("<i data-feather='bell' class='icon'></i><span class='notification-badge-container'></span>", array(
                "id" => "web-notification-icon",
                "class" => "nav-link dropdown-toggle",
                "data-bs-toggle" => "dropdown",
                "data-count_url" => get_uri('notifications/count_notifications'),
                "data-list_url" => get_uri('notifications/get_notifications'),
                "data-status_update_url" => get_uri('notifications/update_notification_checking_status'),
                "data-fetch_interval" => get_setting('check_notification_after_every'),
            )); ?>
         <div class="dropdown-menu dropdown-menu-end notification-dropdown w400">
             <div class="card m0">
                 <div class="dropdown-details bg-white m0">
                     <div class="list-group">
                         <span class="list-group-item inline-loader p10"></span>
                     </div>
                 </div>
                 <div class="card-footer text-center">
                     <?php echo anchor("notifications", app_lang('see_all'), array("class" => "w-100 d-block")); ?>
                 </div>
             </div>
         </div>
     </li>

     <script type="text/javascript">
         $(document).ready(async function() {


             $("body").on("click", ".notification-dropdown a[data-act='ajax-modal'], #js-quick-add-task, #js-quick-add-multiple-task, #task-details-edit-btn, #task-modal-view-link, #parent-task-link", function() {
                 if ($(".task-preview").length) {
                     // Store the current location
                     var currentLocation = window.location.href;

                     //remove task details view when it's already opened to prevent selector duplication
                     $("#page-content").remove();

                     //reload page when modal is closed
                     $('#ajaxModal').on('hidden.bs.modal', function() {
                         if (window.location.href === currentLocation) {
                             location.reload();
                         } else {
                             window.location.href = currentLocation;
                         }
                     });
                 }
             });

             $('[data-bs-toggle="tooltip"]').tooltip();

         });
     </script>

 <?php } ?>