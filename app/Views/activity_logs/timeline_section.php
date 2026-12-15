<?php
/*
 * Activity (life cycle logs) section of a details page. Team members only, never on the client portal.
 * Params: context (client, invoice, estimate, proposal, contract, order, subscription, ticket, expense), context_id,
 *         plain (true = no card, like in a modal)
 * Loaded by ajax after the page, so the page isn't slower. reloadActivityLogTimelines() reloads it (after actions).
 */
$login_user = isset($login_user) && $login_user ? $login_user : \App\Controllers\Security_Controller::get_shared_login_user();
if (!isset($login_user->user_type) || $login_user->user_type !== "staff" || empty($context) || empty($context_id)) {
    return;
}

$context = clean_key_value($context);
$context_id = (int) $context_id;
$timeline_url = get_uri("activity_logs/timeline/" . $context . "/" . $context_id);
$plain = isset($plain) && $plain;
?>

<?php if ($plain) { ?>
    <div class="activity-log-section mt20">
        <div class="fw-bold mb15"><i data-feather="activity" class="icon-16"></i> &nbsp;<?php echo app_lang("activity"); ?></div>
        <div class="activity-log-timeline" data-url="<?php echo $timeline_url; ?>"></div>
    </div>
<?php } else { ?>
    <div class="card activity-log-section">
        <div class="card-header fw-bold">
            <i data-feather="activity" class="icon-16"></i> &nbsp;<?php echo app_lang("activity"); ?>
        </div>
        <div class="card-body">
            <div class="activity-log-timeline" data-url="<?php echo $timeline_url; ?>"></div>
        </div>
    </div>
<?php } ?>

<script type="text/javascript">
    if (typeof window.reloadActivityLogTimelines !== "function") {
        window.reloadActivityLogTimelines = function ($container) {
            ($container || $(".activity-log-timeline[data-url]")).each(function () {
                var $timeline = $(this);
                if (!$timeline.html()) {
                    $timeline.html("<div class='text-center text-off p15'><span class='spinner-border spinner-border-sm'></span></div>");
                }

                appAjaxRequest({
                    url: $timeline.attr("data-url"),
                    type: "POST",
                    dataType: "html",
                    success: function (result) {
                        $timeline.html(result);
                    },
                    error: function () {
                        $timeline.closest(".activity-log-section").remove(); //no access
                    }
                });
            });
        };
    }

    $(document).ready(function () {
        reloadActivityLogTimelines($(".activity-log-timeline[data-url='<?php echo $timeline_url; ?>']"));
    });
</script>
