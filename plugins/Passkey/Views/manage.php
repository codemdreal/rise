<?php
$esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$lang=function($k,$f){if(function_exists('app_lang')){$v=app_lang($k);if($v&&$v!=='default_lang.'.$k)return $v;}return $f;};
?>
<!DOCTYPE html><html lang="en"><head><?php echo view('includes/head'); ?></head>
<body class="public-view signin-page"><div class="scrollable-page"><div class="form-signin" style="max-width:640px">
<div class="card bg-white mb15"><div class="card-body p30 rounded-bottom">
<h3 style="margin-top:0"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;flex:none"><circle cx="8" cy="15" r="4"/><path d="m10.9 12.1 8.6-8.6"/><path d="m18 5 2 2"/><path d="m15 8 2 2"/></svg> <?php echo $esc($lang('passkeys','Passkeys')); ?></h3>
<p class="text-muted"><?php echo $esc($lang('passkey_hint','Sign in with your fingerprint, face, or device PIN — no password needed.')); ?></p>
<?php if(!$enabled){?><div class="alert alert-warning">Passkey login is currently disabled by the administrator.</div><?php }?>
<div id="pk-list">
<?php if(!$credentials){?><p class="text-muted" id="pk-empty"><?php echo $esc($lang('no_passkey_yet','No passkey registered yet.')); ?></p><?php }?>
<?php foreach($credentials as $c){?>
<div class="d-flex align-items-center justify-content-between" style="border:1px solid #eaecf0;border-radius:12px;padding:14px 16px;margin-bottom:10px" data-pk-row="<?php echo (int)$c->id;?>">
<div><strong><?php echo $esc($c->name);?></strong><br><small class="text-muted"><?php echo $esc($lang('added_on','Added'));?> <?php echo $esc($c->created_at);?><?php echo $c->last_used_at?' · '.$esc($lang('last_used','Last used')).' '.$esc($c->last_used_at):'';?></small></div>
<div><button class="btn btn-default btn-sm" data-pk-rename="<?php echo (int)$c->id;?>"><?php echo $esc($lang('rename','Rename'));?></button>
<button class="btn btn-danger btn-sm" data-pk-delete="<?php echo (int)$c->id;?>"><?php echo $esc($lang('delete','Delete'));?></button></div></div>
<?php }?>
</div>
<div class="form-group mt20"><label><?php echo $esc($lang('passkey_name','Passkey name'));?></label>
<input id="pk-name" class="form-control" placeholder="MacBook Touch ID" maxlength="120"></div>
<button id="pk-add" class="w-100 btn btn-lg btn-primary" <?php echo $enabled?'':'disabled';?>>+ <?php echo $esc($lang('add_passkey','Add a passkey'));?></button>
<div class="mt20 text-center"><a href="<?php echo $esc(get_uri('dashboard/view'));?>"><?php echo $esc($lang('continue_to_dashboard','Continue to dashboard'));?></a></div>
</div></div><?php echo view('includes/footer'); ?></div></div>
<?php echo view('Passkey\Views\passkey_js'); ?>
<script>
var PK_BASE=<?php echo json_encode(rtrim(get_uri('passkey'),'/'));?>;
document.getElementById('pk-add').addEventListener('click',function(){
  var btn=this;btn.disabled=true;
  PasskeyUI.register(PK_BASE,document.getElementById('pk-name').value.trim()||'Passkey')
   .then(function(r){PasskeyUI.toast(r.message||'Passkey registered.',true);setTimeout(function(){location.reload();},900);})
   .catch(function(e){btn.disabled=false;PasskeyUI.toast(e.name==='NotAllowedError'?'Passkey registration was cancelled.':e.message,false);});
});
document.querySelectorAll('[data-pk-delete]').forEach(function(btn){btn.addEventListener('click',function(){
  PasskeyUI.confirm('Delete this passkey?','You will no longer be able to sign in with it.','Delete').then(function(ok){
    if(!ok)return;
    PasskeyUI.post(PK_BASE+'/delete',{id:parseInt(btn.getAttribute('data-pk-delete'),10)})
     .then(function(){document.querySelector('[data-pk-row="'+btn.getAttribute('data-pk-delete')+'"]').remove();PasskeyUI.toast('Passkey deleted.',true);})
     .catch(function(e){PasskeyUI.toast(e.message,false);});
  });});});
document.querySelectorAll('[data-pk-rename]').forEach(function(btn){btn.addEventListener('click',function(){
  var row=document.querySelector('[data-pk-row="'+btn.getAttribute('data-pk-rename')+'"] strong');
  var input=document.createElement('input');input.className='form-control';input.value=row.textContent;input.maxLength=120;
  row.replaceWith(input);input.focus();
  input.addEventListener('blur',function(){
    PasskeyUI.post(PK_BASE+'/rename',{id:parseInt(btn.getAttribute('data-pk-rename'),10),name:input.value.trim()})
     .then(function(){PasskeyUI.toast('Renamed.',true);setTimeout(function(){location.reload();},600);})
     .catch(function(e){PasskeyUI.toast(e.message,false);});
  });});});
</script></body></html>
