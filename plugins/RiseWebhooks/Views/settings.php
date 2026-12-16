<?php
/** Rise Webhooks settings (admin only) — native RISE settings layout. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$base = rtrim(base_url(), '/');
?>
<style>
.rw-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;color:#fff;background:#6d28d9}
.rw-badge.off{background:#9ca3af}.rw-badge.ok{background:#15803d}.rw-badge.bad{background:#b91c1c}.rw-badge.wait{background:#b45309}
.rw-toast{position:fixed;right:22px;bottom:22px;z-index:9999;background:#16161a;color:#fff;padding:13px 18px;border-radius:12px;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.25);display:none;max-width:380px}
.rw-modal-bg{position:fixed;inset:0;background:rgba(10,10,16,.55);z-index:9998;display:none;align-items:center;justify-content:center}
.rw-modal{background:#fff;border-radius:16px;padding:26px;width:min(420px,92vw)}
.rw-modal h4{margin:0 0 8px}.rw-modal p{color:#55555f;margin:0 0 20px}
.rw-events{display:flex;flex-wrap:wrap;gap:6px 14px}.rw-events label{font-weight:400;font-size:13px}
code.rw{word-break:break-all}
</style>
<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php $tab_view['active_tab'] = "rise_webhooks"; echo view("settings/tabs", $tab_view); ?>
        </div>
        <div class="col-sm-9 col-lg-10">

            <?php if (!empty($new_endpoint_url)) { ?>
                <div class="card"><div class="card-header"><h4>Your new incoming webhook URL (shown once)</h4></div>
                <div class="card-body">
                    <div class="form-group"><input type="text" class="form-control" id="rw-new-url" readonly value="<?php echo $esc($new_endpoint_url); ?>"></div>
                    <button type="button" class="btn btn-default rw-copy" data-target="rw-new-url">Copy URL</button>
                    <p class="text-muted" style="margin-top:10px">POST JSON to this URL from any external system. Keep it secret — anyone with the URL can send data in.</p>
                </div></div>
            <?php } ?>
            <?php if (!empty($new_secret)) { ?>
                <div class="card"><div class="card-header"><h4>Signing secret for the new subscription</h4></div>
                <div class="card-body">
                    <div class="form-group"><input type="text" class="form-control" id="rw-new-secret" readonly value="<?php echo $esc($new_secret); ?>"></div>
                    <button type="button" class="btn btn-default rw-copy" data-target="rw-new-secret">Copy secret</button>
                    <p class="text-muted" style="margin-top:10px">Verify deliveries: <code class="rw">X-Rise-Signature = sha256=HMAC_SHA256(secret, raw body)</code></p>
                </div></div>
            <?php } ?>

            <div class="card">
                <div class="card-header"><h4>Incoming webhooks</h4></div>
                <div class="card-body">
                    <p class="text-muted">Create an endpoint, then POST JSON to its URL from Zapier, Make, n8n, a form, or any system. It can create a lead, client, task or ticket automatically.</p>
                    <form method="post" action="<?php echo $esc(get_uri('webhooks_settings/create_incoming')); ?>">
                        <?php echo csrf_field(); ?>
                        <div class="row">
                            <div class="col-md-3"><div class="form-group"><label>Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Website lead form"></div></div>
                            <div class="col-md-3"><div class="form-group"><label>Action on receive</label>
                                <select name="action" class="form-control">
                                    <option value="lead">Create lead</option>
                                    <option value="client">Create client</option>
                                    <option value="task">Create task</option>
                                    <option value="ticket">Create ticket</option>
                                    <option value="none">Log only</option>
                                </select></div></div>
                            <div class="col-md-4"><div class="form-group"><label>Field mapping (optional JSON)</label>
                                <input type="text" name="mapping" class="form-control" placeholder='{"company_name":"name","phone":"contact.phone"}'>
                                <small class="text-muted">CRM field : payload path. Empty = same-name fields + name/message aliases.</small></div></div>
                            <div class="col-md-2"><div class="form-group"><label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">Create endpoint</button></div></div>
                        </div>
                    </form>
                    <div class="table-responsive"><table class="table table-hover">
                        <thead><tr><th>Name</th><th>Action</th><th>Received</th><th>Last received</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($incoming as $ep) { ?>
                            <tr>
                                <td><?php echo $esc($ep->name); ?></td>
                                <td><span class="rw-badge"><?php echo $esc($ep->action); ?></span></td>
                                <td><?php echo (int) $ep->receive_count; ?></td>
                                <td><?php echo $esc($ep->last_received_at ?: '—'); ?></td>
                                <td><?php echo $ep->enabled ? '<span class="rw-badge ok">enabled</span>' : '<span class="rw-badge off">disabled</span>'; ?></td>
                                <td style="white-space:nowrap">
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
                        <?php } ?>
                        <?php if (!$incoming) { ?><tr><td colspan="6" class="text-muted">No incoming endpoints yet.</td></tr><?php } ?>
                        </tbody>
                    </table></div>
                    <p class="text-muted">Example: <code class="rw">curl -X POST <?php echo $esc($base); ?>/webhook/in/YOUR_TOKEN -H "Content-Type: application/json" -d '{"name":"Acme Ltd","phone":"+8801...","website":"acme.example"}'</code></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Outgoing webhooks</h4></div>
                <div class="card-body">
                    <p class="text-muted">Send CRM events to any URL (Zapier, Make, n8n, your own server). Signed with HMAC-SHA256, retried automatically on failure (1m, 5m, 30m, 2h, 12h).</p>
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
                        <?php foreach ($outgoing as $sub) { $ev = json_decode((string) $sub->events, true); ?>
                            <tr>
                                <td><?php echo $esc($sub->name); ?></td>
                                <td><code class="rw"><?php echo $esc($sub->url); ?></code></td>
                                <td><?php echo $esc(is_array($ev) ? implode(', ', $ev) : ''); ?></td>
                                <td><?php echo $sub->enabled ? '<span class="rw-badge ok">enabled</span>' : '<span class="rw-badge off">disabled</span>'; ?></td>
                                <td style="white-space:nowrap">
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
                        <?php } ?>
                        <?php if (!$outgoing) { ?><tr><td colspan="5" class="text-muted">No outgoing subscriptions yet.</td></tr><?php } ?>
                        </tbody>
                    </table></div>
                    <p class="text-muted">Payload: <code class="rw">{"event":"lead.created","id":123,"data":{...},"occurred_at":"...","source":"rise-crm"}</code> with headers <code class="rw">X-Rise-Event</code>, <code class="rw">X-Rise-Delivery</code>, <code class="rw">X-Rise-Signature</code>.</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Recent deliveries</h4></div>
                <div class="card-body"><div class="table-responsive"><table class="table table-hover">
                    <thead><tr><th>When</th><th>Event</th><th>Status</th><th>Attempts</th><th>HTTP</th><th>Next retry</th></tr></thead>
                    <tbody>
                    <?php foreach ($deliveries as $d) { ?>
                        <tr><td><?php echo $esc($d->created_at); ?></td><td><?php echo $esc($d->event); ?></td>
                        <td><span class="rw-badge <?php echo $d->status === 'delivered' ? 'ok' : ($d->status === 'failed' ? 'bad' : 'wait'); ?>"><?php echo $esc($d->status); ?></span></td>
                        <td><?php echo (int) $d->attempts; ?></td><td><?php echo $esc($d->response_code ?: '—'); ?></td>
                        <td><?php echo $esc($d->next_retry_at ?: '—'); ?></td></tr>
                    <?php } ?>
                    <?php if (!$deliveries) { ?><tr><td colspan="6" class="text-muted">No deliveries yet.</td></tr><?php } ?>
                    </tbody>
                </table></div></div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Recent incoming payloads</h4></div>
                <div class="card-body"><div class="table-responsive"><table class="table table-hover">
                    <thead><tr><th>When</th><th>Result</th><th>Payload</th></tr></thead>
                    <tbody>
                    <?php foreach ($incoming_log as $log) { ?>
                        <tr><td><?php echo $esc($log->created_at); ?></td><td><?php echo $esc($log->result); ?></td>
                        <td><code class="rw"><?php echo $esc(mb_substr((string) $log->payload, 0, 220)); ?></code></td></tr>
                    <?php } ?>
                    <?php if (!$incoming_log) { ?><tr><td colspan="3" class="text-muted">Nothing received yet.</td></tr><?php } ?>
                    </tbody>
                </table></div></div>
            </div>

        </div>
    </div>
</div>

<div class="rw-modal-bg" id="rw-modal-bg">
    <div class="rw-modal">
        <h4>Are you sure?</h4>
        <p id="rw-modal-text"></p>
        <button type="button" class="btn btn-default" id="rw-modal-cancel">Cancel</button>
        <button type="button" class="btn btn-danger" id="rw-modal-ok" style="float:right">Yes, delete</button>
    </div>
</div>
<div class="rw-toast" id="rw-toast"></div>
<script>
(function () {
    var toast = document.getElementById('rw-toast');
    function showToast(text) {
        toast.textContent = text;
        toast.style.display = 'block';
        setTimeout(function () { toast.style.display = 'none'; }, 4200);
    }
    <?php if (!empty($message)) { ?>showToast(<?php echo json_encode($message); ?>);<?php } ?>
    document.querySelectorAll('.rw-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            if (input && navigator.clipboard) {
                navigator.clipboard.writeText(input.value).then(function () { showToast('Copied to clipboard.'); });
            }
        });
    });
    var pendingForm = null;
    var bg = document.getElementById('rw-modal-bg');
    document.querySelectorAll('form.rw-confirm').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            pendingForm = form;
            document.getElementById('rw-modal-text').textContent = form.getAttribute('data-text') || 'This cannot be undone.';
            bg.style.display = 'flex';
        });
    });
    document.getElementById('rw-modal-cancel').addEventListener('click', function () {
        bg.style.display = 'none'; pendingForm = null;
    });
    document.getElementById('rw-modal-ok').addEventListener('click', function () {
        bg.style.display = 'none';
        if (pendingForm) { pendingForm.submit(); }
    });
})();
</script>
