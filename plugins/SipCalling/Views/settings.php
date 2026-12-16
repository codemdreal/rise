<?php
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$csrf = function_exists('csrf_field') ? csrf_field() : '';
function sip_row($label, $input, $hint = '') {
    echo '<div class="form-group"><div class="row"><label class="col-md-3">' . $label . '</label>'
       . '<div class="col-md-9">' . $input
       . ($hint ? '<small class="text-muted d-block mt5">' . $hint . '</small>' : '')
       . '</div></div></div>';
}
?>
<div id="page-content" class="page-wrapper clearfix"><div class="row">
<div class="col-sm-3 col-lg-2"><?php $tab_view['active_tab'] = "sip_calling"; echo view("settings/tabs", $tab_view); ?></div>
<div class="col-sm-9 col-lg-10">
<?php if (!empty($message)) { ?><div class="alert alert-success" role="alert"><?php echo $esc($message); ?></div><?php } ?>
<form method="post" action="<?php echo $esc(get_uri('sip_calling_settings/save')); ?>" class="general-form dashed-row" role="form"><?php echo $csrf; ?>

<div class="card"><div class="card-header"><h4><span data-feather="phone-call" class="icon-16"></span> <?php echo app_lang('sip_calling'); ?></h4></div>
<div class="card-body">
<?php
sip_row(app_lang('enable_calling'),
    '<input type="checkbox" class="form-check-input ml15" name="enabled" value="1"' . ($enabled ? ' checked' : '') . '>',
    app_lang('enable_calling_hint'));
?>
</div></div>

<div class="card mt15"><div class="card-header"><h4><?php echo app_lang('sip_trunk'); ?></h4></div>
<div class="card-body">
<?php if (empty($trunk['has_password'])) { ?><div class="alert alert-info" role="alert"><?php echo app_lang('sip_prefilled_hint'); ?></div><?php } ?>
<?php
sip_row(app_lang('trunk_name'), '<input type="text" class="form-control" name="trunk_name" value="' . $esc($trunk['name']) . '" placeholder="Callix">');
sip_row(app_lang('sip_host'), '<input type="text" class="form-control" name="trunk_host" value="' . $esc($trunk['host']) . '" placeholder="sip.example.com">',
    app_lang('sip_host_hint'));
sip_row(app_lang('sip_port'), '<input type="number" class="form-control" name="trunk_port" value="' . (int) $trunk['port'] . '" min="1" max="65535">');
sip_row(app_lang('sip_username'), '<input type="text" class="form-control" name="trunk_username" value="' . $esc($trunk['username']) . '" autocomplete="off">');
sip_row(app_lang('sip_password'),
    '<input type="password" class="form-control" name="trunk_password" value="" autocomplete="new-password" placeholder="' . ($trunk['has_password'] ? '•••••••• (saved — leave blank to keep)' : app_lang('sip_password_placeholder')) . '">',
    app_lang('sip_password_hint'));
sip_row(app_lang('caller_id'), '<input type="text" class="form-control" name="trunk_caller_id" value="' . $esc($trunk['caller_id']) . '" placeholder="+8801XXXXXXXXX">',
    app_lang('caller_id_hint'));
$transport_opts = '';
foreach (array('udp' => 'UDP', 'tcp' => 'TCP', 'tls' => 'TLS') as $v => $label) {
    $transport_opts .= '<option value="' . $v . '"' . ($trunk['transport'] === $v ? ' selected' : '') . '>' . $label . '</option>';
}
sip_row(app_lang('sip_transport'), '<select class="form-control" name="trunk_transport">' . $transport_opts . '</select>');
sip_row(app_lang('sip_codecs'), '<input type="text" class="form-control" name="trunk_codecs" value="' . $esc($trunk['codecs']) . '" placeholder="G.711a,G.711u,G.729">',
    app_lang('sip_codecs_hint'));
$dtmf_opts = '';
foreach (array('RFC2833', 'SIP INFO', 'In-band') as $v) {
    $dtmf_opts .= '<option value="' . $v . '"' . (($trunk['dtmf'] ?? 'RFC2833') === $v ? ' selected' : '') . '>' . $v . '</option>';
}
sip_row(app_lang('sip_dtmf'), '<select class="form-control" name="trunk_dtmf">' . $dtmf_opts . '</select>');
sip_row(app_lang('sip_channels'), '<input type="number" class="form-control" name="trunk_channels" value="' . (int) ($trunk['channels'] ?? 3) . '" min="1" max="100">',
    app_lang('sip_channels_hint'));
$reg = !empty($trunk['registration']);
sip_row(app_lang('sip_registration'),
    '<select class="form-control" name="trunk_registration">'
    . '<option value="1"' . ($reg ? ' selected' : '') . '>' . app_lang('sip_registration_yes') . '</option>'
    . '<option value="0"' . (!$reg ? ' selected' : '') . '>' . app_lang('sip_registration_no') . '</option></select>');
sip_row(app_lang('sip_domain'), '<input type="text" class="form-control" name="trunk_domain" value="' . $esc($trunk['domain']) . '" placeholder="sip.example.com">',
    app_lang('sip_domain_hint'));
sip_row(app_lang('sip_websocket_url'), '<input type="text" class="form-control" name="trunk_websocket_url" value="' . $esc($trunk['websocket_url']) . '" placeholder="wss://sip.example.com:8089/ws">',
    app_lang('sip_websocket_hint'));
sip_row('STUN', '<input type="text" class="form-control" name="trunk_stun" value="' . $esc($trunk['stun']) . '">');
?>
<div class="form-group"><div class="row"><label class="col-md-3"><?php echo app_lang('test_connection'); ?></label>
<div class="col-md-9">
  <button type="button" class="btn btn-default" id="sip-test-btn"><span data-feather="activity" class="icon-16"></span> <?php echo app_lang('test_trunk_server'); ?></button>
  <button type="button" class="btn btn-default" id="sip-test-browser-btn"><span data-feather="globe" class="icon-16"></span> <?php echo app_lang('test_browser_registration'); ?></button>
  <pre id="sip-test-result" class="mt10" style="display:none;white-space:pre-wrap;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:12px"></pre>
  <small class="text-muted d-block mt5"><?php echo app_lang('test_connection_hint'); ?></small>
</div></div></div>
</div></div>

<div class="card mt15"><div class="card-header"><h4><?php echo app_lang('who_can_call'); ?></h4></div>
<div class="card-body">
<p class="text-muted"><?php echo app_lang('who_can_call_hint'); ?></p>
<div class="table-responsive"><table class="table table-striped">
<thead><tr><th><?php echo app_lang('team_member'); ?></th><th><?php echo app_lang('role'); ?></th><th><?php echo app_lang('calling_permission'); ?></th></tr></thead>
<tbody>
<?php foreach ($users as $u) { ?>
<tr>
  <td><?php echo $esc(trim($u->first_name . ' ' . $u->last_name)); ?> <small class="text-muted"><?php echo $esc($u->email); ?></small>
  <?php if ($u->is_admin) { ?> <span class="badge bg-primary">Admin</span><?php } ?></td>
  <td><?php echo $esc($u->role_title ?: '-'); ?></td>
  <td>
    <?php if ($u->is_admin) { ?><span class="text-muted"><?php echo app_lang('always_allowed'); ?></span>
    <?php } else { ?>
    <select class="form-control" name="user_permission[<?php echo (int) $u->id; ?>]" style="max-width:260px">
      <option value="inherit"<?php echo $u->sip_permission === 'inherit' ? ' selected' : ''; ?>><?php echo app_lang('permission_from_role'); ?></option>
      <option value="allow"<?php echo $u->sip_permission === 'allow' ? ' selected' : ''; ?>><?php echo app_lang('allow_calling'); ?></option>
      <option value="deny"<?php echo $u->sip_permission === 'deny' ? ' selected' : ''; ?>><?php echo app_lang('deny_calling'); ?></option>
    </select>
    <?php } ?>
  </td>
</tr>
<?php } ?>
</tbody></table></div>
</div>
<div class="card-footer"><button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button></div>
</div>
</form>
</div></div></div>

<script>
(function(){
var btn=document.getElementById('sip-test-btn'),out=document.getElementById('sip-test-result');
function show(text){out.style.display='block';out.textContent=text;}
btn.addEventListener('click',function(){
  btn.disabled=true;show('Testing…');
  var headers={'Content-Type':'application/json'};
  headers['X-CSRF-TOKEN']=(window.AppHelper&&AppHelper.csrfHash)||'';
  fetch(<?php echo json_encode(get_uri('sip_calling_settings/test')); ?>,{method:'POST',headers:headers,credentials:'same-origin',body:'{}'})
    .then(function(r){return r.json();})
    .then(function(r){show(r.message||'No result.');})
    .catch(function(e){show('Test failed: '+e.message);})
    .finally(function(){btn.disabled=false;});
});
document.getElementById('sip-test-browser-btn').addEventListener('click',function(){
  if(window.SipCalling&&SipCalling.isRegistered())show('Browser softphone is registered with the trunk. You can make and receive calls.');
  else show('Browser softphone is NOT registered. Save the trunk first (WebSocket wss:// URL, username, password), then reload this page. If it still fails, the provider may not offer a WebRTC/WSS endpoint for this trunk.');
});
})();
</script>
