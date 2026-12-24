<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<style>
.bs-wrap{padding:6px 2px 24px;font-family:inherit}
.bs-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px}
.bs-title{display:flex;align-items:center;gap:12px}
.bs-logo{width:40px;height:40px;border-radius:10px;background:#0000FE;display:flex;align-items:center;justify-content:center}
.bs-logo img{width:26px;height:26px;filter:brightness(0) invert(1)}
.bs-title h4{margin:0;font-weight:700;color:#101828}
.bs-title p{margin:2px 0 0;color:#667085;font-size:13px}
.bs-btn{background:#0000FE;color:#fff;border:0;border-radius:9px;padding:10px 18px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px}
.bs-btn:hover{background:#0000cc}
.bs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px}
.bs-card{background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:18px}
.bs-card:hover{border-color:#0000FE}
.bs-card h5{margin:10px 0 4px;font-weight:700;color:#101828}
.bs-card p{margin:0;color:#98a2b3;font-size:12.5px}
.bs-open{display:inline-block;margin-top:14px;background:#EEF0FF;color:#0000FE;font-weight:700;border-radius:8px;padding:8px 16px;text-decoration:none}
.bs-del{float:right;background:none;border:0;color:#b42318;cursor:pointer;padding:4px}
.bs-empty{background:#fff;border:1px dashed #d0d5dd;border-radius:14px;padding:36px;text-align:center;color:#667085}
.bs-modal-bg{position:fixed;inset:0;background:rgba(16,24,40,.55);display:none;align-items:center;justify-content:center;z-index:99998}
.bs-modal-bg.show{display:flex}
.bs-modal{background:#fff;border-radius:16px;padding:26px;width:min(420px,92vw);box-shadow:0 24px 64px rgba(16,24,40,.4)}
.bs-modal h3{margin:0 0 6px;color:#101828}.bs-modal p{color:#475467;margin:0 0 16px}
.bs-modal input{width:100%;height:46px;border:1.5px solid #d0d5dd;border-radius:10px;padding:0 14px;margin-bottom:18px;box-sizing:border-box}
.bs-row{display:flex;gap:10px;justify-content:flex-end}
.bs-ghost{background:#eaecf0;color:#101828;border:0;border-radius:9px;padding:10px 18px;font-weight:700;cursor:pointer}
.bs-danger{background:#b42318;color:#fff;border:0;border-radius:9px;padding:10px 18px;font-weight:700;cursor:pointer}
.bs-toast{position:fixed;left:50%;bottom:28px;transform:translateX(-50%) translateY(20px);background:#101828;color:#fff;padding:13px 20px;border-radius:12px;font-weight:600;opacity:0;pointer-events:none;transition:all .25s;z-index:99999}
.bs-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}.bs-toast.err{background:#b42318}
</style>
<div class="bs-wrap">
<?php if(empty($allowed)): ?>
  <div class="bs-empty">You do not have access to this project's brainstorming boards. Ask an admin to add you as a project member.</div>
<?php else: ?>
  <div class="bs-head">
    <div class="bs-title">
      <span class="bs-logo"><img src="<?php echo base_url('plugins/Brainstorming/assets/digi5-logo.svg'); ?>" alt="DIGI5"></span>
      <div><h4>Brainstorming</h4><p>Live whiteboards for <?php echo $esc($project->title); ?> — draw together, cursors visible, autosaved to the database.</p></div>
    </div>
    <button class="bs-btn" id="bs-new" type="button">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
      New board</button>
  </div>
  <?php if(!$boards): ?>
    <div class="bs-empty">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
      <p style="margin:12px 0 4px;font-weight:700;color:#344054">No boards yet for this project.</p>
      <p style="margin:0">Create the first board and invite your team to brainstorm live.</p>
    </div>
  <?php else: ?>
  <div class="bs-grid">
    <?php foreach($boards as $b): ?>
    <div class="bs-card">
      <button class="bs-del" type="button" data-del="<?php echo (int)$b->id; ?>" title="Delete board" aria-label="Delete board">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M3 9h18M9 21V9"/></svg>
      <h5><?php echo $esc($b->title); ?></h5>
      <p>Updated <?php echo $esc($b->updated_at); ?></p>
      <a class="bs-open" href="<?php echo get_uri('brainstorming/board/'.(int)$b->id); ?>" target="_blank" rel="noopener">Open board</a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<div class="bs-modal-bg" id="bs-modal"><div class="bs-modal">
  <h3 id="bs-modal-title">New board</h3><p id="bs-modal-text">Give this brainstorming board a name.</p>
  <input id="bs-modal-input" type="text" placeholder="e.g. AI Tutor — feature ideas">
  <div class="bs-row"><button class="bs-ghost" id="bs-cancel" type="button">Cancel</button>
  <button class="bs-btn" id="bs-ok" type="button">Create board</button></div>
</div></div>
<div class="bs-toast" id="bs-toast"></div>
<script>
(function(){
  var projectId=<?php echo (int)($project->id??0); ?>;
  var modal=document.getElementById('bs-modal'),input=document.getElementById('bs-modal-input'),
      ok=document.getElementById('bs-ok'),title=document.getElementById('bs-modal-title'),
      text=document.getElementById('bs-modal-text'),toast=document.getElementById('bs-toast'),mode='create',delId=0;
  function showToast(m,err){toast.textContent=m;toast.className='bs-toast show'+(err?' err':'');
    setTimeout(function(){toast.className='bs-toast';},3800);}
  function post(url,data){var fd=new FormData();Object.keys(data).forEach(function(k){fd.append(k,data[k]);});
    var headers={};if(window.AppHelper&&AppHelper.csrfHash)headers['X-CSRF-TOKEN']=AppHelper.csrfHash;
    return fetch(url,{method:'POST',headers:headers,credentials:'same-origin',body:fd})
      .then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.error||'Request failed');return j;});});}
  var newBtn=document.getElementById('bs-new');
  if(newBtn)newBtn.addEventListener('click',function(){mode='create';title.textContent='New board';
    text.textContent='Give this brainstorming board a name.';input.style.display='';input.value='';
    ok.textContent='Create board';ok.className='bs-btn';modal.classList.add('show');input.focus();});
  document.querySelectorAll('[data-del]').forEach(function(btn){btn.addEventListener('click',function(){
    mode='delete';delId=btn.getAttribute('data-del');title.textContent='Delete this board?';
    text.textContent='The board and its drawing will be removed for everyone.';input.style.display='none';
    ok.textContent='Delete';ok.className='bs-danger';modal.classList.add('show');});});
  document.getElementById('bs-cancel').addEventListener('click',function(){modal.classList.remove('show');});
  ok.addEventListener('click',function(){
    if(mode==='create'){post('<?php echo get_uri('brainstorming/create_board'); ?>',
      {project_id:projectId,title:input.value.trim()||'Untitled board'})
      .then(function(r){modal.classList.remove('show');showToast('Board created. Opening it now.');
        window.open(r.url,'_blank');setTimeout(function(){location.reload();},800);})
      .catch(function(e){showToast(e.message,true);});}
    else{post('<?php echo get_uri('brainstorming/delete_board'); ?>',{id:delId})
      .then(function(){modal.classList.remove('show');showToast('Board deleted.');setTimeout(function(){location.reload();},600);})
      .catch(function(e){showToast(e.message,true);});}
  });
})();
</script>
