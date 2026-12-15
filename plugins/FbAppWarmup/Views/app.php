<?php
/** FB App Warmup — one app (admin only), native RISE settings layout. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$csrf = function_exists('csrf_field') ? csrf_field() : '';
$connected = !empty($app->user_token_enc);
?>
<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "fb_app_warmup";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php if (!empty($message)) { ?>
                <div class="alert alert-success" role="alert"><?php echo $esc($message); ?></div>
            <?php } ?>
            <?php if (!empty($error)) { ?>
                <div class="alert alert-danger" role="alert"><?php echo $esc($error); ?></div>
            <?php } ?>

            <p><a href="<?php echo $esc(get_uri('fb_warmup')); ?>">&larr; All Facebook apps</a></p>

            <form method="post" action="<?php echo $esc(get_uri('fb_warmup/save/' . $app->id)); ?>" class="general-form dashed-row" role="form">
                <?php echo $csrf; ?>
            <div class="card">
                <div class="card-header"><h4><?php echo $esc($app->name); ?></h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="name" class="col-md-2">Name</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo $esc($app->name); ?>" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="app_id" class="col-md-2">App ID</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="app_id" name="app_id" value="<?php echo $esc($app->app_id); ?>" autocomplete="off">
                                <small class="text-muted d-block mt5">Changing the App ID disconnects the Facebook account below.</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="app_secret" class="col-md-2">App Secret</label>
                            <div class="col-md-10">
                                <input type="password" class="form-control" id="app_secret" name="app_secret" value="" autocomplete="new-password"
                                       placeholder="<?php echo $secret_masked !== '' ? 'Leave blank to keep saved secret' : 'Paste app secret'; ?>">
                                <?php if ($secret_masked !== '') { ?>
                                    <small class="text-muted d-block mt5">Saved: <?php echo $esc($secret_masked); ?> — leave blank to keep.</small>
                                    <label class="mt5"><input type="checkbox" class="form-check-input" name="clear_secret" value="1"> Remove saved secret</label>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">Valid OAuth Redirect URI</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" readonly value="<?php echo $esc($redirect_uri); ?>">
                                <small class="text-muted d-block mt5">Meta app → Facebook Login → Settings → Valid OAuth Redirect URIs.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Permissions to warm up</h4></div>
                <div class="card-body">
                    <label><input type="checkbox" class="form-check-input fb-warmup-select-all"> Select all</label>
                    <?php foreach ($catalogue as $group => $perms) { ?>
                        <div class="mt10"><strong><?php echo $esc($group); ?></strong></div>
                        <?php foreach ($perms as $perm => $spec) { ?>
                            <label class="d-block">
                                <input type="checkbox" class="form-check-input fb-warmup-perm" name="permissions[]" value="<?php echo $esc($perm); ?>"
                                    <?php echo in_array($perm, $selected, true) ? 'checked' : ''; ?>>
                                <?php echo $esc($perm); ?>
                                <small class="text-muted">— <?php echo $esc($spec['note']); ?> (<?php echo $esc($spec['endpoint']); ?>)</small>
                                <?php if (isset($first_success[$perm])) { ?>
                                    <span class="badge bg-success">first call <?php echo $esc($first_success[$perm]); ?></span>
                                <?php } ?>
                                <?php if ($granted && !in_array($perm, $granted, true) && in_array($perm, $selected, true)) { ?>
                                    <span class="badge bg-secondary">not granted yet</span>
                                <?php } ?>
                            </label>
                        <?php } ?>
                    <?php } ?>
                    <p class="text-muted mt10">Some permissions only register after a <strong>user-token</strong> call —
                    that is why step 1 (connect) exists. App-token calls (app info, roles, subscriptions)
                    are always made as well.</p>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-default"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                    <button type="submit" class="btn btn-primary" formaction="<?php echo $esc(get_uri('fb_warmup/connect/' . $app->id)); ?>">
                        Step 1: Connect Facebook account</button>
                    <button type="submit" class="btn btn-primary" formaction="<?php echo $esc(get_uri('fb_warmup/run/' . $app->id)); ?>">
                        Step 2: Make first calls</button>
                </div>
            </div>
            </form>

            <div class="card">
                <div class="card-header"><h4>Connected Facebook account</h4></div>
                <div class="card-body">
                    <?php if ($connected) { ?>
                        <p><span class="badge bg-success">connected</span>
                           <?php echo $esc($app->fb_user_name); ?>
                           <small class="text-muted">since <?php echo $esc($app->connected_at); ?>.
                           Granted: <?php echo $esc(implode(', ', $granted) ?: '—'); ?></small></p>
                        <form method="post" action="<?php echo $esc(get_uri('fb_warmup/disconnect/' . $app->id)); ?>"
                              onsubmit="return confirm('Disconnect this Facebook account from the app?');">
                            <?php echo $csrf; ?>
                            <button type="submit" class="btn btn-default btn-sm">Disconnect</button>
                        </form>
                    <?php } else { ?>
                        <p class="text-muted">Not connected yet. Use "Step 1: Connect Facebook account" above —
                        it requests exactly the selected permissions, then makes the first calls automatically.</p>
                    <?php } ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Call history</h4></div>
                <div class="card-body">
                    <?php if (!$calls) { ?>
                        <p class="text-muted">No calls yet for this app.</p>
                    <?php } else { ?>
                    <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Time</th><th>Permission</th><th>Endpoint</th><th>Token</th><th>Status</th><th>Result</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($calls as $call) { ?>
                            <tr>
                                <td><?php echo $esc($call->called_at); ?></td>
                                <td><?php echo $esc($call->permission); ?></td>
                                <td><small><?php echo $esc($call->endpoint); ?></small></td>
                                <td><?php echo $esc($call->token_type); ?></td>
                                <td>
                                    <?php if ($call->success) { ?>
                                        <span class="badge bg-success"><?php echo (int) $call->http_status; ?> OK</span>
                                    <?php } elseif ((int) $call->http_status === 0) { ?>
                                        <span class="badge bg-secondary">skipped</span>
                                    <?php } else { ?>
                                        <span class="badge bg-danger"><?php echo (int) $call->http_status; ?> error</span>
                                    <?php } ?>
                                </td>
                                <td><small><?php echo $esc($call->message); ?></small></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                    <?php } ?>
                </div>
                <div class="card-footer">
                    <form method="post" action="<?php echo $esc(get_uri('fb_warmup/delete/' . $app->id)); ?>" class="d-inline"
                          onsubmit="return confirm('Delete this app and its whole call history?');">
                        <?php echo $csrf; ?>
                        <button type="submit" class="btn btn-danger btn-sm">Delete app</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.fb-warmup-select-all').forEach(function (box) {
    box.addEventListener('change', function () {
        document.querySelectorAll('.fb-warmup-perm').forEach(function (p) { p.checked = box.checked; });
    });
});
</script>
