<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<div id="pp-item-modal" style="display:none;position:fixed;inset:0;z-index:10002;background:rgba(16,24,40,.55);align-items:center;justify-content:center;padding:16px">
  <div style="background:#fff;border-radius:16px;padding:24px;max-width:560px;width:100%;max-height:92vh;overflow:auto;box-shadow:0 24px 60px rgba(16,24,40,.35)">
    <h5 id="pp-item-modal-title" style="font-weight:700;margin:0 0 4px">Add item</h5>
    <p id="pp-item-modal-note" style="color:#667085;font-size:13px;margin:0 0 16px"></p>
    <?php echo form_open(get_uri('project_pipeline/save_item'),array('id'=>'pp-item-form')); ?>
      <input type="hidden" name="id" id="pp-item-id" value="">
      <input type="hidden" name="project_id" id="pp-item-project" value="">
      <input type="hidden" name="return_to" id="pp-item-return" value="">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div><label style="font-weight:600">Stage</label><select name="stage" id="pp-item-stage" class="form-control">
          <?php foreach($stages as $k=>$label): ?><option value="<?php echo $k; ?>"><?php echo $esc($label); ?></option><?php endforeach; ?></select></div>
        <div><label style="font-weight:600">Version</label><select name="version" id="pp-item-version" class="form-control">
          <option value="">—</option><option value="v1">V1</option><option value="v2">V2</option><option value="later">Later</option></select></div>
      </div>
      <label style="font-weight:600;margin-top:12px">Title</label>
      <input name="title" id="pp-item-title" required class="form-control" placeholder="What needs to be done?">
      <label style="font-weight:600;margin-top:12px">Description</label>
      <textarea name="description" id="pp-item-desc" rows="3" class="form-control"></textarea>
      <div id="pp-supervise-fields">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
          <div><label style="font-weight:600">Assignee <span style="color:#98a2b3;font-weight:500">(project members only)</span></label><select name="assignee_id" id="pp-item-assignee" class="form-control">
            <option value="0">Unassigned</option>
            <?php foreach($staff_list as $u): ?><option value="<?php echo (int)$u->id; ?>"><?php echo $esc(trim($u->first_name.' '.$u->last_name)); ?></option><?php endforeach; ?></select></div>
          <div><label style="font-weight:600">Status</label><select name="status" id="pp-item-status" class="form-control">
            <?php foreach($statuses as $k=>$label): ?><option value="<?php echo $k; ?>"><?php echo $esc($label); ?></option><?php endforeach; ?></select></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
          <div><label style="font-weight:600">Order</label><input type="number" name="sort_order" id="pp-item-order" class="form-control" value="0"></div>
          <div><label style="font-weight:600">Selected</label><div style="padding-top:8px"><label style="font-weight:500"><input type="checkbox" name="selected" id="pp-item-selected" value="1" checked> Include in plan</label></div></div>
        </div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px">
        <button type="button" id="pp-item-cancel" class="btn" style="border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:10px 18px">Cancel</button>
        <button type="submit" class="btn" style="background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 24px">Save item</button>
      </div>
    <?php echo form_close(); ?>
  </div>
</div>
<div id="pp-modal" style="display:none;position:fixed;inset:0;z-index:10003;background:rgba(16,24,40,.55);align-items:center;justify-content:center;padding:16px">
  <div style="background:#fff;border-radius:16px;padding:26px;max-width:400px;width:100%;box-shadow:0 24px 60px rgba(16,24,40,.35)">
    <div id="pp-modal-icon" style="width:44px;height:44px;border-radius:12px;background:#EEF2FF;display:flex;align-items:center;justify-content:center;margin-bottom:14px">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="2" stroke-linecap="round"><path d="M5 12h14"></path><path d="M13 6l6 6-6 6"></path></svg></div>
    <h5 style="font-weight:700;margin:0 0 6px">Are you sure?</h5>
    <p id="pp-modal-text" style="color:#667085;font-size:14px;margin:0 0 18px"></p>
    <div id="pp-modal-name-wrap" style="display:none;margin:0 0 18px">
      <p id="pp-modal-name-hint" style="font-weight:700;color:#101828;font-size:14px;margin:0 0 8px"></p>
      <input id="pp-modal-name" class="form-control" autocomplete="off" placeholder="Type the pipeline name">
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end">
      <button type="button" id="pp-modal-cancel" class="btn" style="border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:9px 18px">Cancel</button>
      <button type="button" id="pp-modal-ok" class="btn" style="background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:9px 18px">Confirm</button>
    </div>
  </div>
</div>
<script>
(function(){
  var pending=null,modal=document.getElementById('pp-modal'),itemModal=document.getElementById('pp-item-modal');
  document.querySelectorAll('.pp-confirm').forEach(function(f){
    f.addEventListener('submit',function(e){e.preventDefault();pending=f;
      document.getElementById('pp-modal-text').textContent=f.getAttribute('data-confirm')||'Continue?';
      var ok=document.getElementById('pp-modal-ok'),label=f.getAttribute('data-ok')||'Confirm';
      ok.textContent=label;
      ok.style.background=(label==='Delete')?'#B42318':'#0000FE';
      var need=f.getAttribute('data-confirm-name'),wrap=document.getElementById('pp-modal-name-wrap'),
          input=document.getElementById('pp-modal-name');
      if(need){
        document.getElementById('pp-modal-name-hint').textContent=need;
        wrap.style.display='block';input.value='';ok.disabled=true;ok.style.opacity='.45';
        input.oninput=function(){var match=input.value.trim()===need.trim();
          ok.disabled=!match;ok.style.opacity=match?'1':'.45';};
        setTimeout(function(){input.focus();},60);
      }else{wrap.style.display='none';ok.disabled=false;ok.style.opacity='1';}
      modal.style.display='flex';});
  });
  document.getElementById('pp-modal-cancel').onclick=function(){modal.style.display='none';pending=null;};
  document.getElementById('pp-modal-ok').onclick=function(){
    if(!pending)return;
    var need=pending.getAttribute('data-confirm-name');
    if(need){
      var typed=document.getElementById('pp-modal-name').value;
      if(typed.trim()!==need.trim())return;
      var hidden=document.createElement('input');
      hidden.type='hidden';hidden.name='confirm_name';hidden.value=typed;
      pending.appendChild(hidden);
    }
    modal.style.display='none';pending.submit();};
  function set(id,v){var e=document.getElementById(id);if(e)e.value=v;}
  function fillAssignees(btn,selectedId){
    var sel=document.getElementById('pp-item-assignee');if(!sel)return;
    var members=[];try{members=JSON.parse(btn.dataset.members||'[]');}catch(e){}
    sel.innerHTML='';
    var none=document.createElement('option');none.value='0';none.textContent='Unassigned';sel.appendChild(none);
    members.forEach(function(m){var o=document.createElement('option');
      o.value=m.id;o.textContent=m.name;sel.appendChild(o);});
    sel.value=String(selectedId||0);
    if(sel.selectedIndex<0)sel.value='0';
  }
  function openItem(level){
    var sup=level==='supervise';
    document.getElementById('pp-supervise-fields').style.display=sup?'block':'none';
    document.getElementById('pp-item-modal-note').textContent=sup
      ?'Supervise access: you can also change assignee, status and selection.'
      :'Edit access: new items start as To Do and are assigned to you. A supervisor can change status and assignee.';
    itemModal.style.display='flex';
    setTimeout(function(){document.getElementById('pp-item-title').focus();},50);
  }
  document.querySelectorAll('.pp-add-item').forEach(function(b){b.onclick=function(){
    document.getElementById('pp-item-form').reset();
    set('pp-item-id','');set('pp-item-project',b.dataset.project);set('pp-item-stage',b.dataset.stage);
    set('pp-item-return',b.dataset.return||'');
    document.getElementById('pp-item-modal-title').textContent='Add item';
    fillAssignees(b,0);
    openItem(b.dataset.level);};});
  document.querySelectorAll('.pp-edit-item').forEach(function(b){b.onclick=function(){
    set('pp-item-id',b.dataset.id);set('pp-item-project',b.dataset.project);set('pp-item-stage',b.dataset.stage);
    set('pp-item-title',b.dataset.title);set('pp-item-desc',b.dataset.desc);set('pp-item-version',b.dataset.version);
    set('pp-item-assignee',b.dataset.assignee);set('pp-item-status',b.dataset.status);set('pp-item-order',b.dataset.order);
    set('pp-item-return',b.dataset.return||'');
    document.getElementById('pp-item-selected').checked=b.dataset.selected==='1';
    document.getElementById('pp-item-modal-title').textContent='Edit item';
    fillAssignees(b,b.dataset.assignee);
    openItem(b.dataset.level);};});
  document.getElementById('pp-item-cancel').onclick=function(){itemModal.style.display='none';};
  itemModal.addEventListener('click',function(e){if(e.target===itemModal)itemModal.style.display='none';});
})();
</script>
