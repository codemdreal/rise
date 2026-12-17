<?php
/** Rise MCP settings (admin only) — native RISE settings layout. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$mcpUrl = rtrim(base_url(), '/') . '/mcp';
?>
<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "rise_mcp";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php if (!empty($message)) { ?>
                <div class="alert alert-success" role="alert"><?php echo $esc($message); ?></div>
            <?php } ?>

            <?php if (!empty($new_token)) { ?>
                <div class="card">
                    <div class="card-header"><h4>Your new token (shown once)</h4></div>
                    <div class="card-body">
                        <div class="form-group">
                            <input type="text" class="form-control" id="new-token" readonly value="<?php echo $esc($new_token); ?>">
                        </div>
                        <button type="button" class="btn btn-default" onclick="navigator.clipboard.writeText(document.getElementById('new-token').value);this.innerText='Copied'">Copy token</button>
                    </div>
                </div>
            <?php } ?>

            <div class="card">
                <div class="card-header"><h4>Rise MCP</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">MCP endpoint</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" readonly value="<?php echo $esc($mcpUrl); ?>">
                                <small class="text-muted">Administrators only. Paste this URL into ChatGPT, Claude or Gemini as a custom connector, sign in and approve — no token needed.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Connected apps (OAuth)</h4></div>
                <div class="card-body">
                    <p class="text-muted">AI clients connected by approving the consent screen. Disconnecting revokes access immediately.</p>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr><th>App</th><th>Connected by</th><th>Scope</th><th>Connected</th><th>Last used</th><th>Status</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($apps as $app) { ?>
                                <?php $expired = !empty($app->expires_at) && strtotime($app->expires_at) < time(); ?>
                                <tr>
                                    <td><?php echo $esc($app->oauth_client_name ?: $app->name); ?></td>
                                    <td><?php echo $esc(trim($app->owner_name)); ?><br><span class="text-muted"><?php echo $esc($app->owner_email); ?></span></td>
                                    <td><span class="badge <?php echo $app->scope === 'read_write' ? 'bg-danger' : 'bg-primary'; ?>"><?php echo $esc($app->scope); ?></span></td>
                                    <td><?php echo $esc($app->created_at); ?></td>
                                    <td><?php echo $esc($app->last_used_at ?: '—'); ?></td>
                                    <td><?php echo !empty($app->revoked_at) ? '<span class="badge bg-secondary">disconnected</span>'
                                        : ($expired ? '<span class="badge bg-warning">access expired (refreshes automatically)</span>' : '<span class="badge bg-success">active</span>'); ?></td>
                                    <td>
                                        <?php if (empty($app->revoked_at)) { ?>
                                            <form method="post" action="<?php echo $esc(get_uri('mcp_settings/disconnect_app')); ?>" onsubmit="return confirm('Disconnect this app?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="token_id" value="<?php echo (int) $app->id; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Disconnect</button>
                                            </form>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if (!$apps) { ?><tr><td colspan="7" class="text-muted">No apps connected yet. Paste the endpoint URL above into your AI client to connect.</td></tr><?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Manual tokens (fallback)</h4></div>
                <div class="card-body">
                    <p class="text-muted">Only needed for clients without OAuth support. Prefer connecting by URL above. For the internship site's "Invite to CRM" button, create a token named "Internship Invite" with Read + write access here, then paste it in the internship admin under Interns, CRM settings.</p>
                    <form method="post" action="<?php echo $esc(get_uri('mcp_settings/create_token')); ?>" class="general-form">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <div class="row">
                                <label for="token_name" class="col-md-2">Create token</label>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" id="token_name" name="name" placeholder="Token name (e.g. Claude Code)" required>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-control" name="scope">
                                        <option value="read">Read only</option>
                                        <option value="read_write">Read + write</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-control" name="expiry_days">
                                        <option value="0">No expiry</option>
                                        <option value="30">Expires in 30 days</option>
                                        <option value="90">Expires in 90 days</option>
                                        <option value="365">Expires in 1 year</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-10 offset-md-2">
                                    <button type="submit" class="btn btn-primary"><span data-feather="plus-circle" class="icon-16"></span> Create token</button>
                                    <small class="text-muted d-block mt5">The token is bound to your admin account. If your account stops being an active administrator, the token stops working automatically.</small>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr><th>Name</th><th>Owner</th><th>Scope</th><th>Created</th><th>Last used</th><th>Expires</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($tokens as $t) { ?>
                                <tr>
                                    <td><?php echo $esc($t->name); ?></td>
                                    <td><?php echo $esc(trim($t->owner_name)); ?><br><span class="text-muted"><?php echo $esc($t->owner_email); ?></span></td>
                                    <td><span class="badge <?php echo $t->scope === 'read_write' ? 'bg-danger' : 'bg-primary'; ?>"><?php echo $esc($t->scope); ?></span>
                                        <?php if (!empty($t->revoked_at)) { ?><span class="badge bg-secondary">revoked</span><?php } ?></td>
                                    <td><?php echo $esc($t->created_at); ?></td>
                                    <td><?php echo $esc($t->last_used_at ?: '—'); ?></td>
                                    <td><?php echo $esc($t->expires_at ?: 'never'); ?></td>
                                    <td>
                                        <?php if (empty($t->revoked_at)) { ?>
                                            <form method="post" action="<?php echo $esc(get_uri('mcp_settings/revoke_token')); ?>" onsubmit="return confirm('Revoke this token?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="token_id" value="<?php echo (int) $t->id; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                            </form>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if (!$tokens) { ?><tr><td colspan="7" class="text-muted">No tokens yet.</td></tr><?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Administrator allowlist</h4></div>
                <div class="card-body">
                    <p class="text-muted">Tick the administrators who may use MCP. Leave all unticked to allow every administrator. Staff and clients can never use MCP.</p>
                    <form method="post" action="<?php echo $esc(get_uri('mcp_settings/save_allowlist')); ?>" class="general-form">
                        <?php echo csrf_field(); ?>
                        <?php foreach ($admins as $admin) { ?>
                            <div class="form-group">
                                <div class="row">
                                    <label class="col-md-10 offset-md-2">
                                        <input type="checkbox" class="form-check-input" name="allowlist[]" value="<?php echo (int) $admin->id; ?>"
                                            <?php echo in_array((int) $admin->id, $allowlist, true) ? 'checked' : ''; ?>>
                                        <?php echo $esc(trim($admin->first_name . ' ' . $admin->last_name)); ?> <span class="text-muted">(<?php echo $esc($admin->email); ?>)</span>
                                    </label>
                                </div>
                            </div>
                        <?php } ?>
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-10 offset-md-2">
                                    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> Save allowlist</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Recent MCP activity</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr><th>Time</th><th>Tool</th><th>User</th><th>Result</th><th>Arguments</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($audit as $row) { ?>
                                <tr>
                                    <td><?php echo $esc($row->created_at); ?></td>
                                    <td><code><?php echo $esc($row->tool); ?></code></td>
                                    <td><?php echo $esc($row->user_id); ?></td>
                                    <td><?php echo $row->success ? '<span class="badge bg-success">ok</span>' : '<span class="text-danger">' . $esc($row->error) . '</span>'; ?></td>
                                    <td style="max-width:340px;word-break:break-word"><?php echo $esc($row->arguments_summary); ?></td>
                                </tr>
                            <?php } ?>
                            <?php if (!$audit) { ?><tr><td colspan="5" class="text-muted">No MCP calls yet.</td></tr><?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
