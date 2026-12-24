<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$stageColor=array('idea'=>'#7C3AED','feature'=>'#0000FE','ui'=>'#DB2777','database'=>'#0B7285','frontend'=>'#B54708','backend'=>'#027A48');
$statusColor=array('todo'=>'#667085','in_progress'=>'#0000FE','review'=>'#B54708','done'=>'#027A48'); ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:1180px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700;margin:6px 0 4px">Project Pipeline</h3>
  <p style="color:#667085;margin-bottom:18px">Idea &rarr; Features (pick by version) &rarr; UI Mockup &rarr; Database Design &rarr; Frontend + Backend. Every item has an assignee and a status, so developers and DevOps see who is doing what.</p>
  <?php if(!empty($message)): ?><div id="pp-toast" style="position:fixed;top:22px;right:22px;z-index:10000;background:#101828;color:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 16px 40px rgba(16,24,40,.28);display:flex;gap:10px;align-items:center;max-width:380px">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#32d583" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    <span style="font-size:14px"><?php echo $esc($message); ?></span></div>
  <script>setTimeout(function(){var t=document.getElementById('pp-toast');if(t)t.style.display='none';},4500);</script><?php endif; ?>

  <?php if(!empty($denied)): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:28px;text-align:center;color:#667085">
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#98a2b3" stroke-width="2" stroke-linecap="round"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
    <p style="margin:12px 0 0">You do not have access to Project Pipeline. Ask an admin to grant your role or account access.</p>
  </div>
  <?php else: ?>

  <?php foreach($projects as $p): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:20px 22px;margin-bottom:18px">
    <div style="display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap">
      <div>
        <h4 style="font-weight:700;margin:0"><span style="display:inline-block;width:11px;height:11px;border-radius:3px;background:<?php echo $esc($p->color); ?>;margin-right:8px"></span><?php echo $esc($p->name); ?>
        <?php if($p->visibility==='restricted'): ?><span style="font-size:11px;font-weight:700;color:#B54708;background:#FFFAEB;border:1px solid #FEDF89;border-radius:999px;padding:2px 9px;margin-left:6px">Restricted</span><?php endif; ?></h4>
        <p style="color:#667085;font-size:13px;margin:6px 0 0;max-width:760px"><?php echo $esc($p->description); ?></p>
        <?php if(!empty($p->linked_project_id)): ?><p style="margin:8px 0 0"><a href="<?php echo get_uri('projects/view/'.(int)$p->linked_project_id); ?>" style="display:inline-flex;gap:6px;align-items:center;font-size:12px;font-weight:700;color:#0000FE;background:#EEF2FF;border:1px solid #C7D2FE;border-radius:999px;padding:4px 12px;text-decoration:none"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="2.4" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>RISE Project: <?php echo $esc($p->linked_title?:('#'.(int)$p->linked_project_id)); ?></a></p><?php endif; ?>
      </div>
      <div style="text-align:right;min-width:150px">
        <div style="font-weight:700"><?php echo (int)$p->done; ?> / <?php echo (int)$p->total; ?> done</div>
        <div style="height:8px;background:#eaecf0;border-radius:999px;margin-top:7px;overflow:hidden"><div style="height:100%;width:<?php echo (int)$p->progress; ?>%;background:<?php echo $esc($p->color); ?>"></div></div>
      </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin:16px 0 4px">
      <?php foreach($stages as $k=>$label): ?>
      <span style="font-size:12px;font-weight:700;color:#fff;background:<?php echo $stageColor[$k]; ?>;border-radius:999px;padding:5px 12px"><?php echo $esc($label); ?> · <?php echo count($p->by_stage[$k]); ?></span>
      <?php endforeach; ?>
    </div>

    <?php foreach($stages as $k=>$label): if(!$p->by_stage[$k])continue; ?>
    <h6 style="font-weight:700;margin:18px 0 6px;color:<?php echo $stageColor[$k]; ?>"><?php echo $esc($label); ?></h6>
    <?php foreach($p->by_stage[$k] as $it): ?>
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;border-bottom:1px solid #f2f4f7;padding:9px 0;<?php echo $it->selected?'':'opacity:.45'; ?>">
        <div>
          <strong style="font-size:14px"><?php echo $esc($it->title); ?></strong>
          <?php if($it->version): ?><span style="font-size:11px;font-weight:700;color:#0000FE;background:#EEF2FF;border-radius:999px;padding:2px 8px;margin-left:6px"><?php echo $esc(strtoupper($it->version)); ?></span><?php endif; ?>
          <?php if(!$it->selected): ?><span style="font-size:11px;font-weight:700;color:#667085;background:#F2F4F7;border-radius:999px;padding:2px 8px">Not selected</span><?php endif; ?>
          <div style="color:#667085;font-size:12.5px;margin-top:2px"><?php echo $esc($it->description); ?></div>
          <div style="color:#98a2b3;font-size:12px;margin-top:3px">Assignee: <?php echo $it->assignee_id&&isset($staff[(int)$it->assignee_id])?$esc($staff[(int)$it->assignee_id]):'Unassigned'; ?></div>
        </div>
        <div style="display:flex;gap:7px;align-items:center;flex-shrink:0">
          <span style="font-size:11.5px;font-weight:700;color:#fff;background:<?php echo $statusColor[$it->status]??'#667085'; ?>;border-radius:999px;padding:4px 11px"><?php echo $esc($statuses[$it->status]??$it->status); ?></span>
          <button type="button" class="btn btn-sm pp-edit-item" style="border:1px solid #d0d5dd;background:#fff;border-radius:6px"
            data-id="<?php echo (int)$it->id; ?>" data-project="<?php echo (int)$p->id; ?>" data-stage="<?php echo $esc($it->stage); ?>"
            data-title="<?php echo $esc($it->title); ?>" data-desc="<?php echo $esc($it->description); ?>" data-version="<?php echo $esc($it->version); ?>"
            data-selected="<?php echo (int)$it->selected; ?>" data-assignee="<?php echo (int)$it->assignee_id; ?>"
            data-status="<?php echo $esc($it->status); ?>" data-order="<?php echo (int)$it->sort_order; ?>">Edit</button>
          <?php if($is_admin): echo form_open(get_uri('project_pipeline/delete_item'),array('class'=>'pp-confirm','data-confirm'=>'Delete this item?')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$it->id; ?>">
            <button type="submit" class="btn btn-sm" style="border:1px solid #fecdca;background:#fff;color:#b42318;border-radius:6px">Delete</button>
          <?php echo form_close(); endif; ?>
        </div>
      </div>
    <?php endforeach; endforeach; ?>
  </div>
  <?php endforeach; ?>
  <?php if(!$projects): ?><p style="color:#667085">No projects are visible to you yet.</p><?php endif; ?>

  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:20px 22px;margin-bottom:18px">
    <h5 style="font-weight:700;margin-top:0">Add / edit item</h5>
    <?php echo form_open(get_uri('project_pipeline/save_item'),array('id'=>'pp-item-form')); ?>
      <input type="hidden" name="id" id="pp-item-id" value="">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px">
        <div><label style="font-weight:600">Project</label><select name="project_id" id="pp-item-project" required class="form-control">
          <?php foreach($projects as $p): ?><option value="<?php echo (int)$p->id; ?>"><?php echo $esc($p->name); ?></option><?php endforeach; ?></select></div>
        <div><label style="font-weight:600">Stage</label><select name="stage" id="pp-item-stage" class="form-control">
          <?php foreach($stages as $k=>$label): ?><option value="<?php echo $k; ?>"><?php echo $esc($label); ?></option><?php endforeach; ?></select></div>
        <div><label style="font-weight:600">Title</label><input name="title" id="pp-item-title" required class="form-control"></div>
        <div><label style="font-weight:600">Version</label><select name="version" id="pp-item-version" class="form-control">
          <option value="">—</option><option value="v1">V1</option><option value="v2">V2</option><option value="later">Later</option></select></div>
        <div><label style="font-weight:600">Assignee</label><select name="assignee_id" id="pp-item-assignee" class="form-control">
          <option value="0">Unassigned</option>
          <?php foreach($staff_list as $u): ?><option value="<?php echo (int)$u->id; ?>"><?php echo $esc(trim($u->first_name.' '.$u->last_name)); ?></option><?php endforeach; ?></select></div>
        <div><label style="font-weight:600">Status</label><select name="status" id="pp-item-status" class="form-control">
          <?php foreach($statuses as $k=>$label): ?><option value="<?php echo $k; ?>"><?php echo $esc($label); ?></option><?php endforeach; ?></select></div>
        <div><label style="font-weight:600">Order</label><input type="number" name="sort_order" id="pp-item-order" class="form-control" value="0"></div>
        <div><label style="font-weight:600">Selected</label><div style="padding-top:8px"><label style="font-weight:500"><input type="checkbox" name="selected" id="pp-item-selected" value="1" checked> Include in plan</label></div></div>
      </div>
      <label style="font-weight:600;margin-top:12px">Description</label>
      <textarea name="description" id="pp-item-desc" rows="2" class="form-control"></textarea>
      <button type="submit" class="btn" style="margin-top:14px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save item</button>
      <button type="button" id="pp-item-reset" class="btn" style="margin-top:14px;border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:10px 18px">Clear</button>
    <?php echo form_close(); ?>
  </div>

  <?php if($is_admin): ?>
  <div style="background:#101828;border-radius:14px;padding:20px 22px;margin-bottom:18px;color:#fff">
    <h5 style="font-weight:700;margin-top:0;color:#fff">Admin — plugin permissions</h5>
    <p style="color:#D0D5DD;font-size:13px">Control who can see and access Project Pipeline. Admins always have access. In restricted mode only the ticked roles and people can open the plugin; everyone else sees an access message and no menu entry data.</p>
    <?php echo form_open(get_uri('project_pipeline/save_permissions')); ?>
      <label style="font-weight:600">Access mode</label>
      <select name="access_mode" class="form-control" style="max-width:340px">
        <option value="all_staff" <?php echo $access_mode==='all_staff'?'selected':''; ?>>All team members</option>
        <option value="restricted" <?php echo $access_mode==='restricted'?'selected':''; ?>>Restricted — only selected roles / people</option>
      </select>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:16px">
        <div><label style="font-weight:600">Roles with access</label>
          <?php foreach($roles as $r): ?><div><label style="font-weight:500;color:#EAECF0"><input type="checkbox" name="role_ids[]" value="<?php echo (int)$r->id; ?>" <?php echo in_array((int)$r->id,$plugin_grants['role'])?'checked':''; ?>> <?php echo $esc($r->title); ?></label></div><?php endforeach; ?>
          <?php if(!$roles): ?><div style="color:#98A2B3;font-size:13px">No roles found.</div><?php endif; ?></div>
        <div><label style="font-weight:600">People with access</label>
          <?php foreach($staff_list as $u): ?><div><label style="font-weight:500;color:#EAECF0"><input type="checkbox" name="user_ids[]" value="<?php echo (int)$u->id; ?>" <?php echo in_array((int)$u->id,$plugin_grants['user'])?'checked':''; ?>> <?php echo $esc(trim($u->first_name.' '.$u->last_name)); ?></label></div><?php endforeach; ?></div>
      </div>
      <button type="submit" class="btn" style="margin-top:16px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save permissions</button>
    <?php echo form_close(); ?>
  </div>

  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:20px 22px">
    <h5 style="font-weight:700;margin-top:0">Admin — projects &amp; project visibility</h5>
    <p style="color:#667085;font-size:13px">A restricted project is visible only to admins plus the ticked roles and people, even if they can open the plugin.</p>
    <?php echo form_open(get_uri('project_pipeline/save_project'),array('id'=>'pp-project-form')); ?>
      <input type="hidden" name="id" id="pp-project-id" value="">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div><label style="font-weight:600">Name</label><input name="name" id="pp-project-name" required class="form-control"></div>
        <div><label style="font-weight:600">Colour</label><input name="color" id="pp-project-color" class="form-control" value="#0000FE"></div>
        <div><label style="font-weight:600">Linked RISE project</label><select name="linked_project_id" id="pp-project-linked" class="form-control">
          <option value="0">Not linked</option>
          <?php foreach($rise_projects as $rp): ?><option value="<?php echo (int)$rp->id; ?>"><?php echo $esc($rp->title); ?> (#<?php echo (int)$rp->id; ?>)</option><?php endforeach; ?></select>
          <div style="color:#98a2b3;font-size:12px;margin-top:4px">Shows this pipeline as a tab inside that project page.</div></div>
        <div><label style="font-weight:600">Visibility</label><select name="visibility" id="pp-project-visibility" class="form-control">
          <option value="inherit">Everyone with plugin access</option>
          <option value="restricted">Restricted — selected roles / people</option></select></div>
      </div>
      <label style="font-weight:600;margin-top:12px">Description</label>
      <textarea name="description" id="pp-project-desc" rows="2" class="form-control"></textarea>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:14px">
        <div><label style="font-weight:600">Roles (restricted only)</label>
          <?php foreach($roles as $r): ?><div><label style="font-weight:500"><input type="checkbox" class="pp-proj-role" name="role_ids[]" value="<?php echo (int)$r->id; ?>"> <?php echo $esc($r->title); ?></label></div><?php endforeach; ?></div>
        <div><label style="font-weight:600">People (restricted only)</label>
          <?php foreach($staff_list as $u): ?><div><label style="font-weight:500"><input type="checkbox" class="pp-proj-user" name="user_ids[]" value="<?php echo (int)$u->id; ?>"> <?php echo $esc(trim($u->first_name.' '.$u->last_name)); ?></label></div><?php endforeach; ?></div>
      </div>
      <button type="submit" class="btn" style="margin-top:14px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save project</button>
      <button type="button" id="pp-project-reset" class="btn" style="margin-top:14px;border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:10px 18px">Clear</button>
    <?php echo form_close(); ?>
    <?php foreach($projects as $p): ?>
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;border-bottom:1px solid #f2f4f7;padding:9px 0">
        <strong style="font-size:14px"><?php echo $esc($p->name); ?><?php if(!empty($p->linked_project_id)): ?> <span style="font-size:11px;font-weight:700;color:#0000FE;background:#EEF2FF;border-radius:999px;padding:2px 9px">Linked: <?php echo $esc($p->linked_title?:('#'.(int)$p->linked_project_id)); ?></span><?php endif; ?></strong>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn btn-sm pp-edit-project" style="border:1px solid #d0d5dd;background:#fff;border-radius:6px"
            data-id="<?php echo (int)$p->id; ?>" data-name="<?php echo $esc($p->name); ?>" data-desc="<?php echo $esc($p->description); ?>"
            data-color="<?php echo $esc($p->color); ?>" data-linked="<?php echo (int)($p->linked_project_id??0); ?>" data-visibility="<?php echo $esc($p->visibility); ?>"
            data-roles="<?php echo $esc(implode(',',$grants[(int)$p->id]['role'])); ?>" data-users="<?php echo $esc(implode(',',$grants[(int)$p->id]['user'])); ?>">Edit / permissions</button>
          <?php echo form_open(get_uri('project_pipeline/delete_project'),array('class'=>'pp-confirm','data-confirm'=>'Delete this project and all its items?')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$p->id; ?>">
            <button type="submit" class="btn btn-sm" style="border:1px solid #fecdca;background:#fff;color:#b42318;border-radius:6px">Delete</button>
          <?php echo form_close(); ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
</div>
<div id="pp-modal" style="display:none;position:fixed;inset:0;z-index:10001;background:rgba(16,24,40,.55);align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:26px;max-width:380px;width:92%;box-shadow:0 24px 60px rgba(16,24,40,.35)">
    <div style="width:44px;height:44px;border-radius:12px;background:#FEF3F2;display:flex;align-items:center;justify-content:center;margin-bottom:14px">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2" stroke-linecap="round"><path d="M12 9v4"></path><path d="M12 17h.01"></path><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg></div>
    <h5 style="font-weight:700;margin:0 0 6px">Are you sure?</h5>
    <p id="pp-modal-text" style="color:#667085;font-size:14px;margin:0 0 18px"></p>
    <div style="display:flex;gap:10px;justify-content:flex-end">
      <button type="button" id="pp-modal-cancel" class="btn" style="border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:9px 18px">Cancel</button>
      <button type="button" id="pp-modal-ok" class="btn" style="background:#B42318;color:#fff;font-weight:600;border-radius:8px;padding:9px 18px">Delete</button>
    </div>
  </div>
</div>
<script>
(function(){
  var pending=null,modal=document.getElementById('pp-modal');
  document.querySelectorAll('.pp-confirm').forEach(function(f){
    f.addEventListener('submit',function(e){e.preventDefault();pending=f;
      document.getElementById('pp-modal-text').textContent=f.getAttribute('data-confirm')||'Delete this?';
      modal.style.display='flex';});
  });
  document.getElementById('pp-modal-cancel').onclick=function(){modal.style.display='none';pending=null;};
  document.getElementById('pp-modal-ok').onclick=function(){modal.style.display='none';if(pending)pending.submit();};
  function set(id,v){var e=document.getElementById(id);if(e)e.value=v;}
  document.querySelectorAll('.pp-edit-item').forEach(function(b){b.onclick=function(){
    set('pp-item-id',b.dataset.id);set('pp-item-project',b.dataset.project);set('pp-item-stage',b.dataset.stage);
    set('pp-item-title',b.dataset.title);set('pp-item-desc',b.dataset.desc);set('pp-item-version',b.dataset.version);
    set('pp-item-assignee',b.dataset.assignee);set('pp-item-status',b.dataset.status);set('pp-item-order',b.dataset.order);
    document.getElementById('pp-item-selected').checked=b.dataset.selected==='1';
    document.getElementById('pp-item-form').scrollIntoView({behavior:'smooth'});};});
  var r=document.getElementById('pp-item-reset');if(r)r.onclick=function(){document.getElementById('pp-item-form').reset();set('pp-item-id','');};
  document.querySelectorAll('.pp-edit-project').forEach(function(b){b.onclick=function(){
    set('pp-project-id',b.dataset.id);set('pp-project-name',b.dataset.name);set('pp-project-desc',b.dataset.desc);
    set('pp-project-color',b.dataset.color);set('pp-project-visibility',b.dataset.visibility);set('pp-project-linked',b.dataset.linked||'0');
    var roles=(b.dataset.roles||'').split(','),users=(b.dataset.users||'').split(',');
    document.querySelectorAll('.pp-proj-role').forEach(function(c){c.checked=roles.indexOf(c.value)>-1;});
    document.querySelectorAll('.pp-proj-user').forEach(function(c){c.checked=users.indexOf(c.value)>-1;});
    document.getElementById('pp-project-form').scrollIntoView({behavior:'smooth'});};});
  var pr=document.getElementById('pp-project-reset');if(pr)pr.onclick=function(){document.getElementById('pp-project-form').reset();set('pp-project-id','');};
})();
</script>
