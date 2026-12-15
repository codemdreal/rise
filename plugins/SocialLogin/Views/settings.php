<?php
/** Social Login settings (admin only) — native RISE settings layout. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$s = $settings;
$csrf = function_exists('csrf_field') ? csrf_field() : '';
?>
<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "social_login";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php if (!empty($message)) { ?>
                <div class="alert alert-success" role="alert"><?php echo $esc($message); ?></div>
            <?php } ?>

            <form method="post" action="<?php echo $esc(get_uri('social_login_settings/save')); ?>" class="general-form dashed-row" role="form">
                <?php echo $csrf; ?>

            <div class="card">
                <div class="card-header"><h4>Google</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="google_enabled" class="col-md-2">Enable Login with Google</label>
                            <div class="col-md-10">
                                <input type="checkbox" class="form-check-input ml15" id="google_enabled" name="google_enabled" value="1" <?php echo $s['google_enabled'] === '1' ? 'checked' : ''; ?>>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="google_client_id" class="col-md-2">Client ID</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="google_client_id" name="google_client_id" value="<?php echo $esc($s['google_client_id']); ?>" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="google_client_secret" class="col-md-2">Client Secret</label>
                            <div class="col-md-10">
                                <input type="password" class="form-control" id="google_client_secret" name="google_client_secret" value="" autocomplete="new-password" placeholder="<?php echo $google_secret_masked !== '' ? 'Leave blank to keep saved secret' : 'Paste client secret'; ?>">
                                <?php if ($google_secret_masked !== '') { ?>
                                    <small class="text-muted d-block mt5">Saved: <?php echo $esc($google_secret_masked); ?> — leave blank to keep.</small>
                                    <label class="mt5"><input type="checkbox" class="form-check-input" name="google_clear_secret" value="1"> Remove saved Google secret</label>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">Authorized redirect URI (paste into Google Cloud Console)</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" readonly value="<?php echo $esc($google_redirect_uri); ?>">
                                <ol class="text-muted mt10">
                                        <li>Google Cloud Console → APIs &amp; Services → Credentials → Create OAuth client ID (Web application).</li>
                                        <li>Add the redirect URI above under "Authorized redirect URIs".</li>
                                        <li>Configure the OAuth consent screen (External, app name, your email), then copy Client ID + Secret here.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Facebook</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="facebook_enabled" class="col-md-2">Enable Login with Facebook</label>
                            <div class="col-md-10">
                                <input type="checkbox" class="form-check-input ml15" id="facebook_enabled" name="facebook_enabled" value="1" <?php echo $s['facebook_enabled'] === '1' ? 'checked' : ''; ?>>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="facebook_client_id" class="col-md-2">App ID</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" id="facebook_client_id" name="facebook_client_id" value="<?php echo $esc($s['facebook_client_id']); ?>" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="facebook_client_secret" class="col-md-2">App Secret</label>
                            <div class="col-md-10">
                                <input type="password" class="form-control" id="facebook_client_secret" name="facebook_client_secret" value="" autocomplete="new-password" placeholder="<?php echo $facebook_secret_masked !== '' ? 'Leave blank to keep saved secret' : 'Paste app secret'; ?>">
                                <?php if ($facebook_secret_masked !== '') { ?>
                                    <small class="text-muted d-block mt5">Saved: <?php echo $esc($facebook_secret_masked); ?> — leave blank to keep.</small>
                                    <label class="mt5"><input type="checkbox" class="form-check-input" name="facebook_clear_secret" value="1"> Remove saved Facebook secret</label>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2">Valid OAuth Redirect URI (paste into Meta app)</label>
                            <div class="col-md-10">
                                <input type="text" class="form-control" readonly value="<?php echo $esc($facebook_redirect_uri); ?>">
                                <ol class="text-muted mt10">
                                        <li>developers.facebook.com → Create App (type: Consumer) → add "Facebook Login".</li>
                                        <li>Facebook Login → Settings → paste the redirect URI above into "Valid OAuth Redirect URIs".</li>
                                        <li>Copy App ID + App Secret from Settings → Basic, then switch the app to Live mode.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Connect step after signup / signin</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="require_connect" class="col-md-2">Require connecting Google/Facebook before the dashboard</label>
                            <div class="col-md-10">
                                <input type="checkbox" class="form-check-input ml15" id="require_connect" name="require_connect" value="1" <?php echo ($s['require_connect'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <small class="text-muted d-block mt5">On (default): after joining by invitation or signing in with a password, a user with no connected
                                Google/Facebook account is sent to the connect step first, and cannot skip it. The connected email must match
                                their account email. Off: the connect page offers "Skip for now". Admins can always reach this settings page.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>New users</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="allow_new_users" class="col-md-2">Allow new users</label>
                            <div class="col-md-10">
                                <input type="checkbox" class="form-check-input ml15" id="allow_new_users" name="allow_new_users" value="1" <?php echo $s['allow_new_users'] === '1' ? 'checked' : ''; ?>>
                                <small class="text-muted d-block mt5">Auto-create an account when the email is not found. Off (recommended): people without an account see "No account found for this email. Ask your administrator."</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="new_user_type" class="col-md-2">New user type</label>
                            <div class="col-md-10">
                                <select class="form-control" id="new_user_type" name="new_user_type">
                                    <option value="client" <?php echo $s['new_user_type'] === 'client' ? 'selected' : ''; ?>>Client (creates a client + primary contact)</option>
                                    <option value="staff" <?php echo $s['new_user_type'] === 'staff' ? 'selected' : ''; ?>>Staff / team member (no role)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="allowed_domains" class="col-md-2">Allowed email domains</label>
                            <div class="col-md-10">
                                <textarea class="form-control" id="allowed_domains" name="allowed_domains" rows="3" placeholder="example.com"><?php echo $esc($s['allowed_domains']); ?></textarea>
                                <small class="text-muted d-block mt5">Optional, one per line or comma separated. Empty = any domain. When set, only these domains can sign in with Google/Facebook.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                </div>
            </div>
            </form>
        </div>
    </div>
</div>
