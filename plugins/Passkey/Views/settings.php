<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};$csrf=function_exists('csrf_field')?csrf_field():'';?>
<div id="page-content" class="page-wrapper clearfix"><div class="row">
<div class="col-sm-3 col-lg-2"><?php $tab_view['active_tab']="passkey";echo view("settings/tabs",$tab_view);?></div>
<div class="col-sm-9 col-lg-10">
<?php if(!empty($message)){?><div class="alert alert-success" role="alert"><?php echo $esc($message);?></div><?php }?>
<form method="post" action="<?php echo $esc(get_uri('passkey_settings/save'));?>" class="general-form dashed-row" role="form"><?php echo $csrf;?>
<div class="card"><div class="card-header"><h4><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;flex:none"><circle cx="8" cy="15" r="4"/><path d="m10.9 12.1 8.6-8.6"/><path d="m18 5 2 2"/><path d="m15 8 2 2"/></svg> Passkey (WebAuthn)</h4></div><div class="card-body">
<div class="form-group"><div class="row"><label for="enabled" class="col-md-2">Enable passkey login</label>
<div class="col-md-10"><input type="checkbox" class="form-check-input ml15" id="enabled" name="enabled" value="1" <?php echo $enabled?'checked':'';?>>
<small class="text-muted d-block mt5">Users register a passkey from My preferences → Passkeys, then sign in with fingerprint / face / device PIN. Relying party: <strong><?php echo $esc($rp_id);?></strong> · Registered passkeys: <strong><?php echo (int)$count;?></strong></small></div></div></div>
<div class="form-group"><div class="row"><label for="require_uv" class="col-md-2">Require user verification</label>
<div class="col-md-10"><input type="checkbox" class="form-check-input ml15" id="require_uv" name="require_uv" value="1" <?php echo $require_uv?'checked':'';?>>
<small class="text-muted d-block mt5">Require biometric/PIN verification (not just device presence) for registration and login.</small></div></div></div>
</div><div class="card-footer"><button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save');?></button></div></div>
</form></div></div></div>
