<?php
/** Rise MCP settings (admin only). Flat solid colours, compact. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$mcpUrl = rtrim(base_url(), '/') . '/mcp';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rise MCP Settings</title>
<style>
  body{font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f4f5f7;color:#1c1e21;margin:0;padding:24px}
  .wrap{max-width:980px;margin:0 auto}
  h1{font-size:22px;margin:0 0 4px} h2{font-size:16px;margin:0 0 12px}
  .sub{color:#5f6368;margin:0 0 20px;font-size:14px}
  .card{background:#fff;border:1px solid #dde1e6;border-radius:10px;padding:18px;margin-bottom:18px}
  table{width:100%;border-collapse:collapse;font-size:13px}
  th,td{text-align:left;padding:8px 6px;border-bottom:1px solid #eceef1;vertical-align:top}
  th{color:#5f6368;font-weight:600}
  input[type=text],select{padding:8px 10px;border:1px solid #c9ced6;border-radius:6px;font-size:14px}
  button{background:#1a56db;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-size:14px;cursor:pointer}
  button.danger{background:#c81e1e} button.small{padding:5px 10px;font-size:12px}
  .msg{background:#e6f4ea;border:1px solid #a3d9b1;color:#14532d;padding:10px 14px;border-radius:8px;margin-bottom:16px;font-size:14px}
  .tokenbox{background:#111827;color:#f9fafb;padding:14px;border-radius:8px;font-family:ui-monospace,Menlo,monospace;font-size:13px;word-break:break-all;margin:10px 0}
  .badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#e8eefc;color:#1a56db}
  .badge.write{background:#fde8e8;color:#9b1c1c} .badge.revoked{background:#e5e7eb;color:#6b7280}
  label{font-size:13px;color:#374151;margin-right:14px}
  .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
  code{background:#eceef1;padding:2px 6px;border-radius:4px;font-size:12px}
  a{color:#1a56db}
</style>
</head>
<body>
<div class="wrap">
  <h1>Rise MCP</h1>
  <p class="sub">Model Context Protocol endpoint: <code><?php echo $esc($mcpUrl); ?></code> — administrators only.
  Paste this URL into ChatGPT, Claude or Gemini as a custom connector, sign in and approve — no token needed.
  <a href="<?php echo $esc(get_uri('dashboard')); ?>">Back to dashboard</a></p>

  <?php if (!empty($message)) { ?><div class="msg"><?php echo $esc($message); ?></div><?php } ?>

  <?php if (!empty($new_token)) { ?>
  <div class="card">
    <h2>Your new token (shown once)</h2>
    <div class="tokenbox" id="new-token"><?php echo $esc($new_token); ?></div>
    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('new-token').innerText.trim());this.innerText='Copied'">Copy token</button>
  </div>
  <?php } ?>


  <div class="card">
    <h2>Connected apps (OAuth)</h2>
    <p class="sub">AI clients connected by approving the consent screen. Disconnecting revokes access immediately.</p>
    <table>
      <tr><th>App</th><th>Connected by</th><th>Scope</th><th>Connected</th><th>Last used</th><th>Status</th><th></th></tr>
      <?php foreach ($apps as $app) { ?>
      <?php $expired = !empty($app->expires_at) && strtotime($app->expires_at) < time(); ?>
      <tr>
        <td><?php echo $esc($app->oauth_client_name ?: $app->name); ?></td>
        <td><?php echo $esc(trim($app->owner_name)); ?><br><span style="color:#5f6368"><?php echo $esc($app->owner_email); ?></span></td>
        <td><span class="badge<?php echo $app->scope === 'read_write' ? ' write' : ''; ?>"><?php echo $esc($app->scope); ?></span></td>
        <td><?php echo $esc($app->created_at); ?></td>
        <td><?php echo $esc($app->last_used_at ?: '—'); ?></td>
        <td><?php echo !empty($app->revoked_at) ? '<span class="badge revoked">disconnected</span>'
            : ($expired ? '<span class="badge">access expired (refreshes automatically)</span>' : '<span class="badge">active</span>'); ?></td>
        <td>
          <?php if (empty($app->revoked_at)) { ?>
          <form method="post" action="<?php echo $esc(get_uri('mcp_settings/disconnect_app')); ?>" onsubmit="return confirm('Disconnect this app?')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="token_id" value="<?php echo (int) $app->id; ?>">
            <button type="submit" class="danger small">Disconnect</button>
          </form>
          <?php } ?>
        </td>
      </tr>
      <?php } ?>
      <?php if (!$apps) { ?><tr><td colspan="7">No apps connected yet. Paste the endpoint URL above into your AI client to connect.</td></tr><?php } ?>
    </table>
  </div>

  <div class="card">
    <h2>Manual tokens (fallback)</h2>
    <p class="sub">Only needed for clients without OAuth support. Prefer connecting by URL above.</p>
    <h2 style="font-size:14px">Create token</h2>
    <form method="post" action="<?php echo $esc(get_uri('mcp_settings/create_token')); ?>" class="row">
      <?php echo csrf_field(); ?>
      <input type="text" name="name" placeholder="Token name (e.g. Claude Code)" required>
      <select name="scope">
        <option value="read">Read only</option>
        <option value="read_write">Read + write</option>
      </select>
      <select name="expiry_days">
        <option value="0">No expiry</option>
        <option value="30">Expires in 30 days</option>
        <option value="90">Expires in 90 days</option>
        <option value="365">Expires in 1 year</option>
      </select>
      <button type="submit">Create token</button>
    </form>
    <p class="sub" style="margin:12px 0 0">The token is bound to your admin account. If your account stops being an active administrator, the token stops working automatically.</p>
  </div>

  <div class="card">
    <h2>Manual tokens</h2>
    <table>
      <tr><th>Name</th><th>Owner</th><th>Scope</th><th>Created</th><th>Last used</th><th>Expires</th><th></th></tr>
      <?php foreach ($tokens as $t) { ?>
      <tr>
        <td><?php echo $esc($t->name); ?></td>
        <td><?php echo $esc(trim($t->owner_name)); ?><br><span style="color:#5f6368"><?php echo $esc($t->owner_email); ?></span></td>
        <td><span class="badge<?php echo $t->scope === 'read_write' ? ' write' : ''; ?>"><?php echo $esc($t->scope); ?></span>
          <?php if (!empty($t->revoked_at)) { ?><span class="badge revoked">revoked</span><?php } ?></td>
        <td><?php echo $esc($t->created_at); ?></td>
        <td><?php echo $esc($t->last_used_at ?: '—'); ?></td>
        <td><?php echo $esc($t->expires_at ?: 'never'); ?></td>
        <td>
          <?php if (empty($t->revoked_at)) { ?>
          <form method="post" action="<?php echo $esc(get_uri('mcp_settings/revoke_token')); ?>" onsubmit="return confirm('Revoke this token?')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="token_id" value="<?php echo (int) $t->id; ?>">
            <button type="submit" class="danger small">Revoke</button>
          </form>
          <?php } ?>
        </td>
      </tr>
      <?php } ?>
      <?php if (!$tokens) { ?><tr><td colspan="7">No tokens yet.</td></tr><?php } ?>
    </table>
  </div>

  <div class="card">
    <h2>Administrator allowlist</h2>
    <p class="sub">Tick the administrators who may use MCP. Leave all unticked to allow every administrator. Staff and clients can never use MCP.</p>
    <form method="post" action="<?php echo $esc(get_uri('mcp_settings/save_allowlist')); ?>">
      <?php echo csrf_field(); ?>
      <?php foreach ($admins as $admin) { ?>
        <label><input type="checkbox" name="allowlist[]" value="<?php echo (int) $admin->id; ?>"
          <?php echo in_array((int) $admin->id, $allowlist, true) ? 'checked' : ''; ?>>
          <?php echo $esc(trim($admin->first_name . ' ' . $admin->last_name)); ?> (<?php echo $esc($admin->email); ?>)</label>
      <?php } ?>
      <div style="margin-top:14px"><button type="submit">Save allowlist</button></div>
    </form>
  </div>

  <div class="card">
    <h2>Recent MCP activity</h2>
    <table>
      <tr><th>Time</th><th>Tool</th><th>User</th><th>Result</th><th>Arguments</th></tr>
      <?php foreach ($audit as $row) { ?>
      <tr>
        <td><?php echo $esc($row->created_at); ?></td>
        <td><code><?php echo $esc($row->tool); ?></code></td>
        <td><?php echo $esc($row->user_id); ?></td>
        <td><?php echo $row->success ? 'ok' : '<span style="color:#c81e1e">' . $esc($row->error) . '</span>'; ?></td>
        <td style="max-width:340px;word-break:break-word"><?php echo $esc($row->arguments_summary); ?></td>
      </tr>
      <?php } ?>
      <?php if (!$audit) { ?><tr><td colspan="5">No MCP calls yet.</td></tr><?php } ?>
    </table>
  </div>
</div>
</body>
</html>
