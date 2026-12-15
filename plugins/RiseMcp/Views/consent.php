<?php
/** OAuth consent screen (admin only). Flat solid colours, compact. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$userName = trim($user->first_name . ' ' . $user->last_name);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connect <?php echo $esc($client->client_name); ?> — Rise MCP</title>
<style>
  body{font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f4f5f7;color:#1c1e21;margin:0;padding:24px}
  .wrap{max-width:520px;margin:40px auto}
  .card{background:#fff;border:1px solid #dde1e6;border-radius:10px;padding:26px}
  h1{font-size:20px;margin:0 0 10px}
  p{font-size:14px;line-height:1.55;color:#374151;margin:0 0 14px}
  .who{background:#f4f5f7;border:1px solid #e3e6eb;border-radius:8px;padding:12px 14px;font-size:14px;margin-bottom:16px}
  label.scope{display:block;border:1px solid #dde1e6;border-radius:8px;padding:12px 14px;margin-bottom:10px;cursor:pointer;font-size:14px}
  label.scope small{display:block;color:#5f6368;margin-top:3px;line-height:1.45}
  .row{display:flex;gap:10px;margin-top:18px}
  button{border:0;border-radius:6px;padding:10px 18px;font-size:14px;cursor:pointer}
  button.approve{background:#1a56db;color:#fff;flex:1}
  button.deny{background:#fff;color:#374151;border:1px solid #c9ced6}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>Connect <?php echo $esc($client->client_name); ?>?</h1>
    <p><strong><?php echo $esc($client->client_name); ?></strong> is asking to connect to
    Rise CRM through MCP. It will act with your administrator access, within the
    permission you choose below. You can disconnect it any time in
    Settings → Rise MCP.</p>
    <div class="who">Signed in as <strong><?php echo $esc($userName); ?></strong>
      (<?php echo $esc($user->email); ?>) — administrator</div>

    <form method="post" action="<?php echo $esc($action); ?>">
      <?php echo csrf_field(); ?>
      <?php foreach (array('client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'scope', 'state') as $field) { ?>
        <?php if (isset($raw[$field])) { ?>
        <input type="hidden" name="<?php echo $esc($field); ?>" value="<?php echo $esc($raw[$field]); ?>">
        <?php } ?>
      <?php } ?>

      <?php if (!empty($params['requested_write'])) { ?>
      <label class="scope">
        <input type="radio" name="scope_choice" value="read_write" checked>
        <strong>Read + write</strong>
        <small>View CRM data and create/update projects, tasks, clients, leads, invoices and tickets.</small>
      </label>
      <?php } ?>
      <label class="scope">
        <input type="radio" name="scope_choice" value="read"<?php echo empty($params['requested_write']) ? ' checked' : ''; ?>>
        <strong>Read only</strong>
        <small>View CRM data only. Nothing can be created or changed.</small>
      </label>

      <div class="row">
        <button type="submit" name="decision" value="deny" class="deny">Deny</button>
        <button type="submit" name="decision" value="approve" class="approve">Approve connection</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
