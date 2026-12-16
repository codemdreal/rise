<?php /* Shared WebAuthn browser helper + custom popup (no browser alert/confirm). */ ?>
<style>
.pk-toast{position:fixed;left:50%;bottom:28px;transform:translateX(-50%) translateY(20px);background:#101828;color:#fff;padding:14px 20px;border-radius:12px;font-size:15px;font-weight:600;box-shadow:0 12px 32px rgba(16,24,40,.35);opacity:0;pointer-events:none;transition:all .25s;z-index:99999;max-width:90vw;text-align:center}
.pk-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.pk-toast.err{background:#b42318}.pk-toast.ok{background:#067647}
.pk-modal-bg{position:fixed;inset:0;background:rgba(16,24,40,.55);display:none;align-items:center;justify-content:center;z-index:99998}
.pk-modal-bg.show{display:flex}
.pk-modal{background:#fff;border-radius:16px;padding:28px;width:min(420px,92vw);box-shadow:0 24px 64px rgba(16,24,40,.4)}
.pk-modal h3{margin:0 0 8px;font-size:20px}.pk-modal p{color:#475467;margin:0 0 20px}
.pk-modal .row{display:flex;gap:10px;justify-content:flex-end}
.pk-btn{border:0;border-radius:10px;padding:11px 18px;font-weight:700;cursor:pointer}
.pk-btn.primary{background:#6941c6;color:#fff}.pk-btn.danger{background:#b42318;color:#fff}.pk-btn.ghost{background:#eaecf0;color:#101828}
</style>
<script>
(function(){
function b64uToBuf(s){s=s.replace(/-/g,'+').replace(/_/g,'/');while(s.length%4)s+='=';var bin=atob(s),buf=new Uint8Array(bin.length);for(var i=0;i<bin.length;i++)buf[i]=bin.charCodeAt(i);return buf.buffer;}
function bufToB64u(buf){var bin='',bytes=new Uint8Array(buf);for(var i=0;i<bytes.length;i++)bin+=String.fromCharCode(bytes[i]);return btoa(bin).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');}
function bufToB64(buf){var bin='',bytes=new Uint8Array(buf);for(var i=0;i<bytes.length;i++)bin+=String.fromCharCode(bytes[i]);return btoa(bin);}
window.PasskeyUI={
 toast:function(msg,ok){var t=document.querySelector('.pk-toast');if(!t){t=document.createElement('div');t.className='pk-toast';document.body.appendChild(t);}t.textContent=msg;t.className='pk-toast show '+(ok?'ok':'err');setTimeout(function(){t.classList.remove('show');},4200);},
 confirm:function(title,text,okLabel){return new Promise(function(resolve){
   var bg=document.createElement('div');bg.className='pk-modal-bg show';
   bg.innerHTML='<div class="pk-modal"><h3></h3><p></p><div class="row"><button class="pk-btn ghost" data-x="0">Cancel</button><button class="pk-btn danger" data-x="1"></button></div></div>';
   bg.querySelector('h3').textContent=title;bg.querySelector('p').textContent=text;bg.querySelector('[data-x="1"]').textContent=okLabel||'Delete';
   bg.addEventListener('click',function(e){var v=e.target.getAttribute('data-x');if(v!==null){bg.remove();resolve(v==='1');}});
   document.body.appendChild(bg);});},
 post:function(url,data){
   var headers={'Content-Type':'application/json'};
   if(window.AppHelper&&AppHelper.csrfHash)headers['X-CSRF-TOKEN']=AppHelper.csrfHash;
   return fetch(url,{method:'POST',headers:headers,credentials:'same-origin',body:JSON.stringify(data||{})}).then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.error||'Request failed');return j;});});},
 register:function(base,name){
   if(!window.PublicKeyCredential)return Promise.reject(new Error('Passkeys are not supported in this browser.'));
   return this.post(base+'/register_options',{}).then(function(opts){
     var pk=opts.publicKey;pk.challenge=b64uToBuf(pk.challenge);pk.user.id=b64uToBuf(pk.user.id);
     (pk.excludeCredentials||[]).forEach(function(c){c.id=b64uToBuf(c.id);});
     return navigator.credentials.create({publicKey:pk});
   }).then(function(cred){
     return PasskeyUI.post(base+'/register_verify',{name:name||'Passkey',
       attestationObject:bufToB64u(cred.response.attestationObject),
       clientDataJSON:bufToB64(cred.response.clientDataJSON),
       transports:(cred.response.getTransports?cred.response.getTransports():[])});
   });},
 login:function(base,redirect){
   if(!window.PublicKeyCredential)return Promise.reject(new Error('Passkeys are not supported in this browser.'));
   return this.post(base+'/login_options',{}).then(function(opts){
     var pk=opts.publicKey;pk.challenge=b64uToBuf(pk.challenge);
     return navigator.credentials.get({publicKey:pk});
   }).then(function(cred){
     return PasskeyUI.post(base+'/login_verify',{id:cred.id,redirect:redirect||'',
       authenticatorData:bufToB64u(cred.response.authenticatorData),
       clientDataJSON:bufToB64(cred.response.clientDataJSON),
       signature:bufToB64u(cred.response.signature)});
   });}
};
})();
</script>
