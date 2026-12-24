<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo $esc($board->title); ?> — Brainstorming | DIGI5</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f8f9fc;color:#101828}
.bs-bar{height:56px;background:#fff;border-bottom:1px solid #eaecf0;display:flex;align-items:center;gap:14px;padding:0 16px}
.bs-logo{width:36px;height:36px;border-radius:9px;background:#0000FE;display:flex;align-items:center;justify-content:center;flex:none}
.bs-logo img{width:23px;height:23px;filter:brightness(0) invert(1)}
.bs-bar h1{font-size:15px;margin:0;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bs-bar small{display:block;color:#667085;font-weight:600;font-size:12px}
.bs-spacer{flex:1}
.bs-pill{font-size:12px;font-weight:700;border-radius:999px;padding:6px 12px;background:#EEF0FF;color:#0000FE;white-space:nowrap}
.bs-pill.off{background:#fef3f2;color:#b42318}.bs-pill.saved{background:#ecfdf3;color:#027a48}
.bs-back{color:#0000FE;font-weight:700;text-decoration:none;font-size:13.5px;white-space:nowrap}
#bs-board{height:calc(100vh - 56px)}
.bs-toast{position:fixed;left:50%;bottom:28px;transform:translateX(-50%) translateY(20px);background:#101828;color:#fff;padding:13px 20px;border-radius:12px;font-weight:600;opacity:0;pointer-events:none;transition:all .25s;z-index:99999}
.bs-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}.bs-toast.err{background:#b42318}
</style></head><body>
<header class="bs-bar">
  <span class="bs-logo"><img src="<?php echo base_url('plugins/Brainstorming/assets/digi5-logo.svg'); ?>" alt="DIGI5"></span>
  <div><h1><?php echo $esc($board->title); ?></h1><small>Brainstorming · <?php echo $esc($project->title??''); ?></small></div>
  <div class="bs-spacer"></div>
  <span class="bs-pill" id="bs-presence">Connecting…</span>
  <span class="bs-pill saved" id="bs-save-state">Saved in database</span>
  <a class="bs-back" href="<?php echo get_uri('projects/view/'.(int)$board->project_id); ?>">Back to project</a>
</header>
<div id="bs-board"></div>
<div class="bs-toast" id="bs-toast"></div>
<script>window.EXCALIDRAW_ASSET_PATH="https://unpkg.com/@excalidraw/excalidraw@0.17.6/dist/";</script>
<script src="https://unpkg.com/react@18.3.1/umd/react.production.min.js"></script>
<script src="https://unpkg.com/react-dom@18.3.1/umd/react-dom.production.min.js"></script>
<script src="https://unpkg.com/@excalidraw/excalidraw@0.17.6/dist/excalidraw.production.min.js"></script>
<script src="<?php echo $esc($collab_url); ?>/socket.io/socket.io.js"></script>
<script>
(function(){
  var boardId=<?php echo (int)$board->id; ?>;
  var userName=<?php echo json_encode($user_name); ?>;
  var token=<?php echo json_encode($token); ?>;
  var collabUrl=<?php echo json_encode($collab_url); ?>;
  var initialElements=<?php echo $elements ?: '[]'; ?>;
  var csrfName=<?php echo json_encode(config('App')->csrf_token_name ?? 'rise_csrf_token'); ?>;
  var csrfHash=<?php echo json_encode(csrf_hash()); ?>;
  var saveState=document.getElementById('bs-save-state'),presence=document.getElementById('bs-presence'),
      toast=document.getElementById('bs-toast');
  function showToast(m,err){toast.textContent=m;toast.className='bs-toast show'+(err?' err':'');
    setTimeout(function(){toast.className='bs-toast';},4000);}
  var api=null,applyingRemote=false,lastSentHash='',saveTimer=null,emitTimer=null,latestElements=initialElements;
  var collaborators=new Map();
  var colors=['#0000FE','#027A48','#B54708','#DB2777','#7C3AED','#0B7285','#B42318','#175CD3'];
  function colorFor(id){var h=0;String(id).split('').forEach(function(c){h=(h*31+c.charCodeAt(0))>>>0;});return colors[h%colors.length];}
  function hashElements(els){return els.length+':'+els.map(function(e){return e.id+':'+e.version;}).join(',');}
  function mergeElements(local,remote){
    var byId={};local.forEach(function(e){byId[e.id]=e;});
    remote.forEach(function(e){var cur=byId[e.id];
      if(!cur||e.version>cur.version||(e.version===cur.version&&e.versionNonce>cur.versionNonce))byId[e.id]=e;});
    return Object.values(byId);
  }
  // ---- autosave to RISE database ----
  function autosave(){
    saveState.textContent='Saving…';saveState.className='bs-pill';
    var fd=new FormData();fd.append('id',boardId);fd.append('content',JSON.stringify(latestElements));
    fd.append(csrfName,csrfHash);
    fetch(<?php echo json_encode(get_uri('brainstorming/save')); ?>,{method:'POST',credentials:'same-origin',
      headers:{'X-CSRF-TOKEN':csrfHash},body:fd})
      .then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.error||'Save failed');return j;});})
      .then(function(j){saveState.textContent='Saved in database · '+j.saved_at;saveState.className='bs-pill saved';})
      .catch(function(e){saveState.textContent='Save failed — retrying';saveState.className='bs-pill off';
        showToast(e.message,true);setTimeout(autosave,4000);});
  }
  function scheduleSave(){clearTimeout(saveTimer);saveTimer=setTimeout(autosave,1500);}
  window.addEventListener('beforeunload',function(){
    try{var fd=new FormData();fd.append('id',boardId);fd.append('content',JSON.stringify(latestElements));
      fd.append(csrfName,csrfHash);
      navigator.sendBeacon(<?php echo json_encode(get_uri('brainstorming/save')); ?>,fd);}catch(e){}
  });
  // ---- live collaboration ----
  var socket=null;
  if(window.io){
    socket=io(collabUrl,{auth:{token:token},transports:['websocket','polling']});
    socket.on('connect',function(){presence.textContent='Live · just you';presence.className='bs-pill';});
    socket.on('disconnect',function(){presence.textContent='Offline — changes still save';presence.className='bs-pill off';});
    socket.on('connect_error',function(){presence.textContent='Live server unreachable — solo mode, still saving';presence.className='bs-pill off';});
    socket.on('presence',function(list){
      var others=list.filter(function(u){return u.socketId!==socket.id;});
      presence.textContent='Live · '+(others.length+1)+' here'+(others.length?': '+others.map(function(u){return u.name;}).join(', '):'');
      presence.className='bs-pill';
      var keep={};others.forEach(function(u){keep[u.socketId]=true;
        var cur=collaborators.get(u.socketId)||{};
        collaborators.set(u.socketId,Object.assign(cur,{username:u.name,
          color:{background:colorFor(u.userId),stroke:colorFor(u.userId)}}));});
      Array.from(collaborators.keys()).forEach(function(k){if(!keep[k])collaborators.delete(k);});
      if(api)api.updateScene({collaborators:new Map(collaborators)});
    });
    socket.on('cursor',function(d){
      var cur=collaborators.get(d.socketId)||{username:d.name,color:{background:colorFor(d.userId),stroke:colorFor(d.userId)}};
      cur.pointer={x:d.x,y:d.y};cur.button=d.button||'up';cur.selectedElementIds=d.selected||{};
      collaborators.set(d.socketId,cur);
      if(api)api.updateScene({collaborators:new Map(collaborators)});
    });
    socket.on('elements',function(d){
      if(!api)return;applyingRemote=true;
      var merged=mergeElements(api.getSceneElements(),d.elements||[]);
      latestElements=merged;lastSentHash=hashElements(merged);
      api.updateScene({elements:merged});
      setTimeout(function(){applyingRemote=false;},50);
      scheduleSave();
    });
  }else{
    presence.textContent='Live server unreachable — solo mode, still saving';presence.className='bs-pill off';
  }
  function emitElements(){
    if(!socket||!socket.connected)return;
    var h=hashElements(latestElements);if(h===lastSentHash)return;lastSentHash=h;
    socket.emit('elements',{elements:latestElements});
  }
  // ---- Excalidraw ----
  var Excalidraw=window.ExcalidrawLib.Excalidraw;
  var App=function(){
    return React.createElement(Excalidraw,{
      initialData:{elements:initialElements,appState:{viewBackgroundColor:'#ffffff'},scrollToContent:true},
      excalidrawAPI:function(a){api=a;},
      onChange:function(elements){
        latestElements=elements;
        if(applyingRemote)return;
        scheduleSave();
        clearTimeout(emitTimer);emitTimer=setTimeout(emitElements,120);
      },
      onPointerUpdate:function(payload){
        if(socket&&socket.connected&&payload&&payload.pointer)
          socket.emit('cursor',{x:payload.pointer.x,y:payload.pointer.y,
            button:payload.button,selected:payload.selectedElementIds||{}});
      },
      UIOptions:{canvasActions:{loadScene:false,saveToActiveFile:false}}
    });
  };
  ReactDOM.createRoot(document.getElementById('bs-board')).render(React.createElement(App));
})();
</script>
</body></html>
