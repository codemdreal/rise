<?php
$sip_base = rtrim(get_uri('sip_calling'), '/');
$sip_csrf_name = function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token';
$sip_csrf_hash = function_exists('csrf_hash') ? csrf_hash() : '';
?>
<style>
#sip-fab{position:fixed;right:20px;bottom:86px;z-index:1050;width:56px;height:56px;border-radius:50%;border:0;background:#0f766e;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.28);cursor:grab;display:flex;align-items:center;justify-content:center;touch-action:none;user-select:none;-webkit-user-select:none}
#sip-fab.dragging{cursor:grabbing;opacity:.92}
@media(max-width:767px){#sip-fab{bottom:calc(var(--mobile-bottom-menu-height,64px) + 82px)}}
#sip-fab .dot{position:absolute;top:2px;right:2px;width:13px;height:13px;border-radius:50%;background:#9ca3af;border:2px solid #fff}
#sip-fab.online .dot{background:#22c55e}#sip-fab.ringing .dot{background:#f59e0b}
#sip-panel{position:fixed;right:20px;bottom:154px;z-index:1050;width:320px;max-width:calc(100vw - 32px);background:#fff;color:#111827;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 18px 48px rgba(0,0,0,.30);display:none;overflow:hidden;font-family:inherit}
#sip-panel.open{display:block}
#sip-panel .head{background:#0f766e;color:#fff;padding:12px 16px;display:flex;align-items:center;justify-content:space-between}
#sip-panel .head b{font-size:15px}#sip-status{font-size:12px;opacity:.92}
#sip-panel .body{padding:14px 16px}
#sip-number{width:100%;font-size:22px;letter-spacing:1px;text-align:center;border:1px solid #d1d5db;border-radius:8px;padding:9px 8px;margin-bottom:12px}
.sip-pad{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.sip-pad button{border:1px solid #e5e7eb;background:#f9fafb;border-radius:10px;padding:12px 0;font-size:19px;font-weight:600;cursor:pointer;color:#111827}
.sip-pad button small{display:block;font-size:9px;letter-spacing:2px;color:#6b7280;font-weight:500}
.sip-pad button:hover{background:#ecfdf5}
.sip-actions{display:flex;gap:8px;margin-top:12px}
.sip-actions button{flex:1;border:0;border-radius:10px;padding:12px 0;font-size:15px;font-weight:700;cursor:pointer;color:#fff;display:flex;align-items:center;justify-content:center;gap:7px}
#sip-call-btn{background:#16a34a}#sip-hangup-btn{background:#dc2626;display:none}
#sip-mute-btn{background:#374151;display:none;flex:0 0 52px}
#sip-clear-btn{background:#e5e7eb;color:#111827;flex:0 0 52px}
#sip-timer{text-align:center;font-size:14px;color:#374151;min-height:20px;margin-top:8px}
#sip-incoming{position:fixed;inset:0;z-index:1060;background:rgba(17,24,39,.55);display:none;align-items:center;justify-content:center}
#sip-incoming.open{display:flex}
#sip-incoming .card{background:#fff;border-radius:16px;padding:28px;width:340px;max-width:calc(100vw - 32px);text-align:center;box-shadow:0 24px 64px rgba(0,0,0,.4)}
#sip-incoming .avatar{width:72px;height:72px;border-radius:50%;background:#0f766e;color:#fff;margin:0 auto 14px;display:flex;align-items:center;justify-content:center}
#sip-incoming h4{margin:0 0 4px;font-size:20px;color:#111827}
#sip-incoming p{margin:0 0 20px;color:#6b7280}
#sip-incoming .row{display:flex;gap:12px}
#sip-incoming button{flex:1;border:0;border-radius:12px;padding:14px 0;font-size:16px;font-weight:700;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px}
#sip-answer-btn{background:#16a34a}#sip-reject-btn{background:#dc2626}
#sip-note{position:fixed;inset:0;z-index:1060;background:rgba(17,24,39,.55);display:none;align-items:center;justify-content:center}
#sip-note.open{display:flex}
#sip-note .card{background:#fff;border-radius:16px;padding:24px;width:380px;max-width:calc(100vw - 32px)}
#sip-note textarea{width:100%;border:1px solid #d1d5db;border-radius:8px;padding:10px;min-height:90px}
#sip-note .row{display:flex;gap:10px;margin-top:14px}
#sip-note button{flex:1;border:0;border-radius:10px;padding:11px 0;font-weight:700;cursor:pointer}
#sip-note-save{background:#0f766e;color:#fff}#sip-note-skip{background:#e5e7eb;color:#111827}
#sip-toast{position:fixed;left:50%;bottom:96px;transform:translateX(-50%);z-index:1070;background:#111827;color:#fff;padding:11px 18px;border-radius:10px;font-size:14px;display:none;max-width:90vw;text-align:center}
</style>

<button type="button" id="sip-fab" title="<?php echo app_lang('calling'); ?>" aria-label="<?php echo app_lang('calling'); ?>">
  <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
  <span class="dot"></span>
</button>

<div id="sip-panel" role="dialog" aria-label="<?php echo app_lang('calling'); ?>">
  <div class="head"><b><?php echo app_lang('calling'); ?></b><span id="sip-status">…</span></div>
  <div class="body">
    <input id="sip-number" type="tel" inputmode="tel" placeholder="+8801XXXXXXXXX" autocomplete="off">
    <div class="sip-pad" id="sip-pad"></div>
    <div class="sip-actions">
      <button type="button" id="sip-clear-btn" title="Clear"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 5H9L2 12l7 7h11a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2z"/><line x1="18" y1="9" x2="12" y2="15"/><line x1="12" y1="9" x2="18" y2="15"/></svg></button>
      <button type="button" id="sip-call-btn"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg><?php echo app_lang('call'); ?></button>
      <button type="button" id="sip-mute-btn" title="Mute"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/></svg></button>
      <button type="button" id="sip-hangup-btn"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.68 13.31a16 16 0 0 0 3.41 2.6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7 2 2 0 0 1 1.72 2v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91"/><line x1="23" y1="1" x2="1" y2="23"/></svg><?php echo app_lang('hang_up'); ?></button>
    </div>
    <div id="sip-timer"></div>
  </div>
</div>

<div id="sip-incoming" role="alertdialog" aria-label="<?php echo app_lang('incoming_call'); ?>">
  <div class="card">
    <div class="avatar"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg></div>
    <h4 id="sip-incoming-name"><?php echo app_lang('incoming_call'); ?></h4>
    <p id="sip-incoming-number"></p>
    <div class="row">
      <button type="button" id="sip-reject-btn"><?php echo app_lang('reject'); ?></button>
      <button type="button" id="sip-answer-btn"><?php echo app_lang('answer'); ?></button>
    </div>
  </div>
</div>

<div id="sip-note" role="dialog">
  <div class="card">
    <h4 style="margin:0 0 6px;color:#111827"><?php echo app_lang('call_note'); ?></h4>
    <p style="color:#6b7280;margin:0 0 12px;font-size:13px"><?php echo app_lang('call_note_hint'); ?></p>
    <textarea id="sip-note-text" placeholder="<?php echo app_lang('call_note'); ?>"></textarea>
    <div class="row">
      <button type="button" id="sip-note-skip"><?php echo app_lang('skip'); ?></button>
      <button type="button" id="sip-note-save"><?php echo app_lang('save'); ?></button>
    </div>
  </div>
</div>
<div id="sip-toast"></div>
<audio id="sip-remote-audio" autoplay></audio>

<script src="<?php echo base_url('plugins/SipCalling/assets/JsSIP.min.js?v=3.15.0'); ?>"></script>
<script>
(function(){
"use strict";
var BASE=<?php echo json_encode($sip_base); ?>;
var CSRF_NAME=<?php echo json_encode($sip_csrf_name); ?>, CSRF_HASH=<?php echo json_encode($sip_csrf_hash); ?>;
var $=function(id){return document.getElementById(id);};
var fab=$('sip-fab'),panel=$('sip-panel'),statusEl=$('sip-status'),numEl=$('sip-number'),timerEl=$('sip-timer');
var ua=null,session=null,config=null,logId=null,callStartedAt=null,answeredAt=null,timerInt=null,muted=false;
var pendingContext={name:'',type:'',id:0},direction='outbound',ringCtx=null,ringInt=null;

function toast(msg){var t=$('sip-toast');t.textContent=msg;t.style.display='block';setTimeout(function(){t.style.display='none';},4200);}
function setStatus(s,online){statusEl.textContent=s;fab.classList.toggle('online',!!online);}
function csrfHeaders(){var h={'Content-Type':'application/json'};h['X-CSRF-TOKEN']=(window.AppHelper&&AppHelper.csrfHash)||CSRF_HASH;return h;}
function post(path,data){return fetch(BASE+path,{method:'POST',headers:csrfHeaders(),credentials:'same-origin',body:JSON.stringify(data)}).then(function(r){return r.json();}).catch(function(){return{};});}

/* dial pad */
var keys=[['1',''],['2','ABC'],['3','DEF'],['4','GHI'],['5','JKL'],['6','MNO'],['7','PQRS'],['8','TUV'],['9','WXYZ'],['*',''],['0','+'],['#','']];
var pad=$('sip-pad');
keys.forEach(function(k){
  var b=document.createElement('button');b.type='button';
  b.innerHTML=k[0]+(k[1]?'<small>'+k[1]+'</small>':'<small>&nbsp;</small>');
  var longTimer=null;
  b.addEventListener('pointerdown',function(){
    if(k[0]==='0'){longTimer=setTimeout(function(){press('+');longTimer=null;},550);}
  });
  b.addEventListener('pointerup',function(){
    if(longTimer){clearTimeout(longTimer);longTimer=null;press(k[0]);}
    else if(k[0]!=='0'){press(k[0]);}
  });
  pad.appendChild(b);
});
function press(d){
  if(session&&answeredAt){try{session.sendDTMF(d);}catch(e){} }
  numEl.value+=d;numEl.focus();
}
$('sip-clear-btn').addEventListener('click',function(){numEl.value=numEl.value.slice(0,-1);numEl.focus();});
numEl.addEventListener('keydown',function(e){if(e.key==='Enter')startCall();});
/* draggable fab: drag to move (position remembered), plain click opens dialer, double-click resets */
var FAB_KEY='sip-fab-position-v1',suppressClickUntil=0;
function clampFab(left,top){
  left=Math.max(8,Math.min(left,window.innerWidth-fab.offsetWidth-8));
  top=Math.max(8,Math.min(top,window.innerHeight-fab.offsetHeight-8));
  return{left:left,top:top};
}
function placeFab(left,top){
  var c=clampFab(left,top);
  fab.style.left=c.left+'px';fab.style.top=c.top+'px';fab.style.right='auto';fab.style.bottom='auto';
  return c;
}
function positionPanel(){
  if(!panel.classList.contains('open'))return;
  var r=fab.getBoundingClientRect(),pw=panel.offsetWidth,ph=panel.offsetHeight;
  var left=Math.max(8,Math.min(r.right-pw,window.innerWidth-pw-8));
  var top=r.top-ph-12;
  if(top<8)top=Math.min(r.bottom+12,window.innerHeight-ph-8);
  panel.style.left=left+'px';panel.style.top=Math.max(8,top)+'px';panel.style.right='auto';panel.style.bottom='auto';
}
try{
  var saved=JSON.parse(localStorage.getItem(FAB_KEY)||'null');
  if(saved&&typeof saved.left==='number'&&typeof saved.top==='number')placeFab(saved.left,saved.top);
}catch(e){}
var drag=null;
fab.addEventListener('pointerdown',function(e){
  var r=fab.getBoundingClientRect();
  drag={id:e.pointerId,startX:e.clientX,startY:e.clientY,left:r.left,top:r.top,moved:false};
  try{fab.setPointerCapture(e.pointerId);}catch(err){}
});
fab.addEventListener('pointermove',function(e){
  if(!drag||e.pointerId!==drag.id)return;
  var dx=e.clientX-drag.startX,dy=e.clientY-drag.startY;
  if(!drag.moved&&Math.hypot(dx,dy)<6)return;
  drag.moved=true;fab.classList.add('dragging');
  placeFab(drag.left+dx,drag.top+dy);positionPanel();
  e.preventDefault();
});
function endDrag(e){
  if(!drag||e.pointerId!==drag.id)return;
  var wasDrag=drag.moved;drag=null;fab.classList.remove('dragging');
  if(wasDrag){
    suppressClickUntil=Date.now()+350;
    var r=fab.getBoundingClientRect();
    try{localStorage.setItem(FAB_KEY,JSON.stringify({left:r.left,top:r.top}));}catch(err){}
    positionPanel();
  }
}
fab.addEventListener('pointerup',endDrag);
fab.addEventListener('pointercancel',endDrag);
fab.addEventListener('dblclick',function(){
  try{localStorage.removeItem(FAB_KEY);}catch(e){}
  fab.style.left='';fab.style.top='';fab.style.right='';fab.style.bottom='';
  panel.style.left='';panel.style.top='';panel.style.right='';panel.style.bottom='';
  positionPanel();toast('Call button position reset.');
});
window.addEventListener('resize',function(){
  if(fab.style.left){var r=fab.getBoundingClientRect();placeFab(r.left,r.top);}
  positionPanel();
});
fab.addEventListener('click',function(){
  if(Date.now()<suppressClickUntil)return;
  panel.classList.toggle('open');positionPanel();
  if(panel.classList.contains('open'))numEl.focus();
});

function ring(on){
  fab.classList.toggle('ringing',on);
  if(on&&!ringInt){
    try{
      ringCtx=ringCtx||new (window.AudioContext||window.webkitAudioContext)();
      var beep=function(){var o=ringCtx.createOscillator(),g=ringCtx.createGain();o.frequency.value=880;g.gain.value=0.08;o.connect(g);g.connect(ringCtx.destination);o.start();setTimeout(function(){o.stop();},700);};
      beep();ringInt=setInterval(beep,1600);
    }catch(e){}
  }
  if(!on&&ringInt){clearInterval(ringInt);ringInt=null;}
}

function fmt(sec){var m=Math.floor(sec/60),s=sec%60;return (m<10?'0':'')+m+':'+(s<10?'0':'')+s;}
function startTimer(){
  stopTimer();
  timerInt=setInterval(function(){
    if(answeredAt)timerEl.textContent=fmt(Math.floor((Date.now()-answeredAt)/1000));
  },500);
}
function stopTimer(){if(timerInt){clearInterval(timerInt);timerInt=null;}}

function attachRemoteAudio(sess){
  var pc=sess.connection;if(!pc)return;
  pc.addEventListener('track',function(ev){
    if(ev.streams&&ev.streams[0])$('sip-remote-audio').srcObject=ev.streams[0];
  });
  if(pc.getReceivers){pc.getReceivers().forEach(function(r){if(r.track)$('sip-remote-audio').srcObject=new MediaStream([r.track]);});}
}

function callUi(active){
  $('sip-call-btn').style.display=active?'none':'flex';
  $('sip-hangup-btn').style.display=active?'flex':'none';
  $('sip-mute-btn').style.display=active?'flex':'none';
}

function bindSession(sess,dir,number,name){
  session=sess;direction=dir;callStartedAt=Date.now();answeredAt=null;muted=false;
  callUi(true);panel.classList.add('open');positionPanel();
  post('/log_start',{direction:dir,number:number,contact_name:name||'',context_type:pendingContext.type,context_id:pendingContext.id})
    .then(function(r){logId=r.id||null;});
  sess.on('progress',function(){setStatus('Ringing…',true);});
  sess.on('accepted',function(){answeredAt=Date.now();setStatus('In call',true);startTimer();ring(false);$('sip-incoming').classList.remove('open');});
  sess.on('confirmed',function(){attachRemoteAudio(sess);});
  sess.on('peerconnection',function(){attachRemoteAudio(sess);});
  sess.on('failed',function(e){finishCall(mapFail(e));});
  sess.on('ended',function(){finishCall(answeredAt?'answered':(dir==='inbound'?'missed':'cancelled'));});
}
function mapFail(e){
  var c=(e&&e.cause)||'';
  if(/Busy/i.test(c))return 'busy';
  if(/Rejected/i.test(c))return direction==='inbound'?'rejected':'rejected';
  if(/No Answer|Timeout/i.test(c))return 'no_answer';
  if(/Canceled/i.test(c))return 'cancelled';
  return 'failed';
}
function finishCall(status){
  ring(false);$('sip-incoming').classList.remove('open');
  var dur=answeredAt?Math.floor((Date.now()-answeredAt)/1000):0;
  stopTimer();timerEl.textContent='';
  var id=logId;logId=null;session=null;answeredAt=null;callUi(false);
  setStatus(ua&&ua.isRegistered()?'Registered':'Offline',ua&&ua.isRegistered());
  if(id){
    post('/log_end',{id:id,status:status,duration:dur}).then(function(){
      if(status==='answered'||dur>0)showNote(id);
    });
  }
  pendingContext={name:'',type:'',id:0};
}
function showNote(id){
  $('sip-note-text').value='';$('sip-note').classList.add('open');
  $('sip-note-save').onclick=function(){
    post('/log_note',{id:id,note:$('sip-note-text').value});
    $('sip-note').classList.remove('open');toast('Call note saved.');
  };
  $('sip-note-skip').onclick=function(){$('sip-note').classList.remove('open');};
}

function startCall(){
  var number=numEl.value.replace(/[\s()-]/g,'');
  if(!number){toast('Enter a number first.');numEl.focus();return;}
  if(!ua||!ua.isRegistered()){toast('Softphone is not registered. Check SIP settings (WebSocket URL, username, password).');return;}
  if(session){toast('A call is already in progress.');return;}
  var target='sip:'+number.replace(/^\+/,'')+'@'+config.domain;
  try{
    var sess=ua.call(target,{
      mediaConstraints:{audio:true,video:false},
      pcConfig:{iceServers:config.stun?[{urls:config.stun}]:[]},
      rtcOfferConstraints:{offerToReceiveAudio:true,offerToReceiveVideo:false}
    });
    bindSession(sess,'outbound',number,pendingContext.name);
    setStatus('Calling '+number+'…',true);
  }catch(e){toast('Call failed: '+e.message);}
}
$('sip-call-btn').addEventListener('click',startCall);
$('sip-hangup-btn').addEventListener('click',function(){if(session){try{session.terminate();}catch(e){finishCall('cancelled');}}});
$('sip-mute-btn').addEventListener('click',function(){
  if(!session)return;muted=!muted;
  try{muted?session.mute({audio:true}):session.unmute({audio:true});}catch(e){}
  this.style.background=muted?'#dc2626':'#374151';toast(muted?'Muted':'Unmuted');
});
$('sip-answer-btn').addEventListener('click',function(){
  if(!session)return;ring(false);
  try{session.answer({mediaConstraints:{audio:true,video:false},pcConfig:{iceServers:config&&config.stun?[{urls:config.stun}]:[]}});}
  catch(e){toast('Answer failed: '+e.message);}
  $('sip-incoming').classList.remove('open');
});
$('sip-reject-btn').addEventListener('click',function(){
  if(session){try{session.terminate({status_code:603,reason_phrase:'Decline'});}catch(e){}}
  ring(false);$('sip-incoming').classList.remove('open');
});

function initUa(){
  if(typeof JsSIP==='undefined'){setStatus('Softphone library failed to load',false);return;}
  fetch(BASE+'/config',{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(cfg){
    config=cfg;
    if(cfg.error){setStatus(cfg.error,false);return;}
    if(!cfg.configured){setStatus('SIP trunk not configured yet (Settings > Plugins > SIP Calling)',false);return;}
    var socket=new JsSIP.WebSocketInterface(cfg.websocket_url);
    ua=new JsSIP.UA({
      sockets:[socket],uri:cfg.sip_uri,password:cfg.password,
      authorization_user:cfg.authorization_user,display_name:cfg.display_name||undefined,
      register:true,register_expires:300,session_timers:false
    });
    ua.on('registered',function(){setStatus('Registered',true);});
    ua.on('unregistered',function(){setStatus('Offline',false);});
    ua.on('registrationFailed',function(e){setStatus('Registration failed: '+((e&&e.cause)||'check trunk details'),false);});
    ua.on('disconnected',function(){setStatus('Disconnected',false);});
    ua.on('newRTCSession',function(data){
      var sess=data.session;
      if(data.originator==='remote'){
        if(session){try{sess.terminate({status_code:486,reason_phrase:'Busy Here'});}catch(e){}return;}
        var from=(sess.remote_identity&&sess.remote_identity.uri&&sess.remote_identity.uri.user)||'';
        var name=(sess.remote_identity&&sess.remote_identity.display_name)||'';
        pendingContext={name:name,type:'',id:0};
        $('sip-incoming-name').textContent=name||'Incoming call';
        $('sip-incoming-number').textContent=from;
        $('sip-incoming').classList.add('open');ring(true);
        if(window.Notification&&Notification.permission==='granted'){try{new Notification('Incoming call',{body:(name?name+' ':'')+from});}catch(e){}}
        bindSession(sess,'inbound',from,name);
      }
    });
    ua.start();
    setStatus('Registering…',false);
  }).catch(function(){setStatus('Could not load calling config',false);});
}
initUa();

window.SipCalling={
  open:function(){panel.classList.add('open');positionPanel();numEl.focus();},
  dial:function(number,name,ctxType,ctxId){
    pendingContext={name:name||'',type:ctxType||'',id:ctxId||0};
    numEl.value=number||'';panel.classList.add('open');positionPanel();
    startCall();
  },
  isRegistered:function(){return !!(ua&&ua.isRegistered());}
};
})();
</script>
