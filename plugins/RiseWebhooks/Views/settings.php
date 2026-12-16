<?php
/** Rise Webhooks — advanced visual dashboard (admin only). */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$t = function ($key, $fallback) {
    if (function_exists('app_lang')) {
        $v = app_lang($key);
        if ($v && $v !== 'default_lang.' . $key) { return $v; }
    }
    return $fallback;
};
$base = rtrim(base_url(), '/');
$stats = isset($stats) ? $stats : array();
$maxBar = 1;
foreach ((isset($stats['series']) ? $stats['series'] : array()) as $day) {
    $maxBar = max($maxBar, $day['received'] + $day['sent'] + $day['failed']);
}
$timeline = array();
foreach ($incoming_log as $log) {
    $timeline[] = array('when' => $log->created_at, 'kind' => 'in', 'text' => $log->result);
}
foreach ($deliveries as $d) {
    $timeline[] = array('when' => $d->created_at, 'kind' => 'out', 'text' => $d->event . ' — ' . $d->status);
}
usort($timeline, function ($a, $b) { return strcmp($b['when'], $a['when']); });
$timeline = array_slice($timeline, 0, 12);
?>
<style>
.rw-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;color:#fff;background:#6d28d9}
.rw-badge.off{background:#9ca3af}.rw-badge.ok{background:#15803d}.rw-badge.bad{background:#b91c1c}.rw-badge.wait{background:#b45309}.rw-badge.in{background:#0f766e}
.rw-toast{position:fixed;right:22px;bottom:22px;z-index:9999;background:#16161a;color:#fff;padding:13px 18px;border-radius:12px;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.25);display:none;max-width:400px}
.rw-modal-bg{position:fixed;inset:0;background:rgba(10,10,16,.55);z-index:9998;display:none;align-items:center;justify-content:center}
.rw-modal{background:#fff;border-radius:16px;padding:26px;width:min(420px,92vw)}
.rw-modal h4{margin:0 0 8px}.rw-modal p{color:#55555f;margin:0 0 20px}
.rw-events{display:flex;flex-wrap:wrap;gap:6px 14px}.rw-events label{font-weight:400;font-size:13px}
code.rw{word-break:break-all}
.rw-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
.rw-stat{background:#fff;border:1px solid #e7e7ee;border-radius:14px;padding:16px}
.rw-stat .n{font-size:28px;font-weight:800;color:#16161a;line-height:1}
.rw-stat .l{font-size:12px;color:#6b6b76;margin-top:6px;text-transform:uppercase;letter-spacing:.04em}
.rw-stat .dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px}
.rw-chart{display:flex;align-items:flex-end;gap:6px;height:130px;padding-top:10px}
.rw-day{flex:1;text-align:center;min-width:0}
.rw-bars{display:flex;align-items:flex-end;justify-content:center;gap:2px;height:96px}
.rw-bar{width:9px;border-radius:4px 4px 0 0;min-height:2px}
.rw-bar.in{background:#0f766e}.rw-bar.sent{background:#6d28d9}.rw-bar.failed{background:#dc2626}
.rw-day small{display:block;color:#8a8a94;font-size:10px;margin-top:5px;white-space:nowrap;overflow:hidden}
.rw-legend{font-size:12px;color:#55555f}.rw-legend span{margin-right:14px}
.rw-panel{display:none;background:#fafafc;border:1px solid #e7e7ee;border-radius:14px;padding:18px;margin:10px 0 18px}
.rw-panel.open{display:block}
.rw-grid{display:grid;grid-template-columns:1fr 1.2fr;gap:18px}
@media(max-width:900px){.rw-grid{grid-template-columns:1fr}}
.rw-tree{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12.5px;background:#fff;border:1px solid #e7e7ee;border-radius:10px;padding:12px;max-height:340px;overflow:auto}
.rw-tree ul{list-style:none;margin:0;padding-left:16px}.rw-tree>ul{padding-left:0}
.rw-key{color:#6d28d9;font-weight:600;cursor:pointer}.rw-key:hover{text-decoration:underline}
.rw-type{color:#9ca3af;font-size:11px}.rw-val{color:#0f766e;word-break:break-all}
.rw-field{display:flex;justify-content:space-between;gap:8px;width:100%;text-align:left;background:#fff;border:1px solid #e7e7ee;border-radius:9px;padding:7px 10px;margin-bottom:6px;font-size:13px;cursor:pointer}
.rw-field:hover{border-color:#6d28d9}.rw-field code{color:#6d28d9}.rw-field span{color:#8a8a94;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.rw-maprow{display:grid;grid-template-columns:1fr 22px 1fr 34px;gap:8px;align-items:center;margin-bottom:8px}
.rw-maprow .arrow{text-align:center;color:#6d28d9;font-weight:700}
.rw-transform{display:grid;grid-template-columns:1fr 1fr 70px;gap:8px;margin:-2px 0 10px 0}
.rw-condrow{display:grid;grid-template-columns:1fr 130px 1fr 34px;gap:8px;margin-bottom:8px}
.rw-waiting{display:none;align-items:center;gap:10px;background:#f3efff;border:1px solid #ddd0fb;color:#4c1d95;border-radius:10px;padding:11px 14px;margin:10px 0;font-size:13.5px}
.rw-waiting.on{display:flex}
.rw-pulse{width:11px;height:11px;border-radius:50%;background:#6d28d9;animation:rwpulse 1.1s infinite}
@keyframes rwpulse{0%{opacity:1}50%{opacity:.25}100%{opacity:1}}
.rw-timeline{list-style:none;margin:0;padding:0}
.rw-timeline li{display:flex;gap:10px;padding:7px 0;border-bottom:1px solid #f0f0f4;font-size:13px}
.rw-timeline time{color:#8a8a94;white-space:nowrap}
details.rw-json summary{cursor:pointer;color:#6d28d9;font-size:12.5px;font-weight:600}
.rw-action-card{background:#fff;border:1px solid #e7e7ee;border-left:4px solid #6d28d9;border-radius:12px;padding:14px;margin-bottom:12px}
.rw-action-card.off{opacity:.55;border-left-color:#9ca3af}
.rw-action-head{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:10px}
.rw-step{width:26px;height:26px;border-radius:50%;background:#6d28d9;color:#fff;font-weight:700;text-align:center;line-height:26px;font-size:13px}
.rw-pre{background:#16161a;color:#e7e7ee;border-radius:10px;padding:12px;font-size:12px;max-height:260px;overflow:auto;white-space:pre-wrap;word-break:break-all}
</style>
<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php $tab_view['active_tab'] = "rise_webhooks"; echo view("settings/tabs", $tab_view); ?>
        </div>
        <div class="col-sm-9 col-lg-10">

            <div class="rw-stats">
                <div class="rw-stat"><div class="n"><?php echo (int) (isset($stats['received_today']) ? $stats['received_today'] : 0); ?></div><div class="l"><span class="dot" style="background:#0f766e"></span><?php echo $esc($t('rw_received_today', 'Received today')); ?></div></div>
                <div class="rw-stat"><div class="n"><?php echo (int) (isset($stats['sent_today']) ? $stats['sent_today'] : 0); ?></div><div class="l"><span class="dot" style="background:#6d28d9"></span><?php echo $esc($t('rw_sent_today', 'Sent today')); ?></div></div>
                <div class="rw-stat"><div class="n"><?php echo (int) (isset($stats['success_rate']) ? $stats['success_rate'] : 100); ?>%</div><div class="l"><?php echo $esc($t('rw_success_rate', 'Delivery success')); ?></div></div>
                <div class="rw-stat"><div class="n"><?php echo (int) (isset($stats['failed_total']) ? $stats['failed_total'] : 0); ?></div><div class="l"><span class="dot" style="background:#dc2626"></span><?php echo $esc($t('rw_failed', 'Failed')); ?></div></div>
                <div class="rw-stat"><div class="n"><?php echo (int) (isset($stats['retrying']) ? $stats['retrying'] : 0); ?></div><div class="l"><span class="dot" style="background:#b45309"></span><?php echo $esc($t('rw_retrying', 'Retrying')); ?></div></div>
                <div class="rw-stat"><div class="n"><?php echo (int) (isset($stats['endpoints']) ? $stats['endpoints'] : 0); ?> / <?php echo (int) (isset($stats['subscriptions']) ? $stats['subscriptions'] : 0); ?></div><div class="l"><?php echo $esc($t('rw_endpoints_subs', 'Endpoints / Subscriptions')); ?></div></div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card"><div class="card-header"><h4><?php echo $esc($t('rw_last_14_days', 'Last 14 days')); ?></h4></div>
                    <div class="card-body">
                        <div class="rw-chart">
                        <?php foreach ((isset($stats['series']) ? $stats['series'] : array()) as $day) { ?>
                            <div class="rw-day" title="<?php echo $esc($day['day'] . ' — received ' . $day['received'] . ', sent ' . $day['sent'] . ', failed ' . $day['failed']); ?>">
                                <div class="rw-bars">
                                    <div class="rw-bar in" style="height:<?php echo max(2, round($day['received'] * 96 / $maxBar)); ?>px"></div>
                                    <div class="rw-bar sent" style="height:<?php echo max(2, round($day['sent'] * 96 / $maxBar)); ?>px"></div>
                                    <div class="rw-bar failed" style="height:<?php echo max(2, round($day['failed'] * 96 / $maxBar)); ?>px"></div>
                                </div>
                                <small><?php echo $esc($day['label']); ?></small>
                            </div>
                        <?php } ?>
                        </div>
                        <div class="rw-legend" style="margin-top:8px">
                            <span><span class="dot" style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#0f766e"></span> <?php echo $esc($t('rw_received', 'Received')); ?></span>
                            <span><span class="dot" style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#6d28d9"></span> <?php echo $esc($t('rw_sent', 'Sent')); ?></span>
                            <span><span class="dot" style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#dc2626"></span> <?php echo $esc($t('rw_failed', 'Failed')); ?></span>
                            <?php if (!empty($stats['top_events'])) { ?><span style="float:right"><?php echo $esc($t('rw_top_events', 'Top events')); ?>:
                                <?php foreach ($stats['top_events'] as $te) { ?><span class="rw-badge"><?php echo $esc($te->event); ?> · <?php echo (int) $te->total; ?></span> <?php } ?></span><?php } ?>
                        </div>
                    </div></div>
                </div>
                <div class="col-md-4">
                    <div class="card"><div class="card-header"><h4><?php echo $esc($t('rw_timeline', 'Activity timeline')); ?></h4></div>
                    <div class="card-body">
                        <ul class="rw-timeline">
                        <?php foreach ($timeline as $item) { ?>
                            <li><span class="rw-badge <?php echo $item['kind'] === 'in' ? 'in' : ''; ?>"><?php echo $item['kind'] === 'in' ? 'IN' : 'OUT'; ?></span>
                            <span><?php echo $esc($item['text']); ?><br><time><?php echo $esc($item['when']); ?></time></span></li>
                        <?php } ?>
                        <?php if (!$timeline) { ?><li class="text-muted"><?php echo $esc($t('rw_no_activity', 'No activity yet.')); ?></li><?php } ?>
                        </ul>
                    </div></div>
                </div>
            </div>

            <?php if (!empty($new_endpoint_url)) { ?>
                <div class="card"><div class="card-header"><h4>Your new incoming webhook URL (shown once)</h4></div>
                <div class="card-body">
                    <div class="form-group"><input type="text" class="form-control" id="rw-new-url" readonly value="<?php echo $esc($new_endpoint_url); ?>"></div>
                    <button type="button" class="btn btn-default rw-copy" data-target="rw-new-url">Copy URL</button>
                    <p class="text-muted" style="margin-top:10px">POST JSON to this URL, then open <strong>Visualize &amp; map</strong> below and capture the test data.</p>
                </div></div>
            <?php } ?>
            <?php if (!empty($new_secret)) { ?>
                <div class="card"><div class="card-header"><h4>Signing secret for the new subscription</h4></div>
                <div class="card-body">
                    <div class="form-group"><input type="text" class="form-control" id="rw-new-secret" readonly value="<?php echo $esc($new_secret); ?>"></div>
                    <button type="button" class="btn btn-default rw-copy" data-target="rw-new-secret">Copy secret</button>
                    <p class="text-muted" style="margin-top:10px">Verify: <code class="rw">X-Rise-Signature = sha256=HMAC_SHA256(secret, raw body)</code></p>
                </div></div>
            <?php } ?>

            <div class="card">
                <div class="card-header"><h4><?php echo $esc($t('rw_incoming', 'Incoming webhooks')); ?></h4></div>
                <div class="card-body">
                    <p class="text-muted"><?php echo $esc($t('rw_incoming_help', 'Create an endpoint, POST JSON to its URL, then visualize the data and map fields visually — no JSON needed.')); ?></p>
                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/create_incoming')); ?>">
                        <?php echo csrf_field(); ?>
                        <div class="row">
                            <div class="col-md-4"><div class="form-group"><label>Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Website lead form"></div></div>
                            <div class="col-md-4"><div class="form-group"><label>First action on receive</label>
                                <select name="action" class="form-control">
                                    <option value="lead">Create lead</option><option value="client">Create client</option>
                                    <option value="project">Create project</option><option value="task">Create task</option><option value="ticket">Create ticket</option>
                                    <option value="none">Log only</option>
                                </select></div></div>
                            <div class="col-md-4"><div class="form-group"><label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">Create endpoint</button></div></div>
                        </div>
                    </form>
                    <div class="table-responsive"><table class="table table-hover">
                        <thead><tr><th>Name</th><th>Action</th><th>Received</th><th>Last received</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($incoming as $ep) {
                            $logs = isset($payloads_by_endpoint[(int) $ep->id]) ? $payloads_by_endpoint[(int) $ep->id] : array();
                            $latestLogId = $logs ? (int) $logs[0]->id : 0;
                            $mapping = json_decode((string) $ep->mapping, true);
                            $conditions = isset($ep->conditions) ? json_decode((string) $ep->conditions, true) : null;
                        ?>
                            <tr>
                                <td><?php echo $esc($ep->name); ?></td>
                                <td><?php $pipe = isset($actions_by_endpoint[(int) $ep->id]) ? $actions_by_endpoint[(int) $ep->id] : array();
                                echo '<span class="rw-badge">' . $esc(implode(' → ', array_map(function ($a) { return $a['type']; }, $pipe))) . '</span>'; ?></td>
                                <td><?php echo (int) $ep->receive_count; ?></td>
                                <td><?php echo $esc($ep->last_received_at ?: '—'); ?></td>
                                <td><?php echo $ep->enabled ? '<span class="rw-badge ok">enabled</span>' : '<span class="rw-badge off">disabled</span>'; ?></td>
                                <td style="white-space:nowrap">
                                    <button type="button" class="btn btn-primary btn-sm rw-toggle-panel" data-panel="rw-ep-<?php echo (int) $ep->id; ?>"><?php echo $esc($t('rw_visualize_map', 'Visualize & map')); ?></button>
                                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/toggle_incoming')); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $ep->id; ?>">
                                        <input type="hidden" name="enabled" value="<?php echo $ep->enabled ? 0 : 1; ?>">
                                        <button class="btn btn-default btn-sm"><?php echo $ep->enabled ? 'Disable' : 'Enable'; ?></button>
                                    </form>
                                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/delete_incoming')); ?>" style="display:inline" class="rw-confirm" data-text="Delete this endpoint? Its URL will stop working immediately.">
                                        <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $ep->id; ?>">
                                        <button class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <tr><td colspan="6" style="padding:0;border:0">
                            <div class="rw-panel rw-endpoint" id="rw-ep-<?php echo (int) $ep->id; ?>"
                                 data-id="<?php echo (int) $ep->id; ?>" data-action="<?php echo $esc($ep->action); ?>"
                                 data-latest-log="<?php echo $latestLogId; ?>"
                                 data-mapping="<?php echo $esc(json_encode(is_array($mapping) ? $mapping : new stdClass())); ?>"
                                 data-conditions="<?php echo $esc(json_encode(is_array($conditions) ? $conditions : array())); ?>"
                                 data-dedupe="<?php echo $esc(isset($ep->dedupe_path) ? $ep->dedupe_path : ''); ?>"
                                 data-actions="<?php echo $esc(json_encode(isset($actions_by_endpoint[(int) $ep->id]) ? $actions_by_endpoint[(int) $ep->id] : array())); ?>">
                                <?php echo csrf_field(); ?>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
                                    <button type="button" class="btn btn-primary btn-sm rw-capture"><?php echo $esc($t('rw_capture_test', 'Capture test data')); ?></button>
                                    <button type="button" class="btn btn-default btn-sm rw-use-sample"><?php echo $esc($t('rw_use_sample', 'Use sample payload')); ?></button>
                                    <select class="form-control rw-payload-select" style="width:auto">
                                        <option value=""><?php echo $esc($t('rw_recent_payloads', 'Recent payloads')); ?> (<?php echo count($logs); ?>)</option>
                                        <?php foreach ($logs as $log) { ?>
                                            <option value="<?php echo $esc($log->payload); ?>"><?php echo $esc($log->created_at . ' — ' . $log->result); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="rw-waiting"><span class="rw-pulse"></span><span><?php echo $esc($t('rw_waiting_test', 'Waiting for test data — send a POST to this endpoint URL and the fields will appear here automatically.')); ?></span>
                                    <button type="button" class="btn btn-default btn-sm rw-capture-stop" style="margin-left:auto">Stop</button></div>
                                <div class="rw-grid">
                                    <div>
                                        <h5><?php echo $esc($t('rw_received_data', 'Received data')); ?> <small class="text-muted"><?php echo $esc($t('rw_click_field', '(click a field to map it)')); ?></small></h5>
                                        <div class="rw-tree rw-tree-box"><span class="text-muted"><?php echo $esc($t('rw_no_payload_yet', 'No payload yet — capture test data, pick a recent payload, or use the sample.')); ?></span></div>
                                        <h5 style="margin-top:14px"><?php echo $esc($t('rw_fields', 'Fields')); ?></h5>
                                        <div class="rw-fields"></div>
                                    </div>
                                    <div>
                                        <h5><?php echo $esc($t('rw_actions_pipeline', 'Actions pipeline')); ?> <small class="text-muted"><?php echo $esc($t('rw_pipeline_help', '(one webhook, many records — in order, linked automatically)')); ?></small></h5>
                                        <div class="rw-actions"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-action">+ <?php echo $esc($t('rw_add_action', 'Add action')); ?></button>
                                        <button type="button" class="btn btn-primary btn-sm rw-save-actions"><?php echo $esc($t('rw_save_pipeline', 'Save pipeline')); ?></button>
                                        <details class="rw-json" style="margin-top:10px"><summary><?php echo $esc($t('rw_json_view', 'JSON view')); ?></summary>
                                            <pre class="rw-pre rw-mapping-json">[]</pre></details>
                                        <hr>
                                        <h5><?php echo $esc($t('rw_conditions', 'Conditions')); ?> <small class="text-muted"><?php echo $esc($t('rw_conditions_help', '(only process when all match)')); ?></small></h5>
                                        <div class="rw-condrows"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-cond">+ <?php echo $esc($t('rw_add_condition', 'Add condition')); ?></button>
                                        <div class="form-group" style="margin-top:12px">
                                            <label><?php echo $esc($t('rw_dedupe', 'Duplicate detection field')); ?> <small class="text-muted"><?php echo $esc($t('rw_dedupe_help', '(payload path, e.g. id or contact.email — repeats are ignored)')); ?></small></label>
                                            <input type="text" class="form-control rw-dedupe" placeholder="id">
                                        </div>
                                        <button type="button" class="btn btn-primary btn-sm rw-save-advanced"><?php echo $esc($t('rw_save_conditions', 'Save conditions & dedupe')); ?></button>
                                    </div>
                                </div>
                            </div>
                            </td></tr>
                        <?php } ?>
                        <?php if (!$incoming) { ?><tr><td colspan="6" class="text-muted">No incoming endpoints yet.</td></tr><?php } ?>
                        </tbody>
                    </table></div>
                    <p class="text-muted">Example: <code class="rw">curl -X POST <?php echo $esc($base); ?>/webhook/in/YOUR_TOKEN -H "Content-Type: application/json" -d '{"name":"Acme Ltd","contact":{"phone":"+8801..."}}'</code></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4><?php echo $esc($t('rw_outgoing', 'Outgoing webhooks')); ?></h4></div>
                <div class="card-body">
                    <p class="text-muted"><?php echo $esc($t('rw_outgoing_help', 'Send CRM events to any URL. Signed with HMAC-SHA256, retried automatically (1m, 5m, 30m, 2h, 12h).')); ?></p>
                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/create_outgoing')); ?>">
                        <?php echo csrf_field(); ?>
                        <div class="row">
                            <div class="col-md-3"><div class="form-group"><label>Name</label>
                                <input type="text" name="name" class="form-control" placeholder="n8n automation"></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Target URL</label>
                                <input type="url" name="url" class="form-control" placeholder="https://example.com/webhook" required></div></div>
                            <div class="col-md-3"><div class="form-group"><label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">Create subscription</button></div></div>
                        </div>
                        <div class="form-group"><label>Events</label>
                            <div class="rw-events">
                            <?php foreach ($events as $event) { if ($event === 'webhook.test') continue; ?>
                                <label><input type="checkbox" name="events[]" value="<?php echo $esc($event); ?>"> <?php echo $esc($event); ?></label>
                            <?php } ?>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive"><table class="table table-hover">
                        <thead><tr><th>Name</th><th>URL</th><th>Events</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($outgoing as $sub) {
                            $ev = json_decode((string) $sub->events, true);
                            $subConditions = isset($sub->conditions) ? json_decode((string) $sub->conditions, true) : null;
                            $subHeaders = isset($sub->custom_headers) ? json_decode((string) $sub->custom_headers, true) : null;
                        ?>
                            <tr>
                                <td><?php echo $esc($sub->name); ?></td>
                                <td><code class="rw"><?php echo $esc($sub->url); ?></code></td>
                                <td><?php echo $esc(is_array($ev) ? implode(', ', $ev) : ''); ?></td>
                                <td><?php echo $sub->enabled ? '<span class="rw-badge ok">enabled</span>' : '<span class="rw-badge off">disabled</span>'; ?></td>
                                <td style="white-space:nowrap">
                                    <button type="button" class="btn btn-primary btn-sm rw-toggle-panel" data-panel="rw-sub-<?php echo (int) $sub->id; ?>"><?php echo $esc($t('rw_preview_advanced', 'Preview & advanced')); ?></button>
                                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/test_outgoing')); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $sub->id; ?>">
                                        <button class="btn btn-default btn-sm">Test ping</button>
                                    </form>
                                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/toggle_outgoing')); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $sub->id; ?>">
                                        <input type="hidden" name="enabled" value="<?php echo $sub->enabled ? 0 : 1; ?>">
                                        <button class="btn btn-default btn-sm"><?php echo $sub->enabled ? 'Disable' : 'Enable'; ?></button>
                                    </form>
                                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/delete_outgoing')); ?>" style="display:inline" class="rw-confirm" data-text="Delete this subscription and its delivery log?">
                                        <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $sub->id; ?>">
                                        <button class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <tr><td colspan="5" style="padding:0;border:0">
                            <div class="rw-panel rw-subscription" id="rw-sub-<?php echo (int) $sub->id; ?>"
                                 data-id="<?php echo (int) $sub->id; ?>"
                                 data-conditions="<?php echo $esc(json_encode(is_array($subConditions) ? $subConditions : array())); ?>"
                                 data-headers="<?php echo $esc(json_encode(is_array($subHeaders) ? $subHeaders : new stdClass())); ?>">
                                <?php echo csrf_field(); ?>
                                <div class="rw-grid">
                                    <div>
                                        <h5><?php echo $esc($t('rw_payload_preview', 'Payload preview')); ?></h5>
                                        <select class="form-control rw-preview-event" style="margin-bottom:10px">
                                            <?php foreach ((is_array($ev) && $ev ? $ev : array('lead.created')) as $event) { ?>
                                                <option value="<?php echo $esc($event); ?>"><?php echo $esc($event); ?></option>
                                            <?php } ?>
                                        </select>
                                        <div class="rw-tree rw-preview-tree"></div>
                                        <p class="text-muted" style="margin-top:8px">Headers: <code class="rw">X-Rise-Event</code>, <code class="rw">X-Rise-Delivery</code>, <code class="rw">X-Rise-Signature</code></p>
                                    </div>
                                    <div>
                                        <h5><?php echo $esc($t('rw_conditions', 'Conditions')); ?> <small class="text-muted"><?php echo $esc($t('rw_out_conditions_help', '(only send when all match, paths like data.status)')); ?></small></h5>
                                        <div class="rw-condrows"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-cond">+ <?php echo $esc($t('rw_add_condition', 'Add condition')); ?></button>
                                        <h5 style="margin-top:16px"><?php echo $esc($t('rw_custom_headers', 'Custom headers')); ?></h5>
                                        <div class="rw-headerrows"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-header">+ <?php echo $esc($t('rw_add_header', 'Add header')); ?></button>
                                        <div style="margin-top:12px"><button type="button" class="btn btn-primary btn-sm rw-save-sub-advanced"><?php echo $esc($t('rw_save', 'Save')); ?></button></div>
                                    </div>
                                </div>
                            </div>
                            </td></tr>
                        <?php } ?>
                        <?php if (!$outgoing) { ?><tr><td colspan="5" class="text-muted">No outgoing subscriptions yet.</td></tr><?php } ?>
                        </tbody>
                    </table></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4><?php echo $esc($t('rw_deliveries', 'Deliveries')); ?>
                    <a class="btn btn-default btn-sm" style="float:right" href="<?php echo $esc(get_uri('webhooks_settings/export_logs?type=deliveries')); ?>"><?php echo $esc($t('rw_export_csv', 'Export CSV')); ?></a></h4></div>
                <div class="card-body">
                    <form method="get" action="<?php echo $esc(get_uri('webhooks_settings')); ?>" class="row" style="margin-bottom:12px">
                        <div class="col-md-5"><input type="text" name="q_out" class="form-control" placeholder="<?php echo $esc($t('rw_search_payload', 'Search payload / response…')); ?>" value="<?php echo $esc($filters['q_out']); ?>"></div>
                        <div class="col-md-3"><select name="status" class="form-control">
                            <option value=""><?php echo $esc($t('rw_all_statuses', 'All statuses')); ?></option>
                            <?php foreach (array('delivered', 'failed', 'retrying', 'pending') as $st) { ?>
                                <option value="<?php echo $st; ?>"<?php echo $filters['status'] === $st ? ' selected' : ''; ?>><?php echo $st; ?></option><?php } ?>
                        </select></div>
                        <div class="col-md-3"><select name="event" class="form-control">
                            <option value=""><?php echo $esc($t('rw_all_events', 'All events')); ?></option>
                            <?php foreach ($events as $event) { ?>
                                <option value="<?php echo $esc($event); ?>"<?php echo $filters['event'] === $event ? ' selected' : ''; ?>><?php echo $esc($event); ?></option><?php } ?>
                        </select></div>
                        <div class="col-md-1"><button class="btn btn-primary btn-block"><?php echo $esc($t('rw_filter', 'Filter')); ?></button></div>
                    </form>
                    <div class="table-responsive"><table class="table table-hover">
                    <thead><tr><th>When</th><th>Event</th><th>Status</th><th>Attempts</th><th>HTTP</th><th>Next retry</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($deliveries as $d) { ?>
                        <tr><td><?php echo $esc($d->created_at); ?></td><td><?php echo $esc($d->event); ?></td>
                        <td><span class="rw-badge <?php echo $d->status === 'delivered' ? 'ok' : ($d->status === 'failed' ? 'bad' : 'wait'); ?>"><?php echo $esc($d->status); ?></span></td>
                        <td><?php echo (int) $d->attempts; ?></td><td><?php echo $esc($d->response_code ?: '—'); ?></td>
                        <td><?php echo $esc($d->next_retry_at ?: '—'); ?></td>
                        <td style="white-space:nowrap">
                            <button type="button" class="btn btn-default btn-sm rw-toggle-panel" data-panel="rw-del-<?php echo (int) $d->id; ?>"><?php echo $esc($t('rw_view', 'View')); ?></button>
                            <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/replay_delivery')); ?>" style="display:inline" class="rw-confirm" data-text="Resend this delivery now?">
                                <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $d->id; ?>">
                                <button class="btn btn-primary btn-sm"><?php echo $esc($t('rw_replay', 'Replay')); ?></button>
                            </form>
                        </td></tr>
                        <tr><td colspan="7" style="padding:0;border:0"><div class="rw-panel" id="rw-del-<?php echo (int) $d->id; ?>">
                            <div class="rw-grid">
                                <div><h5><?php echo $esc($t('rw_sent_payload', 'Sent payload')); ?></h5>
                                    <div class="rw-tree" data-json="<?php echo $esc($d->payload); ?>"></div>
                                    <h5 style="margin-top:12px"><?php echo $esc($t('rw_sent_headers', 'Sent headers')); ?></h5>
                                    <pre class="rw-pre"><?php echo $esc(isset($d->headers) && $d->headers ? implode("\n", (array) json_decode((string) $d->headers, true)) : '—'); ?></pre></div>
                                <div><h5><?php echo $esc($t('rw_response', 'Response')); ?> (HTTP <?php echo $esc($d->response_code ?: '—'); ?>)</h5>
                                    <pre class="rw-pre"><?php echo $esc($d->response_body ?: '—'); ?></pre></div>
                            </div>
                        </div></td></tr>
                    <?php } ?>
                    <?php if (!$deliveries) { ?><tr><td colspan="7" class="text-muted">No deliveries match.</td></tr><?php } ?>
                    </tbody>
                    </table></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4><?php echo $esc($t('rw_incoming_payloads', 'Incoming payloads')); ?>
                    <a class="btn btn-default btn-sm" style="float:right" href="<?php echo $esc(get_uri('webhooks_settings/export_logs?type=incoming')); ?>"><?php echo $esc($t('rw_export_csv', 'Export CSV')); ?></a></h4></div>
                <div class="card-body">
                    <form method="get" action="<?php echo $esc(get_uri('webhooks_settings')); ?>" class="row" style="margin-bottom:12px">
                        <div class="col-md-7"><input type="text" name="q_in" class="form-control" placeholder="<?php echo $esc($t('rw_search_payload', 'Search payload / result…')); ?>" value="<?php echo $esc($filters['q_in']); ?>"></div>
                        <div class="col-md-4"><select name="endpoint" class="form-control">
                            <option value="0"><?php echo $esc($t('rw_all_endpoints', 'All endpoints')); ?></option>
                            <?php foreach ($incoming as $ep) { ?>
                                <option value="<?php echo (int) $ep->id; ?>"<?php echo (int) $filters['endpoint'] === (int) $ep->id ? ' selected' : ''; ?>><?php echo $esc($ep->name); ?></option><?php } ?>
                        </select></div>
                        <div class="col-md-1"><button class="btn btn-primary btn-block"><?php echo $esc($t('rw_filter', 'Filter')); ?></button></div>
                    </form>
                    <div class="table-responsive"><table class="table table-hover">
                    <thead><tr><th>When</th><th>Result</th><th>IP</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($incoming_log as $log) { ?>
                        <tr><td><?php echo $esc($log->created_at); ?></td><td><?php echo $esc($log->result); ?></td>
                        <td><?php echo $esc(isset($log->ip) ? $log->ip : '—'); ?></td>
                        <td style="white-space:nowrap">
                            <button type="button" class="btn btn-default btn-sm rw-toggle-panel" data-panel="rw-log-<?php echo (int) $log->id; ?>"><?php echo $esc($t('rw_view', 'View')); ?></button>
                            <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/replay_incoming')); ?>" style="display:inline" class="rw-confirm" data-text="Re-process this payload through its endpoint action again?">
                                <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $log->id; ?>">
                                <button class="btn btn-primary btn-sm"><?php echo $esc($t('rw_replay', 'Replay')); ?></button>
                            </form>
                        </td></tr>
                        <tr><td colspan="4" style="padding:0;border:0"><div class="rw-panel" id="rw-log-<?php echo (int) $log->id; ?>">
                            <div class="rw-grid">
                                <div><h5><?php echo $esc($t('rw_received_data', 'Received data')); ?></h5>
                                    <div class="rw-tree" data-json="<?php echo $esc($log->payload); ?>"></div></div>
                                <div><h5><?php echo $esc($t('rw_request_headers', 'Request headers')); ?></h5>
                                    <pre class="rw-pre"><?php
                                        $hdrs = isset($log->headers) ? json_decode((string) $log->headers, true) : null;
                                        if (is_array($hdrs)) {
                                            foreach ($hdrs as $hn => $hv) { echo $esc($hn . ': ' . $hv) . "\n"; }
                                        } else { echo '—'; }
                                    ?></pre></div>
                            </div>
                        </div></td></tr>
                    <?php } ?>
                    <?php if (!$incoming_log) { ?><tr><td colspan="4" class="text-muted">Nothing received yet.</td></tr><?php } ?>
                    </tbody>
                    </table></div>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="rw-modal-bg" id="rw-modal-bg">
    <div class="rw-modal">
        <h4>Are you sure?</h4>
        <p id="rw-modal-text"></p>
        <button type="button" class="btn btn-default" id="rw-modal-cancel">Cancel</button>
        <button type="button" class="btn btn-danger" id="rw-modal-ok" style="float:right">Yes, continue</button>
    </div>
</div>
<div class="rw-toast" id="rw-toast"></div>
<script>
window.RW = {
    targetFields: <?php echo json_encode($target_fields); ?>,
    samplePayload: <?php echo json_encode($sample_payload); ?>,
    outgoingSamples: <?php echo json_encode($outgoing_samples); ?>,
    saveActionsUrl: <?php echo json_encode(get_uri('webhooks_settings/save_actions')); ?>,
    saveMappingUrl: <?php echo json_encode(get_uri('webhooks_settings/save_mapping')); ?>,
    saveIncomingAdvancedUrl: <?php echo json_encode(get_uri('webhooks_settings/save_incoming_advanced')); ?>,
    saveOutgoingAdvancedUrl: <?php echo json_encode(get_uri('webhooks_settings/save_outgoing_advanced')); ?>,
    captureUrl: <?php echo json_encode(get_uri('webhooks_settings/capture_status')); ?>
};
</script>
<script>
(function () {
    var toast = document.getElementById('rw-toast');
    function showToast(text) {
        toast.textContent = text; toast.style.display = 'block';
        setTimeout(function () { toast.style.display = 'none'; }, 4500);
    }
    <?php if (!empty($message)) { ?>showToast(<?php echo json_encode($message); ?>);<?php } ?>

    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    }
    function typeOf(v) {
        return v === null ? 'null' : Array.isArray(v) ? 'array' : typeof v;
    }
    // Expandable JSON tree; leaf keys clickable (data-path) when onPick given.
    function renderTree(container, data, onPick) {
        container.innerHTML = '';
        function build(value, path) {
            var ul = el('ul');
            Object.keys(value || {}).forEach(function (key) {
                var v = value[key], p = path ? path + '.' + key : key, li = el('li');
                if (v && typeof v === 'object' && Object.keys(v).length) {
                    var det = el('details'); det.open = true;
                    var sum = el('summary');
                    sum.appendChild(el('span', 'rw-key', key));
                    sum.appendChild(el('span', 'rw-type', '  ' + typeOf(v) + ' · ' + Object.keys(v).length));
                    det.appendChild(sum); det.appendChild(build(v, p)); li.appendChild(det);
                } else {
                    var k = el('span', 'rw-key', key);
                    k.title = 'Click to map ' + p;
                    if (onPick) k.addEventListener('click', function () { onPick(p); });
                    li.appendChild(k);
                    li.appendChild(el('span', 'rw-type', ' ' + typeOf(v) + '  '));
                    li.appendChild(el('span', 'rw-val', v === null ? 'null' : String(v)));
                }
                ul.appendChild(li);
            });
            return ul;
        }
        if (data && typeof data === 'object' && Object.keys(data).length) {
            container.appendChild(build(data, ''));
        } else {
            container.appendChild(el('span', 'text-muted', 'Empty / not JSON'));
        }
    }
    function flatten(data, prefix, out) {
        out = out || [];
        Object.keys(data || {}).forEach(function (key) {
            var v = data[key], p = prefix ? prefix + '.' + key : key;
            if (v && typeof v === 'object' && Object.keys(v).length) flatten(v, p, out);
            else out.push({path: p, type: typeOf(v), sample: v === null ? 'null' : String(v)});
        });
        return out;
    }
    document.querySelectorAll('.rw-tree[data-json]').forEach(function (box) {
        var data = null;
        try { data = JSON.parse(box.getAttribute('data-json')); } catch (e) {}
        renderTree(box, data, null);
    });

    document.querySelectorAll('.rw-toggle-panel').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var panel = document.getElementById(btn.getAttribute('data-panel'));
            if (panel) panel.classList.toggle('open');
        });
    });
    document.querySelectorAll('.rw-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            if (input && navigator.clipboard) {
                navigator.clipboard.writeText(input.value).then(function () { showToast('Copied to clipboard.'); });
            }
        });
    });
    var pendingForm = null, bg = document.getElementById('rw-modal-bg');
    document.querySelectorAll('form.rw-confirm').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault(); pendingForm = form;
            document.getElementById('rw-modal-text').textContent = form.getAttribute('data-text') || 'This cannot be undone.';
            bg.style.display = 'flex';
        });
    });
    document.getElementById('rw-modal-cancel').addEventListener('click', function () { bg.style.display = 'none'; pendingForm = null; });
    document.getElementById('rw-modal-ok').addEventListener('click', function () {
        bg.style.display = 'none';
        if (pendingForm) pendingForm.submit();
    });

    function csrfOf(panel) {
        var input = panel.querySelector('input[type="hidden"]');
        return input ? [input.name, input.value] : ['rise_csrf_token', ''];
    }
    function postForm(url, panel, fields) {
        var body = new URLSearchParams(), csrf = csrfOf(panel);
        body.append(csrf[0], csrf[1]);
        Object.keys(fields).forEach(function (k) { body.append(k, fields[k]); });
        return fetch(url, {method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest'}, body: body})
            .then(function (r) { return r.json(); });
    }

    var OPS = ['equals', 'not_equals', 'contains', 'exists', 'not_exists', 'gt', 'lt'];
    function conditionRow(cond) {
        cond = cond || {};
        var row = el('div', 'rw-condrow');
        var path = el('input', 'form-control rw-cond-path'); path.placeholder = 'payload.path'; path.value = cond.path || '';
        var op = el('select', 'form-control rw-cond-op');
        OPS.forEach(function (o) { var opt = el('option', '', o); opt.value = o; if (cond.op === o) opt.selected = true; op.appendChild(opt); });
        var val = el('input', 'form-control rw-cond-value'); val.placeholder = 'value'; val.value = cond.value || '';
        var del = el('button', 'btn btn-default btn-sm', '×'); del.type = 'button';
        del.addEventListener('click', function () { row.remove(); });
        row.append(path, op, val, del);
        return row;
    }
    function readConditions(panel) {
        var out = [];
        panel.querySelectorAll('.rw-condrow').forEach(function (row) {
            var path = row.querySelector('.rw-cond-path').value.trim();
            if (path) out.push({path: path, op: row.querySelector('.rw-cond-op').value,
                value: row.querySelector('.rw-cond-value').value});
        });
        return out;
    }

    // ---- incoming endpoint panels (multi-action pipeline) ----
    document.querySelectorAll('.rw-endpoint').forEach(function (panel) {
        var treeBox = panel.querySelector('.rw-tree-box'),
            fieldsBox = panel.querySelector('.rw-fields'),
            actionsBox = panel.querySelector('.rw-actions'),
            jsonBox = panel.querySelector('.rw-mapping-json'),
            dedupeInput = panel.querySelector('.rw-dedupe'),
            activeCard = null;
        dedupeInput.value = panel.getAttribute('data-dedupe') || '';
        var TYPES = ['lead', 'client', 'project', 'task', 'ticket', 'none'];

        function renumber() {
            actionsBox.querySelectorAll('.rw-action-card').forEach(function (card, i) {
                card.querySelector('.rw-step').textContent = i + 1;
            });
            refreshJson();
        }
        function readCard(card) {
            var mapping = {};
            card.querySelectorAll('.rw-maprows > div').forEach(function (wrap) {
                var target = wrap.querySelector('.rw-map-target').value,
                    path = wrap.querySelector('.rw-map-path').value.trim(),
                    fromStep = wrap.querySelector('.rw-map-from').value.trim(),
                    def = wrap.querySelector('.rw-map-default').value,
                    concat = wrap.querySelector('.rw-map-concat').value.split(',')
                        .map(function (x) { return x.trim(); }).filter(Boolean),
                    sep = wrap.querySelector('.rw-map-sep').value;
                if (!target || (!path && !fromStep && !def && !concat.length)) return;
                if (fromStep || def || concat.length) {
                    var spec = {};
                    if (path) spec.path = path;
                    if (fromStep) spec.from_step = fromStep;
                    if (def) spec.default = def;
                    if (concat.length) { spec.concat = concat; spec.separator = sep; }
                    mapping[target] = spec;
                } else { mapping[target] = path; }
            });
            var conds = [];
            card.querySelectorAll('.rw-condrow').forEach(function (row) {
                var path = row.querySelector('.rw-cond-path').value.trim();
                if (path) conds.push({path: path, op: row.querySelector('.rw-cond-op').value,
                    value: row.querySelector('.rw-cond-value').value});
            });
            return {
                key: card.querySelector('.rw-act-key').value.trim(),
                type: card.querySelector('.rw-act-type').value,
                enabled: card.querySelector('.rw-act-enabled').checked,
                loop_path: card.querySelector('.rw-act-loop').value.trim(),
                mapping: mapping, conditions: conds
            };
        }
        function readActions() {
            return Array.prototype.map.call(actionsBox.querySelectorAll('.rw-action-card'), readCard);
        }
        function refreshJson() { jsonBox.textContent = JSON.stringify(readActions(), null, 2); }

        function addMapRow(card, path, target, spec) {
            spec = (spec && typeof spec === 'object') ? spec : {};
            var rowsBox = card.querySelector('.rw-maprows');
            var wrap = el('div');
            var row = el('div', 'rw-maprow');
            var input = el('input', 'form-control rw-map-path');
            input.placeholder = 'incoming.path'; input.value = path || spec.path || '';
            var sel = el('select', 'form-control rw-map-target');
            var fields = window.RW.targetFields[card.querySelector('.rw-act-type').value] || {};
            Object.keys(fields).forEach(function (f) {
                var opt = el('option', '', fields[f] + ' (' + f + ')');
                opt.value = f; if (f === target) opt.selected = true;
                sel.appendChild(opt);
            });
            var del = el('button', 'btn btn-default btn-sm', '×'); del.type = 'button';
            del.addEventListener('click', function () { wrap.remove(); refreshJson(); });
            row.append(input, el('span', 'arrow', '→'), sel, del);
            var tr = el('div', 'rw-transform');
            tr.style.gridTemplateColumns = '1fr 1fr 1fr 60px';
            var from = el('input', 'form-control rw-map-from');
            from.placeholder = 'From earlier step key (e.g. client)'; from.value = spec.from_step || '';
            var def = el('input', 'form-control rw-map-default');
            def.placeholder = 'Default (optional)'; def.value = spec.default || '';
            var concat = el('input', 'form-control rw-map-concat');
            concat.placeholder = 'Concat: first, last'; concat.value = (spec.concat || []).join(', ');
            var sep = el('input', 'form-control rw-map-sep');
            sep.placeholder = 'Sep'; sep.value = spec.separator !== undefined ? spec.separator : ' ';
            [input, from, def, concat, sep].forEach(function (n) { n.addEventListener('input', refreshJson); });
            sel.addEventListener('change', refreshJson);
            tr.append(from, def, concat, sep);
            wrap.append(row, tr);
            rowsBox.appendChild(wrap);
            refreshJson();
        }

        function addAction(action) {
            action = action || {type: 'task', enabled: true, mapping: {}, conditions: []};
            var card = el('div', 'rw-action-card' + (action.enabled === false ? ' off' : ''));
            card.addEventListener('click', function () { activeCard = card; });
            var head = el('div', 'rw-action-head');
            head.appendChild(el('span', 'rw-step', '1'));
            var typeSel = el('select', 'form-control rw-act-type'); typeSel.style.width = 'auto';
            TYPES.forEach(function (t) {
                var opt = el('option', '', 'Create ' + t); opt.value = t;
                if (action.type === t) opt.selected = true;
                typeSel.appendChild(opt);
            });
            var key = el('input', 'form-control rw-act-key');
            key.placeholder = 'step key (e.g. client)'; key.style.width = '150px'; key.value = action.key || '';
            var enLabel = el('label', '', ' Enabled ');
            var en = el('input', 'rw-act-enabled'); en.type = 'checkbox'; en.checked = action.enabled !== false;
            en.addEventListener('change', function () { card.classList.toggle('off', !en.checked); refreshJson(); });
            enLabel.prepend(en);
            var up = el('button', 'btn btn-default btn-sm', '↑'); up.type = 'button';
            var down = el('button', 'btn btn-default btn-sm', '↓'); down.type = 'button';
            var del = el('button', 'btn btn-danger btn-sm', 'Delete'); del.type = 'button';
            up.addEventListener('click', function () { if (card.previousElementSibling) actionsBox.insertBefore(card, card.previousElementSibling); renumber(); });
            down.addEventListener('click', function () { if (card.nextElementSibling) actionsBox.insertBefore(card.nextElementSibling, card); renumber(); });
            del.addEventListener('click', function () { card.remove(); renumber(); });
            head.append(typeSel, key, enLabel, up, down, del);
            card.appendChild(head);
            var loopWrap = el('div', 'form-group');
            var loop = el('input', 'form-control rw-act-loop');
            loop.placeholder = 'Loop over array path (optional, e.g. items — one record per item)';
            loop.value = action.loop_path || '';
            loop.addEventListener('input', refreshJson);
            loopWrap.appendChild(loop); card.appendChild(loopWrap);
            card.appendChild(el('div', 'rw-maprows'));
            var addRowBtn = el('button', 'btn btn-default btn-sm', '+ Add mapping'); addRowBtn.type = 'button';
            addRowBtn.addEventListener('click', function () { addMapRow(card, '', null, {}); });
            card.appendChild(addRowBtn);
            var condTitle = el('h5', '', 'Step conditions'); condTitle.style.marginTop = '12px';
            card.appendChild(condTitle);
            card.appendChild(el('div', 'rw-condrows'));
            var addCondBtn = el('button', 'btn btn-default btn-sm', '+ Add condition'); addCondBtn.type = 'button';
            addCondBtn.addEventListener('click', function () {
                card.querySelector('.rw-condrows').appendChild(conditionRow());
            });
            card.appendChild(addCondBtn);
            actionsBox.appendChild(card);
            var mapping = action.mapping || {};
            Object.keys(mapping).forEach(function (target) {
                var spec = mapping[target];
                addMapRow(card, typeof spec === 'string' ? spec : (spec.path || ''), target, spec);
            });
            if (!Object.keys(mapping).length && action.type !== 'none') addMapRow(card, '', null, {});
            (action.conditions || []).forEach(function (c) {
                card.querySelector('.rw-condrows').appendChild(conditionRow(c));
            });
            typeSel.addEventListener('change', function () {
                var old = readCard(card); old.type = typeSel.value; old.mapping = {};
                var fresh = addAction(old);
                actionsBox.insertBefore(fresh, card); card.remove(); renumber();
            });
            [key].forEach(function (n) { n.addEventListener('input', refreshJson); });
            activeCard = card;
            renumber();
            return card;
        }

        var initial = [];
        try { initial = JSON.parse(panel.getAttribute('data-actions') || '[]'); } catch (e) {}
        if (!initial.length) initial = [{key: 'step1', type: panel.getAttribute('data-action') || 'lead', enabled: true, mapping: {}}];
        initial.forEach(addAction);
        panel.querySelector('.rw-add-action').addEventListener('click', function () {
            addAction({key: 'step' + (actionsBox.children.length + 1), type: 'task', enabled: true, mapping: {}});
        });
        panel.querySelector('.rw-save-actions').addEventListener('click', function () {
            postForm(window.RW.saveActionsUrl, panel, {
                id: panel.getAttribute('data-id'), actions: JSON.stringify(readActions())
            }).then(function (res) {
                showToast(res.success ? 'Pipeline saved (' + res.actions.length + ' actions).' : ('Save failed: ' + (res.error || 'unknown')));
                if (res.success) panel.setAttribute('data-actions', JSON.stringify(res.actions));
            }).catch(function () { showToast('Save failed — check your connection.'); });
        });

        function showPayload(data) {
            renderTree(treeBox, data, function (path) {
                if (activeCard) { addMapRow(activeCard, path, null, {}); showToast('Added mapping for ' + path); }
            });
            fieldsBox.innerHTML = '';
            flatten(data).forEach(function (f) {
                var btn = el('button', 'rw-field'); btn.type = 'button';
                btn.appendChild(el('code', '', f.path));
                btn.appendChild(el('span', '', f.type + ' · ' + f.sample));
                btn.addEventListener('click', function () { if (activeCard) addMapRow(activeCard, f.path, null, {}); });
                fieldsBox.appendChild(btn);
            });
        }
        var condBox = panel.querySelector(':scope .rw-grid > div:last-child > .rw-condrows'), conds = [];
        // Global conditions/dedupe section (endpoint level).
        var globalCondBox = null;
        panel.querySelectorAll('.rw-condrows').forEach(function (b) { if (!b.closest('.rw-action-card')) globalCondBox = b; });
        try { conds = JSON.parse(panel.getAttribute('data-conditions') || '[]'); } catch (e) {}
        if (globalCondBox) {
            conds.forEach(function (c) { globalCondBox.appendChild(conditionRow(c)); });
            var addGlobal = panel.querySelector('.rw-add-cond');
            if (addGlobal) addGlobal.addEventListener('click', function () { globalCondBox.appendChild(conditionRow()); });
        }
        panel.querySelector('.rw-use-sample').addEventListener('click', function () { showPayload(window.RW.samplePayload); });
        panel.querySelector('.rw-payload-select').addEventListener('change', function (e) {
            if (!e.target.value) return;
            try { showPayload(JSON.parse(e.target.value)); } catch (err) { showToast('That payload is not JSON.'); }
        });
        var select = panel.querySelector('.rw-payload-select');
        if (select.options.length > 1) {
            try { showPayload(JSON.parse(select.options[1].value)); } catch (e) {}
        }
        panel.querySelector('.rw-save-advanced').addEventListener('click', function () {
            var out = [];
            if (globalCondBox) globalCondBox.querySelectorAll('.rw-condrow').forEach(function (row) {
                var path = row.querySelector('.rw-cond-path').value.trim();
                if (path) out.push({path: path, op: row.querySelector('.rw-cond-op').value,
                    value: row.querySelector('.rw-cond-value').value});
            });
            postForm(window.RW.saveIncomingAdvancedUrl, panel, {
                id: panel.getAttribute('data-id'),
                conditions: JSON.stringify(out),
                dedupe_path: dedupeInput.value.trim()
            }).then(function (res) {
                showToast(res.success ? 'Conditions & dedupe saved.' : 'Save failed.');
            }).catch(function () { showToast('Save failed — check your connection.'); });
        });
        var timer = null, waiting = panel.querySelector('.rw-waiting');
        function stopCapture() {
            if (timer) clearInterval(timer);
            timer = null; waiting.classList.remove('on');
        }
        panel.querySelector('.rw-capture-stop').addEventListener('click', stopCapture);
        panel.querySelector('.rw-capture').addEventListener('click', function () {
            stopCapture();
            waiting.classList.add('on');
            var since = parseInt(panel.getAttribute('data-latest-log') || '0', 10), tries = 0;
            timer = setInterval(function () {
                tries++;
                if (tries > 60) { stopCapture(); showToast('Capture timed out — no test data received.'); return; }
                fetch(window.RW.captureUrl + '?id=' + panel.getAttribute('data-id') + '&since=' + since,
                    {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res.found) {
                            stopCapture();
                            panel.setAttribute('data-latest-log', res.log_id);
                            showPayload(res.payload);
                            showToast('Test data captured: ' + res.result);
                        }
                    }).catch(function () {});
            }, 3000);
        });
    });


    // ---- outgoing subscription panels ----
    document.querySelectorAll('.rw-subscription').forEach(function (panel) {
        var treeBox = panel.querySelector('.rw-preview-tree'),
            eventSelect = panel.querySelector('.rw-preview-event');
        function preview() {
            renderTree(treeBox, window.RW.outgoingSamples[eventSelect.value] || {}, null);
        }
        eventSelect.addEventListener('change', preview);
        preview();
        var condBox = panel.querySelector('.rw-condrows'), conds = [];
        try { conds = JSON.parse(panel.getAttribute('data-conditions') || '[]'); } catch (e) {}
        conds.forEach(function (c) { condBox.appendChild(conditionRow(c)); });
        panel.querySelector('.rw-add-cond').addEventListener('click', function () { condBox.appendChild(conditionRow()); });
        var headerBox = panel.querySelector('.rw-headerrows'), headers = {};
        try { headers = JSON.parse(panel.getAttribute('data-headers') || '{}'); } catch (e) {}
        function headerRow(name, value) {
            var row = el('div', 'rw-condrow');
            row.style.gridTemplateColumns = '1fr 1.4fr 34px';
            var n = el('input', 'form-control rw-header-name'); n.placeholder = 'X-Custom-Header'; n.value = name || '';
            var v = el('input', 'form-control rw-header-value'); v.placeholder = 'value'; v.value = value || '';
            var del = el('button', 'btn btn-default btn-sm', '×'); del.type = 'button';
            del.addEventListener('click', function () { row.remove(); });
            row.append(n, v, del);
            headerBox.appendChild(row);
        }
        Object.keys(headers).forEach(function (name) { headerRow(name, headers[name]); });
        panel.querySelector('.rw-add-header').addEventListener('click', function () { headerRow('', ''); });
        panel.querySelector('.rw-save-sub-advanced').addEventListener('click', function () {
            var out = {};
            headerBox.querySelectorAll('.rw-condrow').forEach(function (row) {
                var name = row.querySelector('.rw-header-name').value.trim();
                if (name) out[name] = row.querySelector('.rw-header-value').value;
            });
            postForm(window.RW.saveOutgoingAdvancedUrl, panel, {
                id: panel.getAttribute('data-id'),
                conditions: JSON.stringify(readConditions(panel)),
                custom_headers: JSON.stringify(out)
            }).then(function (res) {
                showToast(res.success ? 'Subscription settings saved.' : 'Save failed.');
            }).catch(function () { showToast('Save failed — check your connection.'); });
        });
    });
})();
</script>
