<?php
/** FB App Warmup — apps list (admin only), native RISE settings layout. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$csrf = function_exists('csrf_field') ? csrf_field() : '';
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

            <div class="card">
                <div class="card-header"><h4>Facebook apps (<?php echo (int) $total; ?>)</h4></div>
                <div class="card-body">
                    <p class="text-muted">After adding an app's App ID + App Secret, its permissions become
                    available about 24 hours after the <strong>first API call</strong> for each permission.
                    Add every app here, connect your Facebook account on each app, and make the first calls —
                    the clock starts from the recorded call time. Most permissions only register after a
                    <strong>user-token</strong> call, which is why the connect step exists.</p>

                    <?php if (!$apps) { ?>
                        <p>No apps yet. Add your first app below.</p>
                    <?php } else { ?>
                    <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th><th>App ID</th><th>Permissions</th>
                                <th>First calls made</th><th>Connected</th><th>Last run</th><th>Added</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($apps as $app) { ?>
                            <tr>
                                <td><a href="<?php echo $esc(get_uri('fb_warmup/app/' . $app->id)); ?>"><?php echo $esc($app->name); ?></a></td>
                                <td><?php echo $esc($app->app_id); ?></td>
                                <td><?php echo (int) $app->selected_count; ?> selected</td>
                                <td>
                                    <?php if ($app->first_calls_made > 0) { ?>
                                        <span class="badge bg-success"><?php echo (int) $app->first_calls_made; ?> done</span>
                                    <?php } else { ?>
                                        <span class="badge bg-secondary">none yet</span>
                                    <?php } ?>
                                </td>
                                <td><?php echo $app->connected
                                    ? '<span class="badge bg-success">' . $esc($app->fb_user_name ?: 'yes') . '</span>'
                                    : '<span class="badge bg-secondary">no</span>'; ?></td>
                                <td><?php echo $esc($app->last_run_at ?: '—'); ?></td>
                                <td><?php echo $esc(substr((string) $app->created_at, 0, 10)); ?></td>
                                <td class="text-end">
                                    <a class="btn btn-default btn-sm" href="<?php echo $esc(get_uri('fb_warmup/app/' . $app->id)); ?>">Open</a>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>

                    <div class="row mt10">
                        <div class="col-md-6">
                            <?php if ($pages > 1) { ?>
                                <?php for ($p = 1; $p <= $pages; $p++) { ?>
                                    <?php if ($p === $page) { ?>
                                        <span class="btn btn-primary btn-sm"><?php echo $p; ?></span>
                                    <?php } else { ?>
                                        <a class="btn btn-default btn-sm" href="<?php echo $esc(get_uri('fb_warmup?page=' . $p . '&per_page=' . $per_page)); ?>"><?php echo $p; ?></a>
                                    <?php } ?>
                                <?php } ?>
                            <?php } ?>
                        </div>
                        <div class="col-md-6 text-end">
                            <form method="get" action="<?php echo $esc(get_uri('fb_warmup')); ?>" class="d-inline">
                                <label class="text-muted">Per page
                                    <select name="per_page" class="form-control d-inline-block w-auto" onchange="this.form.submit()">
                                        <?php foreach (array(10, 25, 50, 100) as $n) { ?>
                                            <option value="<?php echo $n; ?>" <?php echo $per_page === $n ? 'selected' : ''; ?>><?php echo $n; ?></option>
                                        <?php } ?>
                                    </select>
                                </label>
                            </form>
                            <form method="post" action="<?php echo $esc(get_uri('fb_warmup/run_all')); ?>" class="d-inline"
                                  onsubmit="return confirm('Make first calls for ALL apps now?');">
                                <?php echo $csrf; ?>
                                <button type="submit" class="btn btn-primary btn-sm">Run all apps</button>
                            </form>
                        </div>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <form method="post" action="<?php echo $esc(get_uri('fb_warmup/add')); ?>" class="general-form dashed-row" role="form">
                <?php echo $csrf; ?>
            <div class="card">
                <div class="card-header"><h4>Add app</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="name" class="col-md-2">Name</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="name" name="name" placeholder="e.g. Client X — main app" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="app_id" class="col-md-2">App ID</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="app_id" name="app_id" autocomplete="off" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="app_secret" class="col-md-2">App Secret</label>
                            <div class="col-md-10">
                                <input type="password" class="form-control" id="app_secret" name="app_secret" autocomplete="new-password" required>
                                <small class="text-muted d-block mt5">Stored in this CRM only, shown masked afterwards.</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">Permissions</label>
                            <div class="col-md-10">
                                <label><input type="checkbox" class="form-check-input fb-warmup-select-all"> Select all</label>
                                <?php foreach ($catalogue as $group => $perms) { ?>
                                    <div class="mt10"><strong><?php echo $esc($group); ?></strong></div>
                                    <?php foreach ($perms as $perm => $spec) { ?>
                                        <label class="d-block">
                                            <input type="checkbox" class="form-check-input fb-warmup-perm" name="permissions[]" value="<?php echo $esc($perm); ?>">
                                            <?php echo $esc($perm); ?>
                                            <small class="text-muted">— <?php echo $esc($spec['note']); ?></small>
                                        </label>
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">Valid OAuth Redirect URI</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" readonly value="<?php echo $esc($redirect_uri); ?>">
                                <small class="text-muted d-block mt5">Add this exact URI in every Meta app:
                                Facebook Login → Settings → Valid OAuth Redirect URIs.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><span data-feather="plus-circle" class="icon-16"></span> Add app</button>
                </div>
            </div>
            </form>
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
