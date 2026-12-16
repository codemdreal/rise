<?php
/** Rise REST API settings (admin only) — native RISE settings layout,
 *  flat violet accent, custom popup/toast (never browser alert/confirm). */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$base = rtrim(base_url(), '/');
if (substr($base, -10) === '/index.php') {
    $base = substr($base, 0, -10);
}
$apiBase = $base . '/api/v1';
$endpoints = array(
    array('POST', '/auth/login', 'Email + password (+ device_name) → bearer token'),
    array('POST', '/auth/logout', 'Revoke the current token'),
    array('GET', '/auth/me', 'Current user'),
    array('GET', '/dashboard/stats', 'Scoped totals (staff only)'),
    array('GET / POST', '/projects', 'List (paginated, search) / create'),
    array('GET / PUT', '/projects/{id}', 'Get / update'),
    array('GET / POST', '/tasks', 'List / create'),
    array('GET / PUT', '/tasks/{id}', 'Get / update'),
    array('POST', '/tasks/{id}/status', 'Change status {status_id}'),
    array('GET', '/task-statuses', 'Task status list'),
    array('GET / POST', '/clients', 'List / create'),
    array('GET / PUT', '/clients/{id}', 'Get / update'),
    array('GET / POST', '/leads', 'List / create'),
    array('GET / PUT', '/leads/{id}', 'Get / update'),
    array('GET', '/invoices', 'List (read-only)'),
    array('GET', '/invoices/{id}', 'Get with line items'),
    array('GET / POST', '/tickets', 'List / create'),
    array('GET', '/tickets/{id}', 'Get with comments'),
    array('POST', '/tickets/{id}/reply', 'Reply {description, is_note?}'),
    array('GET', '/team-members', 'Staff list'),
    array('GET', '/notifications', 'Own notifications'),
    array('POST', '/notifications/{id}/read', 'Mark as read'),
);
?>
<style>
    .rise-rest-api .btn-violet{background:#7c3aed;border-color:#7c3aed;color:#fff}
    .rise-rest-api .btn-violet:hover{background:#6d28d9;border-color:#6d28d9;color:#fff}
    .rise-rest-api .badge-violet{background:#7c3aed;color:#fff}
    .rise-rest-api code{color:#6d28d9}
    #rise-rest-toast{position:fixed;right:22px;bottom:22px;z-index:2000;background:#1f2430;color:#fff;
        border-left:4px solid #7c3aed;border-radius:10px;padding:14px 18px;max-width:360px;
        box-shadow:0 12px 32px rgba(0,0,0,.25);font-size:14px;display:none}
    #rise-rest-popup-backdrop{position:fixed;inset:0;background:rgba(20,16,40,.45);z-index:2100;display:none;
        align-items:center;justify-content:center}
    #rise-rest-popup{background:#fff;border-radius:14px;max-width:400px;width:calc(100% - 40px);
        padding:26px;box-shadow:0 24px 60px rgba(0,0,0,.3);text-align:center}
    #rise-rest-popup .popup-icon{width:52px;height:52px;border-radius:50%;background:#ede9fe;color:#7c3aed;
        display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:24px;font-weight:700}
    #rise-rest-popup h4{margin:0 0 8px}
    #rise-rest-popup p{color:#5b6472;margin:0 0 20px}
    #rise-rest-popup .popup-actions{display:flex;gap:10px;justify-content:center}
</style>
<div id="page-content" class="page-wrapper clearfix rise-rest-api">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "rise_rest_api";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <div class="card">
                <div class="card-header"><h4>Rise REST API
                    <?php echo $enabled
                        ? '<span class="badge badge-violet">enabled</span>'
                        : '<span class="badge bg-secondary">disabled</span>'; ?></h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">API base URL</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="api-base" readonly value="<?php echo $esc($apiBase); ?>">
                                <small class="text-muted">App clients sign in with <code>POST /auth/login</code> (email + password) and send the returned token as <code>Authorization: Bearer …</code>. Staff see data per their role permissions; client users only see their own company data. No delete endpoints exist.</small>
                            </div>
                        </div>
                    </div>
                    <form method="post" action="<?php echo $esc(get_uri('rest_api_settings/save')); ?>" class="general-form">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <div class="row">
                                <label class="col-md-2">Enable API</label>
                                <div class="col-md-10">
                                    <label><input type="checkbox" class="form-check-input" name="enabled" value="1"
                                        <?php echo $enabled ? 'checked' : ''; ?>> Enabled
                                        <span class="text-muted">(when off, every API call returns 503)</span></label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="row">
                                <label for="expiry_days" class="col-md-2">Token expiry (days)</label>
                                <div class="col-md-3">
                                    <input type="number" min="1" max="3650" class="form-control" id="expiry_days"
                                           name="expiry_days" value="<?php echo (int) $expiry_days; ?>">
                                </div>
                                <div class="col-md-7">
                                    <small class="text-muted">Applies to tokens issued at future sign-ins. Rate limit: 120 requests/minute per token.</small>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-10 offset-md-2">
                                    <button type="submit" class="btn btn-violet"><span data-feather="check-circle" class="icon-16"></span> Save settings</button>
                                    <button type="button" class="btn btn-default" id="copy-base">Copy base URL</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Active tokens</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr><th>Owner</th><th>Device</th><th>Issued</th><th>Last used</th><th>Expires</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($tokens as $t) { ?>
                                <tr>
                                    <td><?php echo $esc(trim($t->owner_name)); ?><br>
                                        <span class="text-muted"><?php echo $esc($t->owner_email); ?> · <?php echo $esc($t->owner_type); ?></span></td>
                                    <td><?php echo $esc($t->device_name ?: '—'); ?></td>
                                    <td><?php echo $esc($t->created_at); ?></td>
                                    <td><?php echo $esc($t->last_used_at ?: '—'); ?></td>
                                    <td><?php echo $esc($t->expires_at ?: 'never'); ?></td>
                                    <td>
                                        <form method="post" action="<?php echo $esc(get_uri('rest_api_settings/revoke_token')); ?>"
                                              data-confirm-title="Revoke this token?"
                                              data-confirm-text="That device will be signed out of the API immediately and must sign in again.">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="token_id" value="<?php echo (int) $t->id; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if (!$tokens) { ?><tr><td colspan="6" class="text-muted">No active tokens. Tokens appear here after a user signs in through the API.</td></tr><?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Endpoints</h4></div>
                <div class="card-body">
                    <p class="text-muted">All responses are JSON: <code>{data: …}</code> on success (lists add <code>meta: {total, limit, offset}</code>), <code>{error: {message}}</code> on failure. Lists accept <code>?limit&amp;offset&amp;search</code>.</p>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>Method</th><th>Path</th><th>Description</th></tr></thead>
                            <tbody>
                            <?php foreach ($endpoints as $e) { ?>
                                <tr>
                                    <td><span class="badge badge-violet"><?php echo $esc($e[0]); ?></span></td>
                                    <td><code><?php echo $esc($e[1]); ?></code></td>
                                    <td><?php echo $esc($e[2]); ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Recent API activity</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr><th>Time</th><th>Request</th><th>User</th><th>Status</th><th>IP</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($audit as $row) { ?>
                                <tr>
                                    <td><?php echo $esc($row->created_at); ?></td>
                                    <td><code><?php echo $esc($row->method . ' ' . $row->path); ?></code>
                                        <?php if (!$row->success && $row->error) { ?><br><span class="text-danger"><?php echo $esc($row->error); ?></span><?php } ?></td>
                                    <td><?php echo $esc(trim((string) $row->user_name) ?: '—'); ?></td>
                                    <td><?php echo $row->success
                                        ? '<span class="badge bg-success">' . (int) $row->status_code . '</span>'
                                        : '<span class="badge bg-danger">' . (int) $row->status_code . '</span>'; ?></td>
                                    <td><?php echo $esc($row->ip); ?></td>
                                </tr>
                            <?php } ?>
                            <?php if (!$audit) { ?><tr><td colspan="5" class="text-muted">No API calls yet.</td></tr><?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="rise-rest-toast" role="status"></div>
<div id="rise-rest-popup-backdrop">
    <div id="rise-rest-popup" role="dialog" aria-modal="true">
        <div class="popup-icon">!</div>
        <h4 id="rise-rest-popup-title"></h4>
        <p id="rise-rest-popup-text"></p>
        <div class="popup-actions">
            <button type="button" class="btn btn-default" id="rise-rest-popup-cancel">Cancel</button>
            <button type="button" class="btn btn-danger" id="rise-rest-popup-ok">Revoke</button>
        </div>
    </div>
</div>
<script>
(function () {
    function toast(text) {
        var el = document.getElementById('rise-rest-toast');
        el.textContent = text;
        el.style.display = 'block';
        setTimeout(function () { el.style.display = 'none'; }, 4200);
    }
    <?php if (!empty($message)) { ?>
    toast(<?php echo json_encode($message); ?>);
    <?php } ?>
    var copyBtn = document.getElementById('copy-base');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var input = document.getElementById('api-base');
            if (navigator.clipboard) { navigator.clipboard.writeText(input.value); }
            toast('API base URL copied.');
        });
    }
    // Custom confirmation popup instead of the browser's confirm().
    var backdrop = document.getElementById('rise-rest-popup-backdrop');
    var pendingForm = null;
    document.querySelectorAll('form[data-confirm-title]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === '1') { return; }
            event.preventDefault();
            pendingForm = form;
            document.getElementById('rise-rest-popup-title').textContent = form.dataset.confirmTitle;
            document.getElementById('rise-rest-popup-text').textContent = form.dataset.confirmText || '';
            backdrop.style.display = 'flex';
        });
    });
    document.getElementById('rise-rest-popup-cancel').addEventListener('click', function () {
        backdrop.style.display = 'none';
        pendingForm = null;
    });
    document.getElementById('rise-rest-popup-ok').addEventListener('click', function () {
        backdrop.style.display = 'none';
        if (pendingForm) {
            pendingForm.dataset.confirmed = '1';
            pendingForm.submit();
        }
    });
    backdrop.addEventListener('click', function (event) {
        if (event.target === backdrop) { backdrop.style.display = 'none'; pendingForm = null; }
    });
})();
</script>
