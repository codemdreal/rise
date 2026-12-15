<?php
/** Social Login settings (admin only). Flat solid colours, compact. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$s = $settings;
$csrf = function_exists('csrf_field') ? csrf_field() : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Social Login Settings</title>
<style>
  body{font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f4f5f7;color:#1c1e21;margin:0;padding:24px}
  .wrap{max-width:860px;margin:0 auto}
  h1{font-size:22px;margin:0 0 4px} h2{font-size:16px;margin:0 0 12px}
  .sub{color:#5f6368;margin:0 0 20px;font-size:14px}
  .card{background:#fff;border:1px solid #dde1e6;border-radius:10px;padding:18px;margin-bottom:18px}
  label{display:block;font-size:13px;color:#374151;margin:12px 0 4px}
  label.inline{display:flex;align-items:center;gap:8px;font-size:14px;color:#1c1e21}
  input[type=text],input[type=password],select,textarea{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #c9ced6;border-radius:6px;font-size:14px}
  button{background:#1a56db;color:#fff;border:0;border-radius:6px;padding:10px 18px;font-size:14px;cursor:pointer}
  .msg{background:#e6f4ea;border:1px solid #a3d9b1;color:#14532d;padding:10px 14px;border-radius:8px;margin-bottom:16px;font-size:14px}
  code{background:#eceef1;padding:2px 6px;border-radius:4px;font-size:12px;word-break:break-all}
  .hint{font-size:12px;color:#5f6368;margin-top:4px}
  ol{font-size:13px;color:#374151;padding-left:20px;margin:8px 0}
  a{color:#1a56db}
</style>
</head>
<body>
<div class="wrap">
  <h1>Social Login</h1>
  <p class="sub">Login with Google and Facebook on the sign-in page. Only existing active accounts
  with a matching verified email are signed in, unless you enable new users below.
  <a href="<?php echo $esc(get_uri('dashboard')); ?>">Back to dashboard</a></p>

  <?php if (!empty($message)) { ?><div class="msg"><?php echo $esc($message); ?></div><?php } ?>

  <form method="post" action="<?php echo $esc(get_uri('social_login_settings/save')); ?>">
    <?php echo $csrf; ?>

    <div class="card">
      <h2>Google</h2>
      <label class="inline"><input type="checkbox" name="google_enabled" value="1" <?php echo $s['google_enabled'] === '1' ? 'checked' : ''; ?>> Enable Login with Google</label>
      <label>Client ID</label>
      <input type="text" name="google_client_id" value="<?php echo $esc($s['google_client_id']); ?>" autocomplete="off">
      <label>Client Secret <?php if ($google_secret_masked !== '') { ?><span class="hint">(saved: <?php echo $esc($google_secret_masked); ?> — leave blank to keep)</span><?php } ?></label>
      <input type="password" name="google_client_secret" value="" autocomplete="new-password" placeholder="<?php echo $google_secret_masked !== '' ? 'Leave blank to keep saved secret' : 'Paste client secret'; ?>">
      <?php if ($google_secret_masked !== '') { ?><label class="inline"><input type="checkbox" name="google_clear_secret" value="1"> Remove saved Google secret</label><?php } ?>
      <label>Authorized redirect URI (paste into Google Cloud Console)</label>
      <code><?php echo $esc($google_redirect_uri); ?></code>
      <ol>
        <li>Google Cloud Console → APIs &amp; Services → Credentials → Create OAuth client ID (Web application).</li>
        <li>Add the redirect URI above under "Authorized redirect URIs".</li>
        <li>Configure the OAuth consent screen (External, app name, your email), then copy Client ID + Secret here.</li>
      </ol>
    </div>

    <div class="card">
      <h2>Facebook</h2>
      <label class="inline"><input type="checkbox" name="facebook_enabled" value="1" <?php echo $s['facebook_enabled'] === '1' ? 'checked' : ''; ?>> Enable Login with Facebook</label>
      <label>App ID</label>
      <input type="text" name="facebook_client_id" value="<?php echo $esc($s['facebook_client_id']); ?>" autocomplete="off">
      <label>App Secret <?php if ($facebook_secret_masked !== '') { ?><span class="hint">(saved: <?php echo $esc($facebook_secret_masked); ?> — leave blank to keep)</span><?php } ?></label>
      <input type="password" name="facebook_client_secret" value="" autocomplete="new-password" placeholder="<?php echo $facebook_secret_masked !== '' ? 'Leave blank to keep saved secret' : 'Paste app secret'; ?>">
      <?php if ($facebook_secret_masked !== '') { ?><label class="inline"><input type="checkbox" name="facebook_clear_secret" value="1"> Remove saved Facebook secret</label><?php } ?>
      <label>Valid OAuth Redirect URI (paste into Meta app)</label>
      <code><?php echo $esc($facebook_redirect_uri); ?></code>
      <ol>
        <li>developers.facebook.com → Create App (type: Consumer) → add "Facebook Login".</li>
        <li>Facebook Login → Settings → paste the redirect URI above into "Valid OAuth Redirect URIs".</li>
        <li>Copy App ID + App Secret from Settings → Basic, then switch the app to Live mode.</li>
      </ol>
    </div>

    <div class="card">
      <h2>Connect step after signup / signin</h2>
      <label class="inline"><input type="checkbox" name="require_connect" value="1" <?php echo ($s['require_connect'] ?? '1') === '1' ? 'checked' : ''; ?>> Require connecting Google/Facebook before the dashboard</label>
      <div class="hint">On (default): after joining by invitation or signing in with a password, a user with no connected
      Google/Facebook account is sent to the connect step first, and cannot skip it. The connected email must match
      their account email. Off: the connect page offers "Skip for now". Admins can always reach this settings page.</div>
    </div>

    <div class="card">
      <h2>New users</h2>
      <label class="inline"><input type="checkbox" name="allow_new_users" value="1" <?php echo $s['allow_new_users'] === '1' ? 'checked' : ''; ?>> Allow new users (auto-create an account when the email is not found)</label>
      <div class="hint">Off (recommended): people without an account see "No account found for this email. Ask your administrator."</div>
      <label>New user type</label>
      <select name="new_user_type">
        <option value="client" <?php echo $s['new_user_type'] === 'client' ? 'selected' : ''; ?>>Client (creates a client + primary contact)</option>
        <option value="staff" <?php echo $s['new_user_type'] === 'staff' ? 'selected' : ''; ?>>Staff / team member (no role)</option>
      </select>
      <label>Allowed email domains (optional, one per line or comma separated)</label>
      <textarea name="allowed_domains" rows="3" placeholder="example.com"><?php echo $esc($s['allowed_domains']); ?></textarea>
      <div class="hint">Empty = any domain. When set, only these domains can sign in with Google/Facebook.</div>
    </div>

    <button type="submit">Save settings</button>
  </form>
</div>
</body>
</html>
