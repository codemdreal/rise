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

.rw-chip{display:inline-flex;align-items:center;gap:6px;background:#f3efff;border:1px solid #ddd0fb;color:#4c1d95;border-radius:999px;padding:4px 10px;font-size:12px;font-family:ui-monospace,Menlo,Consolas,monospace;cursor:grab;user-select:none}
.rw-chip:active{cursor:grabbing}.rw-chip:hover{border-color:#6d28d9}
.rw-chip .t{color:#8a8a94;font-family:inherit}
.rw-fields{display:flex;flex-wrap:wrap;gap:6px}
.rw-target{border:1px solid #e7e7ee;border-radius:10px;padding:9px 11px;margin-bottom:8px;background:#fff;transition:border-color .12s,background .12s}
.rw-target.mapped{border-color:#c4b5fd;background:#faf8ff}
.rw-target.drop{border-color:#6d28d9;background:#f3efff;box-shadow:0 0 0 2px #ddd0fb inset}
.rw-target label{font-size:12.5px;font-weight:600;color:#33333c;margin:0 0 5px;display:flex;justify-content:space-between}
.rw-target label code{color:#9ca3af;font-weight:400}
.rw-expr{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12.5px;background:#fafafc}
.rw-expr:focus{background:#fff;border-color:#6d28d9;box-shadow:0 0 0 2px #ede9fe}
.rw-preview{font-size:12.5px;color:#0f766e;margin-top:5px;word-break:break-all}
.rw-preview:before{content:'= ';color:#9ca3af}
.rw-preview.empty{color:#b6b6bf}
.rw-clear{border:0;background:none;color:#9ca3af;cursor:pointer;font-size:15px;line-height:1;padding:0 2px}
.rw-clear:hover{color:#b91c1c}
.rw-step-preview{display:none;margin-top:10px}
.rw-step-preview.open{display:block}
.rw-step-preview .rw-flow-wrap{position:relative;border:1px solid #e2e2ea;border-radius:16px;overflow:hidden;background:#f7f7fa}
.rw-flow-toolbar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;background:#fff;border-bottom:1px solid #e7e7ee;padding:10px 12px}
.rw-flow-toolbar .sp{flex:1}
.rw-canvas{position:relative;height:560px;overflow:hidden;cursor:grab;background-image:radial-gradient(circle,#d4d4de 1.2px,transparent 1.2px);background-size:22px 22px}
.rw-canvas.panning{cursor:grabbing}
.rw-world{position:absolute;left:0;top:0;width:4000px;height:3000px;transform-origin:0 0}
.rw-wires{position:absolute;left:0;top:0;width:4000px;height:3000px;overflow:visible;pointer-events:none}
.rw-wires path{fill:none;stroke:#a78bfa;stroke-width:2.5;pointer-events:stroke;cursor:pointer}
.rw-wires path.sel{stroke:#6d28d9;stroke-width:3.5}
.rw-wires path.temp{stroke:#6d28d9;stroke-dasharray:6 5}
.rw-wires text{font-size:11px;fill:#6d28d9;font-weight:700}
.rw-node{position:absolute;width:216px;background:#fff;border:1.5px solid #e2e2ea;border-radius:14px;box-shadow:0 4px 16px rgba(22,22,26,.08);user-select:none;cursor:pointer}
.rw-node.sel{border-color:#6d28d9;box-shadow:0 0 0 3px #ede9fe,0 8px 22px rgba(22,22,26,.12)}
.rw-node.off{opacity:.5}
.rw-node-head{display:flex;align-items:center;gap:9px;padding:11px 12px;cursor:grab}
.rw-node-head:active{cursor:grabbing}
.rw-node-ic{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;flex:none}
.rw-node-ic svg{width:18px;height:18px}
.rw-node-title{font-weight:700;font-size:13.5px;color:#16161a;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.rw-node-sub{font-size:11.5px;color:#8a8a94;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.rw-node-badge{display:none;margin:0 12px 11px;padding:4px 9px;border-radius:999px;font-size:11px;font-weight:700}
.rw-node-badge.on{display:inline-block}
.rw-node-badge.ok{background:#dcfce7;color:#15803d}.rw-node-badge.err{background:#fee2e2;color:#b91c1c}
.rw-node-badge.warn{background:#fef3c7;color:#b45309}.rw-node-badge.info{background:#ede9fe;color:#6d28d9}
.rw-port{position:absolute;width:14px;height:14px;border-radius:50%;background:#fff;border:2.5px solid #a78bfa;z-index:3;cursor:crosshair}
.rw-port:hover{background:#6d28d9;border-color:#6d28d9;transform:scale(1.25)}
.rw-port.in{left:-8px;top:50%;margin-top:-7px}
.rw-port.out{right:-8px;top:50%;margin-top:-7px}
.rw-port.out-true{right:-8px;top:32%;margin-top:-7px;border-color:#22c55e}
.rw-port.out-false{right:-8px;top:68%;margin-top:-7px;border-color:#f59e0b}
.rw-port-lbl{position:absolute;right:10px;font-size:10px;font-weight:700;color:#8a8a94}
.rw-palette{position:absolute;left:12px;top:12px;z-index:5;background:#fff;border:1px solid #e7e7ee;border-radius:14px;padding:10px;width:168px;box-shadow:0 6px 20px rgba(22,22,26,.08)}
.rw-palette h6{margin:0 0 8px;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#8a8a94}
.rw-pal-btn{display:flex;align-items:center;gap:8px;width:100%;text-align:left;background:#fafafc;border:1px solid #e7e7ee;border-radius:9px;padding:7px 9px;margin-bottom:6px;font-size:12.5px;font-weight:600;color:#33333c;cursor:pointer}
.rw-pal-btn:hover{border-color:#6d28d9;background:#f3efff}
.rw-pal-dot{width:10px;height:10px;border-radius:3px;flex:none}
.rw-zoom{position:absolute;left:12px;bottom:12px;z-index:5;display:flex;gap:4px;background:#fff;border:1px solid #e7e7ee;border-radius:10px;padding:4px}
.rw-zoom button{border:0;background:#fafafc;border-radius:7px;width:30px;height:30px;font-size:15px;cursor:pointer;color:#33333c}
.rw-zoom button:hover{background:#f3efff}
.rw-zoom .zl{display:flex;align-items:center;font-size:11.5px;color:#8a8a94;padding:0 4px;min-width:42px;justify-content:center}
.rw-drawer{position:absolute;right:0;top:0;bottom:0;width:min(400px,92%);background:#fff;border-left:1px solid #e7e7ee;z-index:6;overflow-y:auto;padding:16px;box-shadow:-10px 0 30px rgba(22,22,26,.10);display:none}
.rw-drawer.open{display:block}
.rw-drawer h5{margin:14px 0 8px}
.rw-drawer-head{display:flex;align-items:center;gap:10px;margin-bottom:6px}
.rw-drawer-head .x{margin-left:auto;border:0;background:#f3f3f7;border-radius:8px;width:30px;height:30px;cursor:pointer;font-size:15px}
.rw-flow-hint{position:absolute;right:12px;bottom:12px;z-index:4;background:rgba(255,255,255,.92);border:1px solid #e7e7ee;border-radius:9px;padding:6px 10px;font-size:11.5px;color:#8a8a94}
.rw-pre{max-height:200px}
.rw-status-ok{color:#15803d;font-weight:700}.rw-status-err{color:#b91c1c;font-weight:700}.rw-status-skip{color:#b45309;font-weight:700}
.rw-drag-hint{font-size:12px;color:#8a8a94;margin:6px 0 10px}
.rw-tree .rw-key[draggable="true"]{cursor:grab}
.rw-adv summary{cursor:pointer;color:#8a8a94;font-size:11.5px;margin-top:5px}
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
                                    <button type="button" class="btn btn-primary btn-sm rw-toggle-panel" data-panel="rw-ep-<?php echo (int) $ep->id; ?>"><?php echo $esc($t('rw_visualize_map', 'Open flow builder')); ?></button>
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
                                 data-flow="<?php echo $esc(json_encode(isset($flow_by_endpoint[(int) $ep->id]) ? $flow_by_endpoint[(int) $ep->id] : array())); ?>"
                                 data-auth="<?php echo $esc(json_encode(isset($auth_by_endpoint[(int) $ep->id]) ? $auth_by_endpoint[(int) $ep->id] : array())); ?>">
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
                                <div class="rw-flow-wrap">
                                    <div class="rw-flow-toolbar">
                                        <strong>Flow builder</strong>
                                        <span class="text-muted">Drag nodes · drag from a port to connect · click a node to configure</span>
                                        <span class="sp"></span>
                                        <button type="button" class="btn btn-default btn-sm rw-test-flow">▶ Test flow</button>
                                        <button type="button" class="btn btn-danger btn-sm rw-execute-flow">▶ Execute flow</button>
                                        <button type="button" class="btn btn-primary btn-sm rw-save-flow">Save flow</button>
                                    </div>
                                    <div class="rw-canvas">
                                        <div class="rw-world">
                                            <svg class="rw-wires"></svg>
                                            <div class="rw-nodes"></div>
                                        </div>
                                        <div class="rw-palette"></div>
                                        <div class="rw-zoom">
                                            <button type="button" class="rw-zoom-out">−</button>
                                            <span class="zl">100%</span>
                                            <button type="button" class="rw-zoom-in">+</button>
                                            <button type="button" class="rw-zoom-fit" title="Reset view">⌂</button>
                                        </div>
                                        <div class="rw-flow-hint">Ctrl+scroll to zoom · drag background to pan · Del removes selected</div>
                                        <div class="rw-drawer"></div>
                                    </div>
                                </div>
                                <details class="rw-json" style="margin-top:12px"><summary>Endpoint conditions &amp; duplicate detection</summary>
                                    <div style="margin-top:10px">
                                        <div class="rw-condrows"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-cond">+ Add condition</button>
                                        <div class="form-group" style="margin-top:12px">
                                            <label>Duplicate detection field <small class="text-muted">(payload path, e.g. id or contact.email)</small></label>
                                            <input type="text" class="form-control rw-dedupe" placeholder="id">
                                        </div>
                                        <button type="button" class="btn btn-primary btn-sm rw-save-advanced">Save conditions &amp; dedupe</button>
                                    </div>
                                </details>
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
                                    <button type="button" class="btn btn-primary btn-sm rw-toggle-panel" data-panel="rw-sub-<?php echo (int) $sub->id; ?>"><?php echo $esc($t('rw_preview_advanced', 'Open flow builder')); ?></button>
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
                                 data-headers="<?php echo $esc(json_encode(is_array($subHeaders) ? $subHeaders : new stdClass())); ?>"
                                 data-url="<?php echo $esc($sub->url); ?>"
                                 data-event="<?php echo $esc(is_array($ev) && $ev ? $ev[0] : 'lead.created'); ?>"
                                 data-flow="<?php echo $esc(isset($sub->flow) && $sub->flow ? $sub->flow : ''); ?>">
                                <?php echo csrf_field(); ?>
                                <div class="rw-flow-wrap">
                                    <div class="rw-flow-toolbar">
                                        <strong>Flow builder</strong>
                                        <span class="text-muted">Drag nodes · drag from a port to connect · click a node to configure</span>
                                        <span class="sp"></span>
                                        <button type="button" class="btn btn-default btn-sm rw-test-flow">▶ Test flow</button>
                                        
                                        <button type="button" class="btn btn-primary btn-sm rw-save-flow">Save flow</button>
                                    </div>
                                    <div class="rw-canvas">
                                        <div class="rw-world">
                                            <svg class="rw-wires"></svg>
                                            <div class="rw-nodes"></div>
                                        </div>
                                        <div class="rw-palette"></div>
                                        <div class="rw-zoom">
                                            <button type="button" class="rw-zoom-out">−</button>
                                            <span class="zl">100%</span>
                                            <button type="button" class="rw-zoom-in">+</button>
                                            <button type="button" class="rw-zoom-fit" title="Reset view">⌂</button>
                                        </div>
                                        <div class="rw-flow-hint">Ctrl+scroll to zoom · drag background to pan · Del removes selected</div>
                                        <div class="rw-drawer"></div>
                                    </div>
                                </div>
                                <details class="rw-json" style="margin-top:12px"><summary>Subscription filter &amp; custom headers (legacy)</summary>
                                    <div style="margin-top:10px">
                                        <select class="form-control rw-preview-event" style="display:none"></select>
                                        <div class="rw-tree rw-preview-tree" style="display:none"></div>
                                        <h5>Conditions</h5>
                                        <div class="rw-condrows"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-cond">+ Add condition</button>
                                        <h5 style="margin-top:16px">Custom headers</h5>
                                        <div class="rw-headerrows"></div>
                                        <button type="button" class="btn btn-default btn-sm rw-add-header">+ Add header</button>
                                        <div style="margin-top:12px"><button type="button" class="btn btn-primary btn-sm rw-save-sub-advanced">Save</button></div>
                                    </div>
                                </details>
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
    captureUrl: <?php echo json_encode(get_uri('webhooks_settings/capture_status')); ?>,
    saveFlowUrl: <?php echo json_encode(get_uri('webhooks_settings/save_flow')); ?>,
    testFlowUrl: <?php echo json_encode(get_uri('webhooks_settings/test_flow')); ?>,
    executeFlowUrl: <?php echo json_encode(get_uri('webhooks_settings/execute_flow')); ?>,
    saveAuthUrl: <?php echo json_encode(get_uri('webhooks_settings/save_auth')); ?>,
    testAuthUrl: <?php echo json_encode(get_uri('webhooks_settings/test_auth')); ?>,
    saveOutgoingFlowUrl: <?php echo json_encode(get_uri('webhooks_settings/save_outgoing_flow')); ?>,
    testOutgoingFlowUrl: <?php echo json_encode(get_uri('webhooks_settings/test_outgoing_flow')); ?>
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
                    k.title = 'Drag or click to map ' + p;
                    if (onPick) {
                        k.draggable = true;
                        k.addEventListener('dragstart', function (e) {
                            e.dataTransfer.setData('text/rw-path', p);
                            e.dataTransfer.setData('text/plain', '{{ $json.' + p + ' }}');
                            e.dataTransfer.effectAllowed = 'copy';
                        });
                    }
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

    var pendingConfirm = null;
    function confirmAction(text, fn) {
        pendingConfirm = fn;
        document.getElementById('rw-modal-text').textContent = text;
        bg.style.display = 'flex';
    }
    document.getElementById('rw-modal-ok').addEventListener('click', function () {
        if (pendingConfirm) { var fn = pendingConfirm; pendingConfirm = null; fn(); }
    });

    // ---- n8n-style visual flow builder (incoming + outgoing) ----
    var NODE_META = {
        trigger:       {title: 'Webhook',        sub: 'Incoming trigger', color: '#0f766e', icon: 'M13 2L4.5 12.5H11L9.5 22 19 10h-6.5L13 2z'},
        event_trigger: {title: 'CRM Event',      sub: 'Event trigger',    color: '#0f766e', icon: 'M13 2L4.5 12.5H11L9.5 22 19 10h-6.5L13 2z'},
        lead:          {title: 'Create Lead',    sub: 'CRM record',       color: '#6d28d9', icon: 'M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-4 0-8 2-8 5v1h16v-1c0-3-4-5-8-5z'},
        client:        {title: 'Create Client',  sub: 'CRM record',       color: '#2563eb', icon: 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16h3v2H3v-2h1zm4-14v3h3V7H8zm0 5v3h3v-3H8z'},
        project:       {title: 'Create Project', sub: 'CRM record',       color: '#b45309', icon: 'M3 5a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5z'},
        task:          {title: 'Create Task',    sub: 'CRM record',       color: '#15803d', icon: 'M9 16.2l-3.5-3.5L4 14.2 9 19.2 20 8.2l-1.4-1.4z'},
        ticket:        {title: 'Create Ticket',  sub: 'CRM record',       color: '#be185d', icon: 'M20 12a2 2 0 0 1 2 2v5a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-5a2 2 0 0 1 0-4V5a1 1 0 0 1 1-1h18a1 1 0 0 1 1 1v5a2 2 0 0 1-2 2z'},
        condition:     {title: 'IF / Condition', sub: 'Branch true/false', color: '#d97706', icon: 'M12 2l7 10-7 10L5 12z'},
        transform:     {title: 'Transform',      sub: 'Map / reshape data', color: '#7c3aed', icon: 'M4 7h13l-3-3 1.4-1.4L21 8l-5.6 5.4L14 12l3-3H4V7zm16 10H7l3 3-1.4 1.4L3 16l5.6-5.4L10 12l-3 3h13v2z'},
        http:          {title: 'HTTP Request',   sub: 'Send outgoing',    color: '#0369a1', icon: 'M3.9 12a8.1 8.1 0 0 1 15.5-3h2.6A10 10 0 1 0 22 12a10 10 0 0 0-2-5.9l-1.6 1.2A8 8 0 1 1 3.9 12zM12 2a10 10 0 0 1 8.4 4.6l-1.7 1A8 8 0 0 0 12 4v4l5-5-5-5v4z'},
        none:          {title: 'Log',            sub: 'Store only',       color: '#6b7280', icon: 'M6 2h9l5 5v15H6V2zm8 1.5V8h4.5L14 3.5z'}
    };
    var PALETTE = {
        incoming: ['lead', 'client', 'project', 'task', 'ticket', 'condition', 'transform', 'http', 'none'],
        outgoing: ['condition', 'transform', 'http', 'none']
    };

    function initFlow(panel, mode) {
        var canvas = panel.querySelector('.rw-canvas');
        if (!canvas) return;
        var world = panel.querySelector('.rw-world'),
            wiresSvg = panel.querySelector('.rw-wires'),
            nodesBox = panel.querySelector('.rw-nodes'),
            drawer = panel.querySelector('.rw-drawer'),
            palette = panel.querySelector('.rw-palette');
        var flow = {nodes: [], connections: []};
        try { flow = JSON.parse(panel.getAttribute('data-flow') || '{}'); } catch (e) {}
        if (!flow.nodes || !flow.nodes.length) {
            flow = mode === 'outgoing'
                ? {nodes: [
                    {key: 'trigger', type: 'event_trigger', label: '', x: 230, y: 180, enabled: true},
                    {key: 'http1', type: 'http', label: '', x: 570, y: 180, enabled: true,
                     config: {url: panel.getAttribute('data-url') || '', method: 'POST', body: '', headers: {}}}],
                   connections: [{from: 'trigger', to: 'http1', port: 'main'}]}
                : {nodes: [{key: 'trigger', type: 'trigger', label: '', x: 230, y: 180, enabled: true}],
                   connections: []};
        }
        flow.connections = flow.connections || [];
        var auth = {type: 'none', config: {}};
        try { auth = JSON.parse(panel.getAttribute('data-auth') || '{}'); } catch (e) {}
        var view = {x: 30, y: 20, scale: 1}, selected = null, selectedWire = -1,
            payload = null, results = {}, lastExprInput = null, counter = 100;

        function nodeByKey(k) { return flow.nodes.filter(function (n) { return n.key === k; })[0]; }
        function meta(n) { return NODE_META[n.type] || NODE_META.none; }
        function nodeTitle(n) { return n.label || meta(n).title; }
        function applyView() {
            world.style.transform = 'translate(' + view.x + 'px,' + view.y + 'px) scale(' + view.scale + ')';
            canvas.style.backgroundPosition = view.x + 'px ' + view.y + 'px';
            canvas.style.backgroundSize = (22 * view.scale) + 'px ' + (22 * view.scale) + 'px';
            var zl = panel.querySelector('.rw-zoom .zl');
            if (zl) zl.textContent = Math.round(view.scale * 100) + '%';
        }
        function portPos(n, port) {
            var h = 62;
            if (port === 'in') return {x: n.x, y: n.y + h / 2};
            if (port === 'true') return {x: n.x + 216, y: n.y + h * 0.32};
            if (port === 'false') return {x: n.x + 216, y: n.y + h * 0.68};
            return {x: n.x + 216, y: n.y + h / 2};
        }
        function wirePath(a, b) {
            var dx = Math.max(50, Math.abs(b.x - a.x) / 2);
            return 'M' + a.x + ',' + a.y + ' C' + (a.x + dx) + ',' + a.y + ' ' + (b.x - dx) + ',' + b.y + ' ' + b.x + ',' + b.y;
        }
        var SVGNS = 'http://www.w3.org/2000/svg';
        function renderWires(temp) {
            wiresSvg.innerHTML = '';
            flow.connections.forEach(function (c, i) {
                var from = nodeByKey(c.from), to = nodeByKey(c.to);
                if (!from || !to) return;
                var p = document.createElementNS(SVGNS, 'path');
                p.setAttribute('d', wirePath(portPos(from, c.port === 'main' ? 'out' : c.port), portPos(to, 'in')));
                if (i === selectedWire) p.setAttribute('class', 'sel');
                p.addEventListener('pointerdown', function (e) {
                    e.stopPropagation(); selectedWire = i; selected = null; render();
                });
                wiresSvg.appendChild(p);
                if (c.port === 'true' || c.port === 'false') {
                    var a = portPos(from, c.port), t = document.createElementNS(SVGNS, 'text');
                    t.setAttribute('x', a.x + 10); t.setAttribute('y', a.y - 6);
                    t.textContent = c.port;
                    wiresSvg.appendChild(t);
                }
            });
            if (temp) {
                var tp = document.createElementNS(SVGNS, 'path');
                tp.setAttribute('d', wirePath(temp.from, temp.to));
                tp.setAttribute('class', 'temp');
                wiresSvg.appendChild(tp);
            }
        }
        function badgeFor(n) {
            var r = results[n.key];
            if (!r) return null;
            var cls = 'info', text = r.status;
            if (['created', 'would_create', 'sent', 'would_send', 'triggered', 'transformed', 'logged', 'true'].indexOf(r.status) >= 0) cls = 'ok';
            if (r.status === 'error') cls = 'err';
            if (['skipped', 'disabled', 'not_reached', 'false'].indexOf(r.status) >= 0) cls = 'warn';
            if (r.id) text += ' #' + r.id;
            if (r.http_code) text += ' HTTP ' + r.http_code;
            if (r.error) text += ': ' + r.error;
            return {cls: cls, text: text};
        }
        function renderNodes() {
            nodesBox.innerHTML = '';
            flow.nodes.forEach(function (n) {
                var m = meta(n), box = el('div', 'rw-node' + (selected === n.key ? ' sel' : '') + (n.enabled === false ? ' off' : ''));
                box.style.left = n.x + 'px'; box.style.top = n.y + 'px';
                box.setAttribute('data-key', n.key);
                var head = el('div', 'rw-node-head');
                var ic = el('span', 'rw-node-ic'); ic.style.background = m.color;
                ic.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="' + m.icon + '"/></svg>';
                var texts = el('div'); texts.style.minWidth = '0';
                texts.appendChild(el('div', 'rw-node-title', nodeTitle(n)));
                texts.appendChild(el('div', 'rw-node-sub', m.sub + ' · ' + n.key));
                head.append(ic, texts);
                box.appendChild(head);
                var badge = badgeFor(n);
                if (badge) {
                    var b = el('span', 'rw-node-badge on ' + badge.cls, badge.text);
                    box.appendChild(b);
                }
                if (n.type !== 'trigger' && n.type !== 'event_trigger') {
                    var pin = el('span', 'rw-port in'); pin.setAttribute('data-port', 'in'); pin.setAttribute('data-key', n.key);
                    box.appendChild(pin);
                }
                if (n.type === 'condition') {
                    ['true', 'false'].forEach(function (port) {
                        var po = el('span', 'rw-port out-' + port);
                        po.setAttribute('data-port', port); po.setAttribute('data-key', n.key);
                        var lbl = el('span', 'rw-port-lbl', port);
                        lbl.style.top = port === 'true' ? '18%' : '58%';
                        box.append(po, lbl);
                    });
                } else {
                    var pout = el('span', 'rw-port out');
                    pout.setAttribute('data-port', 'main'); pout.setAttribute('data-key', n.key);
                    box.appendChild(pout);
                }
                head.addEventListener('pointerdown', function (e) {
                    if (e.target.classList.contains('rw-port')) return;
                    e.preventDefault();
                    // Click vs drag: do NOT select/open the drawer on
                    // pointerdown — selectNode() re-renders the nodes and
                    // destroys this element, so the drag would move a
                    // detached box. Select only on a click (pointerup
                    // without passing the drag threshold).
                    var sx = e.clientX, sy = e.clientY, ox = n.x, oy = n.y, dragging = false;
                    function move(ev) {
                        if (!dragging && Math.hypot(ev.clientX - sx, ev.clientY - sy) < 4) return;
                        if (!dragging) {
                            dragging = true;
                            selected = n.key; selectedWire = -1;
                            nodesBox.querySelectorAll('.rw-node.sel').forEach(function (x) {
                                x.classList.remove('sel');
                            });
                            box.classList.add('sel');
                            box.style.zIndex = 5;
                        }
                        n.x = Math.round(ox + (ev.clientX - sx) / view.scale);
                        n.y = Math.round(oy + (ev.clientY - sy) / view.scale);
                        box.style.left = n.x + 'px'; box.style.top = n.y + 'px';
                        renderWires();
                    }
                    function up() {
                        document.removeEventListener('pointermove', move);
                        document.removeEventListener('pointerup', up);
                        box.style.zIndex = '';
                        if (dragging) { markDirty(); render(); }
                        else selectNode(n.key);
                    }
                    document.addEventListener('pointermove', move);
                    document.addEventListener('pointerup', up);
                });
                box.querySelectorAll('.rw-port').forEach(function (portEl) {
                    portEl.addEventListener('pointerdown', function (e) {
                        e.stopPropagation(); e.preventDefault();
                        var port = portEl.getAttribute('data-port');
                        if (port === 'in') return;
                        var fromNode = nodeByKey(n.key);
                        var start = portPos(fromNode, port === 'main' ? 'out' : port);
                        function toWorld(ev) {
                            var r = canvas.getBoundingClientRect();
                            return {x: (ev.clientX - r.left - view.x) / view.scale,
                                    y: (ev.clientY - r.top - view.y) / view.scale};
                        }
                        function move(ev) { renderWires({from: start, to: toWorld(ev)}); }
                        function up(ev) {
                            document.removeEventListener('pointermove', move);
                            document.removeEventListener('pointerup', up);
                            var target = document.elementFromPoint(ev.clientX, ev.clientY);
                            renderWires();
                            if (target && target.classList.contains('rw-port')
                                && target.getAttribute('data-port') === 'in') {
                                var toKey = target.getAttribute('data-key');
                                if (toKey !== n.key && !flow.connections.some(function (c) {
                                    return c.from === n.key && c.to === toKey && c.port === port;
                                })) {
                                    flow.connections.push({from: n.key, to: toKey, port: port});
                                    markDirty(); render();
                                    showToast('Connected ' + nodeTitle(n) + ' → ' + nodeTitle(nodeByKey(toKey)));
                                }
                            }
                        }
                        document.addEventListener('pointermove', move);
                        document.addEventListener('pointerup', up);
                    });
                });
                nodesBox.appendChild(box);
            });
        }
        function render() { renderWires(); renderNodes(); applyView(); }
        function markDirty() { results = {}; renderNodes(); }
        function selectNode(key) {
            selected = key; selectedWire = -1;
            render(); openDrawer(nodeByKey(key));
        }
        function deleteSelected() {
            if (selectedWire >= 0) {
                flow.connections.splice(selectedWire, 1); selectedWire = -1;
                markDirty(); render(); showToast('Wire removed.');
                return;
            }
            if (!selected) return;
            var n = nodeByKey(selected);
            if (n && (n.type === 'trigger' || n.type === 'event_trigger')) {
                showToast('The trigger node cannot be deleted.'); return;
            }
            flow.nodes = flow.nodes.filter(function (x) { return x.key !== selected; });
            flow.connections = flow.connections.filter(function (c) { return c.from !== selected && c.to !== selected; });
            selected = null; drawer.classList.remove('open');
            markDirty(); render(); showToast('Node deleted.');
        }
        canvas.addEventListener('pointerdown', function (e) {
            if (e.target !== canvas && e.target !== world && e.target !== wiresSvg && e.target !== nodesBox) return;
            selected = null; selectedWire = -1;
            drawer.classList.remove('open'); render();
            canvas.classList.add('panning');
            var sx = e.clientX, sy = e.clientY, ox = view.x, oy = view.y;
            function move(ev) { view.x = ox + ev.clientX - sx; view.y = oy + ev.clientY - sy; applyView(); }
            function up() {
                canvas.classList.remove('panning');
                document.removeEventListener('pointermove', move);
                document.removeEventListener('pointerup', up);
            }
            document.addEventListener('pointermove', move);
            document.addEventListener('pointerup', up);
        });
        canvas.addEventListener('wheel', function (e) {
            if (!e.ctrlKey && !e.metaKey) return;
            e.preventDefault();
            zoomBy(e.deltaY < 0 ? 1.1 : 0.9);
        }, {passive: false});
        function zoomBy(f) {
            view.scale = Math.max(0.3, Math.min(2, view.scale * f));
            applyView();
        }
        panel.querySelector('.rw-zoom-in').addEventListener('click', function () { zoomBy(1.2); });
        panel.querySelector('.rw-zoom-out').addEventListener('click', function () { zoomBy(0.8); });
        panel.querySelector('.rw-zoom-fit').addEventListener('click', function () {
            view = {x: 30, y: 20, scale: 1}; applyView();
        });
        panel.addEventListener('keydown', function (e) {
            if ((e.key === 'Delete' || e.key === 'Backspace')
                && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
                e.preventDefault(); deleteSelected();
            }
        });
        canvas.tabIndex = 0;

        // Palette
        palette.appendChild(el('h6', '', 'Add node'));
        PALETTE[mode].forEach(function (type) {
            var btn = el('button', 'rw-pal-btn'); btn.type = 'button';
            var dot = el('span', 'rw-pal-dot'); dot.style.background = NODE_META[type].color;
            btn.append(dot, el('span', '', NODE_META[type].title));
            btn.addEventListener('click', function () {
                counter++;
                var base = type === 'none' ? 'log' : type, key = base + counter;
                while (nodeByKey(key)) { counter++; key = base + counter; }
                var r = canvas.getBoundingClientRect();
                var node = {key: key, type: type, label: '', enabled: true,
                    x: Math.round((r.width / 2 - view.x) / view.scale - 108 + (counter % 5) * 24),
                    y: Math.round((r.height / 2 - view.y) / view.scale - 31 + (counter % 5) * 24),
                    mapping: {}, conditions: [], loop_path: ''};
                if (type === 'http') node.config = {url: '', method: 'POST', body: '', headers: {},
                    auth_type: 'none', auth_credential: '', auth_header: 'X-Api-Key', auth_username: ''};
                if (type === 'transform') node.config = {mapping: {}, keep_original: false};
                flow.nodes.push(node);
                markDirty(); selectNode(key);
            });
            palette.appendChild(btn);
        });

        // ---- config drawer ----
        function fieldChips() {
            var wrap = el('div');
            wrap.appendChild(el('h5', '', 'Input data — drag into a field'));
            var search = el('input', 'form-control'); search.placeholder = 'Search fields…';
            search.style.marginBottom = '8px';
            var box = el('div', 'rw-fields');
            function draw() {
                box.innerHTML = '';
                var q = search.value.toLowerCase();
                flatten(payload || {}).filter(function (f) {
                    return !q || f.path.toLowerCase().indexOf(q) >= 0;
                }).forEach(function (f) {
                    var chip = el('span', 'rw-chip'); chip.draggable = true;
                    chip.title = f.path + ' = ' + f.sample;
                    chip.append(el('span', '', f.path), el('span', 't', f.type));
                    chip.addEventListener('dragstart', function (e) {
                        e.dataTransfer.setData('text/rw-path', f.path);
                        e.dataTransfer.setData('text/plain', '{{ $json.' + f.path + ' }}');
                    });
                    chip.addEventListener('click', function () {
                        if (lastExprInput && drawer.contains(lastExprInput)) insertChip(lastExprInput, f.path);
                    });
                    box.appendChild(chip);
                });
                if (!payload) box.appendChild(el('span', 'text-muted', 'No payload yet.'));
            }
            search.addEventListener('input', draw); draw();
            wrap.append(search, box);
            var det = el('details', 'rw-json'); det.style.marginTop = '8px';
            det.appendChild(el('summary', '', 'Payload JSON'));
            var tree = el('div', 'rw-tree');
            renderTree(tree, payload, function (path) {
                if (lastExprInput && drawer.contains(lastExprInput)) insertChip(lastExprInput, path);
            });
            det.appendChild(tree); wrap.appendChild(det);
            return wrap;
        }
        function insertChip(input, path) {
            var chip = '{{ $json.' + path + ' }}';
            var start = input.selectionStart, end = input.selectionEnd;
            if (start !== null && start !== undefined && document.activeElement === input) {
                input.value = input.value.slice(0, start) + chip + input.value.slice(end);
                input.selectionStart = input.selectionEnd = start + chip.length;
            } else {
                input.value = input.value.trim() ? input.value.trim() + ' ' + chip : chip;
            }
            input.dispatchEvent(new Event('input', {bubbles: true}));
            input.focus();
        }
        function exprRow(labelText, code, value, onInput) {
            var row = el('div', 'rw-target');
            var lab = el('label');
            lab.append(el('span', '', labelText), el('code', '', code || ''));
            var input = el('input', 'form-control rw-expr');
            input.placeholder = 'Drop a field, or {{ $json.… }} / plain text';
            input.value = value || '';
            var prev = el('div', 'rw-preview empty', '—');
            function update() {
                var v = input.value.trim() ? resolveExpr(payload || {}, input.value, {}) : null;
                prev.textContent = (v === null || v === '') ? '—' : String(v);
                prev.classList.toggle('empty', v === null || v === '');
                row.classList.toggle('mapped', !!input.value.trim());
            }
            input.addEventListener('focus', function () { lastExprInput = input; });
            input.addEventListener('input', function () { update(); onInput(input.value); });
            ['dragenter', 'dragover'].forEach(function (ev) {
                row.addEventListener(ev, function (e) { e.preventDefault(); row.classList.add('drop'); });
            });
            row.addEventListener('dragleave', function () { row.classList.remove('drop'); });
            row.addEventListener('drop', function (e) {
                e.preventDefault(); row.classList.remove('drop');
                var path = e.dataTransfer.getData('text/rw-path');
                if (path) { lastExprInput = input; insertChip(input, path); }
            });
            row.append(lab, input, prev);
            update();
            return row;
        }
        function specToExpr(spec) {
            if (typeof spec === 'string') return spec.indexOf('{{') >= 0 ? spec : '{{ $json.' + spec + ' }}';
            if (spec && typeof spec === 'object') {
                if (spec.expression) return spec.expression;
                if (spec.from_step) return '{{ $steps.' + spec.from_step + ' }}';
                if (spec.concat) return spec.concat.map(function (p) { return '{{ $json.' + p + ' }}'; })
                    .join(spec.separator !== undefined ? spec.separator : ' ');
                if (spec.path) return '{{ $json.' + spec.path + ' }}';
            }
            return '';
        }
        function conditionsEditor(node) {
            var wrap = el('div');
            wrap.appendChild(el('h5', '', 'Conditions (all must match)'));
            var box = el('div');
            (node.conditions || []).forEach(function (c) { box.appendChild(conditionRow(c)); });
            var add = el('button', 'btn btn-default btn-sm', '+ Add condition'); add.type = 'button';
            add.addEventListener('click', function () { box.appendChild(conditionRow()); sync(); });
            box.addEventListener('input', sync); box.addEventListener('change', sync);
            function sync() {
                node.conditions = [];
                box.querySelectorAll('.rw-condrow').forEach(function (row) {
                    var path = row.querySelector('.rw-cond-path').value.trim();
                    if (path) node.conditions.push({path: path,
                        op: row.querySelector('.rw-cond-op').value,
                        value: row.querySelector('.rw-cond-value').value});
                });
            }
            wrap.append(box, add);
            return wrap;
        }
        function openDrawer(node) {
            if (!node) { drawer.classList.remove('open'); return; }
            drawer.innerHTML = '';
            drawer.classList.add('open');
            var m = meta(node);
            var head = el('div', 'rw-drawer-head');
            var ic = el('span', 'rw-node-ic'); ic.style.background = m.color;
            ic.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="' + m.icon + '"/></svg>';
            var ht = el('div');
            ht.append(el('div', 'rw-node-title', m.title), el('div', 'rw-node-sub', node.key));
            var close = el('button', 'x', '×'); close.type = 'button';
            close.addEventListener('click', function () {
                drawer.classList.remove('open'); selected = null; render();
            });
            head.append(ic, ht, close);
            drawer.appendChild(head);
            var badge = badgeFor(node);
            if (badge) drawer.appendChild(el('span', 'rw-node-badge on ' + badge.cls, badge.text));
            if (results[node.key] && results[node.key].data
                && Object.keys(results[node.key].data).length) {
                drawer.appendChild(el('h5', '', 'Last test output'));
                drawer.appendChild(el('pre', 'rw-pre', JSON.stringify(results[node.key].data, null, 2)));
            }
            var labelInput = el('input', 'form-control');
            labelInput.placeholder = 'Node name (optional)'; labelInput.value = node.label || '';
            labelInput.addEventListener('input', function () { node.label = labelInput.value; renderNodes(); });
            var lg = el('div', 'form-group');
            lg.append(el('label', '', 'Name'), labelInput);
            drawer.appendChild(lg);
            if (node.type !== 'trigger' && node.type !== 'event_trigger') {
                var enLabel = el('label', '', ' Enabled');
                var en = el('input'); en.type = 'checkbox'; en.checked = node.enabled !== false;
                en.addEventListener('change', function () { node.enabled = en.checked; renderNodes(); });
                enLabel.prepend(en);
                drawer.appendChild(enLabel);
            }

            if (node.type === 'trigger') drawer.appendChild(authEditor());
            if (node.type === 'event_trigger') {
                drawer.appendChild(el('p', 'text-muted',
                    'Runs when a subscribed CRM event happens. Events are chosen on the subscription form above. Pick an event to preview its payload:'));
                var evSel = el('select', 'form-control');
                Object.keys(window.RW.outgoingSamples).forEach(function (ev) {
                    var opt = el('option', '', ev); opt.value = ev; evSel.appendChild(opt);
                });
                evSel.value = panel.getAttribute('data-event') || 'lead.created';
                evSel.addEventListener('change', function () {
                    panel.setAttribute('data-event', evSel.value);
                    setPayload(window.RW.outgoingSamples[evSel.value]);
                    openDrawer(node);
                });
                drawer.appendChild(evSel);
            }
            if (['lead', 'client', 'project', 'task', 'ticket'].indexOf(node.type) >= 0) {
                drawer.appendChild(fieldChips());
                drawer.appendChild(el('h5', '', 'Field mapping'));
                node.mapping = node.mapping || {};
                var fields = window.RW.targetFields[node.type] || {};
                Object.keys(fields).forEach(function (f) {
                    drawer.appendChild(exprRow(fields[f], f, specToExpr(node.mapping[f]), function (v) {
                        v = v.trim();
                        if (!v) { delete node.mapping[f]; return; }
                        var single = v.match(/^\{\{\s*\$json\.([A-Za-z0-9_\-\.]+)\s*\}\}$/);
                        node.mapping[f] = single ? single[1] : {expression: v};
                    }));
                });
                var loop = el('input', 'form-control');
                loop.placeholder = 'Loop over array path (optional, e.g. items)';
                loop.value = node.loop_path || '';
                loop.addEventListener('input', function () { node.loop_path = loop.value.trim(); });
                var loopG = el('div', 'form-group');
                loopG.append(el('label', '', 'Loop'), loop);
                drawer.appendChild(loopG);
                drawer.appendChild(conditionsEditor(node));
            }
            if (node.type === 'condition') {
                drawer.appendChild(fieldChips());
                drawer.appendChild(conditionsEditor(node));
                drawer.appendChild(el('p', 'text-muted',
                    'Wire the green true port and amber false port to different next nodes.'));
            }
            if (node.type === 'transform') {
                node.config = node.config || {mapping: {}, keep_original: false};
                drawer.appendChild(fieldChips());
                drawer.appendChild(el('h5', '', 'Output fields'));
                var rowsBox = el('div');
                function transformRow(outField, expr) {
                    var wrap = el('div');
                    var nameInput = el('input', 'form-control');
                    nameInput.placeholder = 'output.field'; nameInput.value = outField || '';
                    nameInput.style.marginBottom = '4px';
                    var row = exprRow('Value', '', expr || '', function () { syncTransform(); });
                    var del = el('button', 'btn btn-default btn-sm', 'Remove'); del.type = 'button';
                    del.addEventListener('click', function () { wrap.remove(); syncTransform(); });
                    nameInput.addEventListener('input', syncTransform);
                    wrap.append(nameInput, row, del);
                    wrap.style.marginBottom = '12px';
                    rowsBox.appendChild(wrap);
                }
                function syncTransform() {
                    node.config.mapping = {};
                    rowsBox.querySelectorAll(':scope > div').forEach(function (wrap) {
                        var name = wrap.querySelector('input').value.trim();
                        var expr = wrap.querySelector('.rw-expr').value.trim();
                        if (name && expr) node.config.mapping[name] = expr;
                    });
                }
                Object.keys(node.config.mapping || {}).forEach(function (k) {
                    transformRow(k, node.config.mapping[k]);
                });
                if (!Object.keys(node.config.mapping || {}).length) transformRow('', '');
                var addT = el('button', 'btn btn-default btn-sm', '+ Add output field'); addT.type = 'button';
                addT.addEventListener('click', function () { transformRow('', ''); });
                var keepLabel = el('label', '', ' Keep original payload fields');
                var keep = el('input'); keep.type = 'checkbox'; keep.checked = !!node.config.keep_original;
                keep.addEventListener('change', function () { node.config.keep_original = keep.checked; });
                keepLabel.prepend(keep);
                drawer.append(rowsBox, addT, el('div', '', ''), keepLabel);
            }
            if (node.type === 'http') {
                node.config = node.config || {url: '', method: 'POST', body: '', headers: {}};
                drawer.appendChild(fieldChips());
                drawer.appendChild(el('h5', '', 'Request'));
                drawer.appendChild(exprRow('URL', '', node.config.url, function (v) { node.config.url = v.trim(); }));
                var method = el('select', 'form-control');
                ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'].forEach(function (mm) {
                    var opt = el('option', '', mm); opt.value = mm;
                    if (node.config.method === mm) opt.selected = true;
                    method.appendChild(opt);
                });
                method.addEventListener('change', function () { node.config.method = method.value; });
                var mg = el('div', 'form-group');
                mg.append(el('label', '', 'Method'), method);
                drawer.appendChild(mg);
                var body = el('textarea', 'form-control rw-expr'); body.rows = 4;
                body.placeholder = 'Body template with {{ $json.… }} — empty sends the payload JSON';
                body.value = node.config.body || '';
                body.addEventListener('focus', function () { lastExprInput = body; });
                body.addEventListener('input', function () { node.config.body = body.value; });
                var bg2 = el('div', 'form-group');
                bg2.append(el('label', '', 'Body'), body);
                drawer.appendChild(bg2);
                drawer.appendChild(httpAuthEditor(node));
                drawer.appendChild(headersEditor(node));
            }
            if (node.type === 'none') {
                drawer.appendChild(el('p', 'text-muted', 'Payload is stored in the log; no record is created and nothing is sent.'));
            }
            if (node.type !== 'trigger' && node.type !== 'event_trigger') {
                var delBtn = el('button', 'btn btn-danger btn-sm', 'Delete node'); delBtn.type = 'button';
                delBtn.style.marginTop = '18px';
                delBtn.addEventListener('click', deleteSelected);
                drawer.appendChild(delBtn);
            }
        }
        function headersEditor(node) {
            var wrap = el('div');
            wrap.appendChild(el('h5', '', 'Custom headers'));
            var box = el('div');
            node.config.headers = node.config.headers || {};
            function row(name, value) {
                var r = el('div', 'rw-condrow'); r.style.gridTemplateColumns = '1fr 1.4fr 34px';
                var n = el('input', 'form-control'); n.placeholder = 'X-Header'; n.value = name || '';
                var v = el('input', 'form-control'); v.placeholder = 'value / {{ $json.… }}'; v.value = value || '';
                var del = el('button', 'btn btn-default btn-sm', '×'); del.type = 'button';
                del.addEventListener('click', function () { r.remove(); sync(); });
                n.addEventListener('input', sync); v.addEventListener('input', sync);
                r.append(n, v, del); box.appendChild(r);
            }
            function sync() {
                node.config.headers = {};
                box.querySelectorAll('.rw-condrow').forEach(function (r) {
                    var inputs = r.querySelectorAll('input');
                    if (inputs[0].value.trim()) node.config.headers[inputs[0].value.trim()] = inputs[1].value;
                });
            }
            Object.keys(node.config.headers).forEach(function (k) { row(k, node.config.headers[k]); });
            var add = el('button', 'btn btn-default btn-sm', '+ Add header'); add.type = 'button';
            add.addEventListener('click', function () { row('', ''); });
            wrap.append(box, add);
            return wrap;
        }
        function httpAuthEditor(node) {
            var wrap = el('div');
            wrap.appendChild(el('h5', '', 'Authorization'));
            var sel = el('select', 'form-control');
            [['none', 'None'], ['bearer', 'Bearer token'], ['basic', 'Basic auth'],
             ['apikey', 'API key header'], ['hmac', 'HMAC signature']].forEach(function (o) {
                var opt = el('option', '', o[1]); opt.value = o[0];
                if ((node.config.auth_type || 'none') === o[0]) opt.selected = true;
                sel.appendChild(opt);
            });
            var fieldsBox = el('div'); fieldsBox.style.marginTop = '8px';
            function draw() {
                fieldsBox.innerHTML = '';
                node.config.auth_type = sel.value;
                if (sel.value === 'none') return;
                if (sel.value === 'basic' || sel.value === 'apikey' || sel.value === 'hmac') {
                    var first = el('input', 'form-control');
                    first.placeholder = sel.value === 'basic' ? 'Username' : 'Header name';
                    first.value = sel.value === 'basic' ? (node.config.auth_username || '')
                        : (node.config.auth_header || (sel.value === 'hmac' ? 'X-Signature' : 'X-Api-Key'));
                    first.addEventListener('input', function () {
                        if (sel.value === 'basic') node.config.auth_username = first.value;
                        else node.config.auth_header = first.value;
                    });
                    fieldsBox.appendChild(first);
                }
                var cred = el('input', 'form-control'); cred.type = 'password';
                cred.placeholder = sel.value === 'basic' ? 'Password' : 'Token / key / secret';
                cred.value = node.config.auth_credential || '';
                cred.style.marginTop = '6px';
                cred.addEventListener('input', function () { node.config.auth_credential = cred.value; });
                fieldsBox.appendChild(cred);
            }
            sel.addEventListener('change', draw); draw();
            wrap.append(sel, fieldsBox);
            return wrap;
        }
        function authEditor() {
            var wrap = el('div');
            wrap.appendChild(el('h5', '', 'Authorization'));
            wrap.appendChild(el('p', 'text-muted',
                'The secret URL always applies. Add another check on top if you want.'));
            var sel = el('select', 'form-control');
            [['none', 'None — secret URL only'], ['bearer', 'Bearer token'], ['basic', 'Basic auth'],
             ['apikey', 'API key header'], ['hmac', 'HMAC signature'],
             ['meta', 'Facebook / Meta webhook']].forEach(function (o) {
                var opt = el('option', '', o[1]); opt.value = o[0];
                if (auth.type === o[0]) opt.selected = true;
                sel.appendChild(opt);
            });
            var fieldsBox = el('div'); fieldsBox.style.marginTop = '8px';
            var credInput = null, firstInput = null, algoSel = null, verifyInput = null;
            function draw() {
                fieldsBox.innerHTML = ''; credInput = null; firstInput = null; algoSel = null; verifyInput = null;
                var cfg = auth.config || {};
                if (sel.value === 'meta') {
                    fieldsBox.appendChild(el('p', 'text-muted',
                        'In your Meta app dashboard → Webhooks, set the callback URL to this endpoint URL and paste the verify token below. Meta sends a GET verification handshake, then POSTs signed with your app secret (X-Hub-Signature-256). The flow runs once per entry[] item.'));
                    verifyInput = el('input', 'form-control');
                    verifyInput.placeholder = cfg.has_verify_token
                        ? 'Verify token saved — leave blank to keep, or type a new one (Rotate generates one)'
                        : 'Verify token (leave blank to auto-generate)';
                    fieldsBox.appendChild(verifyInput);
                    credInput = el('input', 'form-control'); credInput.type = 'password';
                    credInput.placeholder = cfg.has_secret
                        ? 'Meta app secret saved — leave blank to keep'
                        : 'Meta app secret (App dashboard → Settings → Basic)';
                    credInput.style.marginTop = '6px';
                    fieldsBox.appendChild(credInput);
                } else if (sel.value !== 'none') {
                    if (sel.value === 'basic' || sel.value === 'apikey' || sel.value === 'hmac') {
                        firstInput = el('input', 'form-control');
                        firstInput.placeholder = sel.value === 'basic' ? 'Username' : 'Header name';
                        firstInput.value = sel.value === 'basic' ? (cfg.username || '')
                            : (cfg.header || (sel.value === 'hmac' ? 'X-Signature' : 'X-Api-Key'));
                        fieldsBox.appendChild(firstInput);
                    }
                    if (sel.value === 'hmac') {
                        algoSel = el('select', 'form-control'); algoSel.style.marginTop = '6px';
                        ['sha256', 'sha512', 'sha1'].forEach(function (a) {
                            var opt = el('option', '', a); opt.value = a;
                            if ((cfg.algo || 'sha256') === a) opt.selected = true;
                            algoSel.appendChild(opt);
                        });
                        fieldsBox.appendChild(algoSel);
                    }
                    credInput = el('input', 'form-control'); credInput.type = 'password';
                    credInput.placeholder = cfg.has_secret
                        ? 'Credential saved — leave blank to keep, or type a new one'
                        : (sel.value === 'basic' ? 'Password' : 'Token / key / secret');
                    credInput.style.marginTop = '6px';
                    fieldsBox.appendChild(credInput);
                }
            }
            sel.addEventListener('change', draw); draw();
            var ipInput = el('textarea', 'form-control'); ipInput.rows = 2;
            ipInput.placeholder = 'IP allowlist (optional) — one IP or CIDR per line, e.g. 203.0.113.10 or 203.0.113.0/24';
            ipInput.value = ((auth.config || {}).ip_allowlist || []).join('\n');
            ipInput.style.marginTop = '8px';
            var saveBtn = el('button', 'btn btn-primary btn-sm', 'Save authorization'); saveBtn.type = 'button';
            var rotateBtn = el('button', 'btn btn-default btn-sm', 'Rotate credential'); rotateBtn.type = 'button';
            var testBtn = el('button', 'btn btn-default btn-sm', 'Test auth'); testBtn.type = 'button';
            var out = el('div'); out.style.marginTop = '10px';
            function config() {
                var cfg = {ip_allowlist: ipInput.value};
                if (firstInput) {
                    if (sel.value === 'basic') cfg.username = firstInput.value.trim();
                    else cfg.header = firstInput.value.trim();
                }
                if (algoSel) cfg.algo = algoSel.value;
                return cfg;
            }
            function save(rotate) {
                postForm(window.RW.saveAuthUrl, panel, {
                    id: panel.getAttribute('data-id'), auth_type: sel.value,
                    config: JSON.stringify(config()),
                    credential: credInput ? credInput.value : '',
                    verify_token: verifyInput ? verifyInput.value : '',
                    rotate: rotate ? 1 : ''
                }).then(function (res) {
                    if (!res.success) { showToast('Save failed: ' + (res.error || '')); return; }
                    auth = {type: res.auth_type, config: res.config};
                    panel.setAttribute('data-auth', JSON.stringify(auth));
                    showToast('Authorization saved (' + res.auth_type + ').');
                    if (res.generated_credential) {
                        out.innerHTML = '';
                        out.appendChild(el('p', '', sel.value === 'meta'
                            ? 'Verify token — copy it into your Meta app dashboard now, it will not be shown again:'
                            : 'New credential — copy it now, it will not be shown again:'));
                        var inp = el('input', 'form-control'); inp.readOnly = true;
                        inp.value = res.generated_credential;
                        out.appendChild(inp);
                    }
                    draw();
                }).catch(function () { showToast('Save failed — check your connection.'); });
            }
            saveBtn.addEventListener('click', function () { save(false); });
            rotateBtn.addEventListener('click', function () {
                if (sel.value === 'none') { showToast('Pick an auth type first.'); return; }
                save(true);
            });
            testBtn.addEventListener('click', function () {
                var headers = {};
                var cred = credInput ? credInput.value : '';
                if (sel.value === 'bearer' && cred) headers['Authorization'] = 'Bearer ' + cred;
                if (sel.value === 'basic' && cred) {
                    headers['Authorization'] = 'Basic ' + btoa((firstInput ? firstInput.value : '') + ':' + cred);
                }
                if (sel.value === 'apikey' && cred) {
                    headers[firstInput && firstInput.value ? firstInput.value : 'X-Api-Key'] = cred;
                }
                postForm(window.RW.testAuthUrl, panel, {
                    id: panel.getAttribute('data-id'),
                    headers: JSON.stringify(headers), body: JSON.stringify(payload || {}), ip: ''
                }).then(function (res) {
                    out.innerHTML = '';
                    out.appendChild(el('span', 'rw-node-badge on ' + (res.auth_ok ? 'ok' : 'err'),
                        res.auth_ok ? 'Auth OK' : ('Auth failed: ' + (res.error || ''))));
                    if (sel.value === 'hmac' || sel.value === 'meta') {
                        out.appendChild(el('p', 'text-muted', sel.value === 'meta'
                            ? 'Meta signs each POST with X-Hub-Signature-256 using your app secret — use "Send test" in the Meta dashboard and check the receive log here.'
                            : 'HMAC test needs a signature of the body — sign the sample payload with your secret and send it from your system, or check the receive log.'));
                    }
                });
            });
            var btns = el('div'); btns.style.display = 'flex'; btns.style.gap = '6px';
            btns.style.flexWrap = 'wrap'; btns.style.marginTop = '10px';
            btns.append(saveBtn, rotateBtn, testBtn);
            wrap.append(sel, fieldsBox, ipInput, btns, out);
            return wrap;
        }

        function setPayload(data) {
            payload = data;
            if (selected && nodeByKey(selected)) openDrawer(nodeByKey(selected));
        }
        function flowJson() { return JSON.stringify({nodes: flow.nodes, connections: flow.connections}); }
        function saveFlow() {
            var url = mode === 'outgoing' ? window.RW.saveOutgoingFlowUrl : window.RW.saveFlowUrl;
            return postForm(url, panel, {id: panel.getAttribute('data-id'), flow: flowJson()})
                .then(function (res) {
                    if (res.success) {
                        flow = res.flow; panel.setAttribute('data-flow', JSON.stringify(flow));
                        render();
                        showToast('Flow saved (' + flow.nodes.length + ' nodes).');
                    } else showToast('Save failed: ' + (res.error || 'unknown'));
                    return res;
                });
        }
        var saveBtn = panel.querySelector('.rw-save-flow');
        if (saveBtn) saveBtn.addEventListener('click', saveFlow);
        var testBtn = panel.querySelector('.rw-test-flow');
        if (testBtn) testBtn.addEventListener('click', function () {
            if (mode === 'outgoing') {
                postForm(window.RW.testOutgoingFlowUrl, panel, {
                    flow: flowJson(), event: panel.getAttribute('data-event') || 'lead.created'
                }).then(function (res) {
                    results = res.results || {}; payload = res.payload || payload;
                    render();
                    if (selected) openDrawer(nodeByKey(selected));
                    showToast('Test finished — check the node badges.');
                });
            } else {
                postForm(window.RW.testFlowUrl, panel, {
                    flow: flowJson(), payload: JSON.stringify(payload || {})
                }).then(function (res) {
                    results = res.results || {}; render();
                    if (selected) openDrawer(nodeByKey(selected));
                    showToast('Test finished — check the node badges.');
                });
            }
        });
        var execBtn = panel.querySelector('.rw-execute-flow');
        if (execBtn) execBtn.addEventListener('click', function () {
            confirmAction('Execute this flow for real with the current payload? Records may be created and HTTP requests sent.', function () {
                saveFlow().then(function (res) {
                    if (!res.success) return;
                    postForm(window.RW.executeFlowUrl, panel, {
                        id: panel.getAttribute('data-id'), payload: JSON.stringify(payload || {})
                    }).then(function (r2) {
                        results = {};
                        (r2.results || []).forEach(function (r) { results[r.key] = r; });
                        render();
                        if (selected) openDrawer(nodeByKey(selected));
                        showToast('Flow executed — check the node badges.');
                    });
                });
            });
        });
        render();
        return {setPayload: setPayload, getPayload: function () { return payload; }};
    }

    // ---- incoming endpoint panels: flow canvas + capture + advanced ----
    document.querySelectorAll('.rw-endpoint').forEach(function (panel) {
        var flowApi = initFlow(panel, 'incoming');
        var dedupeInput = panel.querySelector('.rw-dedupe');
        dedupeInput.value = panel.getAttribute('data-dedupe') || '';
        var condBox = panel.querySelector('.rw-condrows'), conds = [];
        try { conds = JSON.parse(panel.getAttribute('data-conditions') || '[]'); } catch (e) {}
        conds.forEach(function (c) { condBox.appendChild(conditionRow(c)); });
        panel.querySelector('.rw-add-cond').addEventListener('click', function () {
            condBox.appendChild(conditionRow());
        });
        panel.querySelector('.rw-save-advanced').addEventListener('click', function () {
            var out = [];
            condBox.querySelectorAll('.rw-condrow').forEach(function (row) {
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
        panel.querySelector('.rw-use-sample').addEventListener('click', function () {
            flowApi.setPayload(window.RW.samplePayload);
            showToast('Sample payload loaded — click a node to map fields.');
        });
        var select = panel.querySelector('.rw-payload-select');
        select.addEventListener('change', function (e) {
            if (!e.target.value) return;
            try { flowApi.setPayload(JSON.parse(e.target.value)); }
            catch (err) { showToast('That payload is not JSON.'); }
        });
        if (select.options.length > 1) {
            try { flowApi.setPayload(JSON.parse(select.options[1].value)); } catch (e) {
                flowApi.setPayload(window.RW.samplePayload);
            }
        } else {
            flowApi.setPayload(window.RW.samplePayload);
        }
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
                            flowApi.setPayload(res.payload);
                            showToast('Test data captured: ' + res.result);
                        }
                    }).catch(function () {});
            }, 3000);
        });
    });

    // ---- outgoing subscription panels: flow canvas + legacy filter ----
    document.querySelectorAll('.rw-subscription').forEach(function (panel) {
        var flowApi = initFlow(panel, 'outgoing');
        var event = panel.getAttribute('data-event') || 'lead.created';
        flowApi.setPayload(window.RW.outgoingSamples[event] || {});
        var condBox = panel.querySelector('.rw-condrows'), conds = [];
        try { conds = JSON.parse(panel.getAttribute('data-conditions') || '[]'); } catch (e) {}
        conds.forEach(function (c) { condBox.appendChild(conditionRow(c)); });
        panel.querySelector('.rw-add-cond').addEventListener('click', function () {
            condBox.appendChild(conditionRow());
        });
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
