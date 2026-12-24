<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$riseId=(int)($rise_project->id??0);
$returnTo='tab:'.$riseId;
$roleRows=array();foreach($roles??array() as $r)$roleRows[(int)$r->id]=$r->title;
$userRows=array();foreach($staff_list??array() as $u)$userRows[(int)$u->id]=trim($u->first_name.' '.$u->last_name).(!empty($u->is_admin)?' (admin)':'');
$levelBadge=array('view'=>array('View only','#475467','#F2F4F7'),'edit'=>array('Edit','#0000FE','#EEF2FF'),
  'supervise'=>array('Supervise','#027A48','#ECFDF3'),'none'=>array('No access','#B42318','#FEF3F2'));
$stageColor=array('idea'=>'#7C3AED','feature'=>'#0000FE','ui'=>'#DB2777','database'=>'#0B7285','frontend'=>'#B54708','backend'=>'#027A48');
$selected=null;foreach($pipelines as $p)if((int)$p->id===(int)$selected_id)$selected=$p;
?>
<style>
.pp-wrap{padding:6px 2px 24px}
.pp-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px}
.pp-title{display:flex;align-items:center;gap:12px}
.pp-logo{width:40px;height:40px;border-radius:10px;background:#0000FE;display:flex;align-items:center;justify-content:center}
.pp-title h4{margin:0;font-weight:700;color:#101828}
.pp-title p{margin:2px 0 0;color:#667085;font-size:13px}
.pp-btn{background:#0000FE;color:#fff;border:0;border-radius:9px;padding:10px 18px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px}
.pp-btn:hover{background:#0000cc}
.pp-ghost{background:#fff;color:#101828;border:1px solid #d0d5dd;border-radius:9px;padding:9px 16px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.pp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:14px}
.pp-card{background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:18px}
.pp-card:hover{border-color:#0000FE}
.pp-card h5{margin:0 0 4px;font-weight:700;color:#101828}
.pp-card .pp-desc{margin:0;color:#667085;font-size:13px;min-height:18px}
.pp-chip{display:inline-block;font-size:11px;font-weight:700;border-radius:999px;padding:2px 9px;margin:0 4px 5px 0}
.pp-empty{background:#fff;border:1px dashed #d0d5dd;border-radius:14px;padding:36px;text-align:center;color:#667085}
.pp-modal-bg{position:fixed;inset:0;background:rgba(16,24,40,.55);display:none;align-items:center;justify-content:center;z-index:10001;padding:16px}
.pp-modal-bg.show{display:flex}
.pp-modal{background:#fff;border-radius:16px;padding:26px;width:min(560px,94vw);max-height:92vh;overflow:auto;box-shadow:0 24px 64px rgba(16,24,40,.4)}
.pp-modal.pp-wide{width:min(760px,96vw)}
.pp-modal h3{margin:0 0 6px;color:#101828}.pp-modal .pp-sub{color:#475467;margin:0 0 16px;font-size:13.5px}
.pp-modal label{font-weight:600;display:block;margin:12px 0 5px}
.pp-row{display:flex;gap:10px;justify-content:flex-end;margin-top:20px;flex-wrap:wrap}
.pp-toast{position:fixed;top:22px;right:22px;z-index:10004;background:#101828;color:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 16px 40px rgba(16,24,40,.28);display:flex;gap:10px;align-items:center;max-width:420px}
.pp-perm-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px;margin-top:8px}
.pp-legend{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}
.pp-legend span{font-size:12px;font-weight:700;border-radius:999px;padding:6px 13px}
</style>
<div class="pp-wrap">
<?php if(!empty($message)): ?><div class="pp-toast" id="pp-toast">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#32d583" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
  <span style="font-size:14px"><?php echo $esc($message); ?></span></div>
<script>setTimeout(function(){var t=document.getElementById('pp-toast');if(t)t.style.display='none';},5000);</script><?php endif; ?>

<?php if(empty($rise_project)): ?>
  <div class="pp-empty">Project not found.</div>
<?php else: ?>
  <div class="pp-head">
    <div class="pp-title">
      <span class="pp-logo"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg></span>
      <div><h4>Project Pipeline</h4>
      <p>Pipelines for <?php echo $esc($rise_project->title); ?> — Idea, Features, UI, Database, Frontend, Backend.</p></div>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap">
      <?php if($is_admin): ?>
      <button class="pp-ghost pp-open-permissions" type="button" data-pipeline="0">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
        Plugin permissions</button>
      <?php endif; ?>
      <?php if($can_create): ?>
      <button class="pp-btn" id="pp-new-pipeline" type="button">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        New Pipeline</button>
      <?php endif; ?>
    </div>
  </div>

  <div id="pp-list"<?php echo $selected?' style="display:none"':''; ?>>
  <?php if(!$pipelines): ?>
    <div class="pp-empty">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>
      <?php if($plugin_level==='none'): ?>
      <p style="margin:12px 0 4px;font-weight:700;color:#344054">You do not have pipeline permission for this project.</p>
      <p style="margin:0">Ask an admin to give you View, Edit or Supervise permission.</p>
      <?php else: ?>
      <p style="margin:12px 0 4px;font-weight:700;color:#344054">No pipelines yet for this project.</p>
      <p style="margin:0"><?php echo $can_create?'Create the first pipeline for this project — add ideas, pick features, then build UI, database, frontend and backend.':'Ask someone with Edit permission to create the first pipeline.'; ?></p>
      <?php endif; ?>
    </div>
  <?php else: ?>
  <div class="pp-grid">
    <?php foreach($pipelines as $p): $lv=$p->my_level??'none'; ?>
    <div class="pp-card">
      <h5><span style="display:inline-block;width:11px;height:11px;border-radius:3px;background:<?php echo $esc($p->color); ?>;margin-right:8px"></span><?php echo $esc($p->name); ?></h5>
      <p class="pp-desc"><?php echo $esc($p->description); ?></p>
      <div style="margin-top:10px">
        <?php foreach($stages as $k=>$label): ?>
        <span class="pp-chip" style="color:<?php echo $stageColor[$k]; ?>;background:#F9FAFB;border:1px solid #eaecf0"><?php echo $esc($label); ?> · <?php echo count($p->by_stage[$k]); ?></span>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px">
        <span style="font-size:12.5px;font-weight:700;color:#344054"><?php echo (int)$p->done; ?> / <?php echo (int)$p->total; ?> complete</span>
        <span style="font-size:11px;font-weight:700;color:<?php echo $levelBadge[$lv][1]; ?>;background:<?php echo $levelBadge[$lv][2]; ?>;border-radius:999px;padding:3px 10px">Your access: <?php echo $levelBadge[$lv][0]; ?></span>
      </div>
      <div style="height:8px;background:#eaecf0;border-radius:999px;margin-top:7px;overflow:hidden"><div style="height:100%;width:<?php echo (int)$p->progress; ?>%;background:<?php echo $esc($p->color); ?>"></div></div>
      <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap">
        <button class="pp-btn pp-open-board" type="button" data-board="<?php echo (int)$p->id; ?>" style="padding:8px 16px">Open pipeline</button>
        <?php if($is_admin||$lv==='supervise'): ?>
        <button class="pp-ghost pp-open-permissions" type="button" data-pipeline="<?php echo (int)$p->id; ?>" style="padding:8px 14px">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
          Permissions</button>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  </div>

  <?php foreach($pipelines as $p): $lv=$p->my_level??'none'; ?>
  <div class="pp-board-section" id="pp-board-<?php echo (int)$p->id; ?>"<?php echo ($selected&&(int)$selected->id===(int)$p->id)?'':' style="display:none"'; ?>>
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px">
      <button class="pp-ghost pp-back-list" type="button">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><path d="M11 18l-6-6 6-6"></path></svg>
        All pipelines</button>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if($is_admin||$lv==='supervise'): ?>
        <button class="pp-ghost pp-open-permissions" type="button" data-pipeline="<?php echo (int)$p->id; ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
          Permissions</button>
        <?php endif; ?>
        <?php if($is_admin): ?>
        <button class="pp-ghost pp-edit-pipeline" type="button" data-id="<?php echo (int)$p->id; ?>"
          data-name="<?php echo $esc($p->name); ?>" data-desc="<?php echo $esc($p->description); ?>"
          data-color="<?php echo $esc($p->color); ?>">Edit pipeline</button>
        <?php echo form_open(get_uri('project_pipeline/delete_project'),array('class'=>'pp-confirm','data-confirm'=>'Delete this pipeline and all its items? An admin can restore it later. Type the pipeline name to confirm:','data-confirm-name'=>$p->name,'data-ok'=>'Delete','style'=>'display:inline')); ?>
          <input type="hidden" name="id" value="<?php echo (int)$p->id; ?>">
          <input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
          <button type="submit" class="pp-ghost" style="color:#b42318;border-color:#fecdca">Delete</button>
        <?php echo form_close(); endif; ?>
      </div>
    </div>
    <?php echo view('ProjectPipeline\Views\board',array('p'=>$p,'staff'=>$staff,'stages'=>$stages,
      'statuses'=>$statuses,'return_to'=>$returnTo,'show_linked'=>false)); ?>
  </div>
  <?php endforeach; ?>

  <?php if($is_admin&&!empty($deleted_pipelines)): ?>
  <div style="background:#FEF3F2;border:1px solid #FECDCA;border-radius:14px;padding:18px;margin-top:16px">
    <h5 style="font-weight:700;margin:0 0 4px;color:#B42318">Deleted pipelines for this project (<?php echo count($deleted_pipelines); ?>)</h5>
    <p style="color:#7A271A;font-size:13px;margin:0">Deleting is soft: nothing is lost. Restore brings the pipeline, all its items and its permissions back exactly as they were.</p>
    <?php foreach($deleted_pipelines as $dp): ?>
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:12px 16px;margin-top:10px">
      <div><strong style="font-size:14px"><?php echo $esc($dp->name); ?></strong>
        <div style="color:#667085;font-size:12.5px"><?php echo (int)$dp->item_count; ?> items</div></div>
      <?php echo form_open(get_uri('project_pipeline/restore_project'),array('style'=>'display:inline')); ?>
        <input type="hidden" name="id" value="<?php echo (int)$dp->id; ?>">
        <input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
        <button type="submit" class="pp-btn" style="padding:8px 16px">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"></path><path d="M3 4v5h5"></path></svg>
          Restore</button>
      <?php echo form_close(); ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</div>

<?php if(!empty($rise_project)): ?>
<!-- New / edit pipeline popup -->
<div class="pp-modal-bg" id="pp-pipeline-modal"><div class="pp-modal">
  <h3 id="pp-pipeline-modal-title">New Pipeline</h3>
  <p class="pp-sub">This pipeline belongs to <strong><?php echo $esc($rise_project->title); ?></strong>. One project can have many pipelines.</p>
  <?php echo form_open(get_uri('project_pipeline/create_pipeline'),array('id'=>'pp-pipeline-form')); ?>
    <input type="hidden" name="id" id="pp-pipeline-id" value="">
    <input type="hidden" name="rise_project_id" value="<?php echo $riseId; ?>">
    <input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
    <label>Pipeline name</label>
    <input name="name" id="pp-pipeline-name" required class="form-control" placeholder="e.g. AI Tutor — Student + Parents App">
    <label>Description</label>
    <textarea name="description" id="pp-pipeline-desc" rows="3" class="form-control" placeholder="What is this pipeline building?"></textarea>
    <label>Colour</label>
    <input name="color" id="pp-pipeline-color" class="form-control" value="#0000FE" style="max-width:160px">
    <div class="pp-row">
      <button type="button" class="pp-ghost pp-close-modal" data-modal="pp-pipeline-modal">Cancel</button>
      <button type="submit" class="pp-btn" id="pp-pipeline-submit">Create pipeline</button>
    </div>
  <?php echo form_close(); ?>
</div></div>

<!-- Permissions popup: admin manages everything; a Supervisor of a pipeline
     manages that pipeline's levels. Edit/View never see this button. -->
<div class="pp-modal-bg" id="pp-permissions-modal"><div class="pp-modal pp-wide">
  <h3>Permissions</h3>
  <p class="pp-sub"><strong>View only</strong> sees the board. <strong>Edit</strong> can add/edit items, convert Idea &rarr; Feature &rarr; Task and create pipelines. <strong>Supervise</strong> can also change status, assignee, selection, delete items and change these permissions. Admins always have Supervise. A person's own level beats their role level.</p>
  <div class="pp-legend">
    <span style="color:#475467;background:#F2F4F7">View only — see everything</span>
    <span style="color:#0000FE;background:#EEF2FF">Edit — add, edit, convert</span>
    <span style="color:#027A48;background:#ECFDF3">Supervise — status, assignee, delete, permissions</span>
  </div>

  <?php foreach($pipelines as $p): if(!$is_admin&&($p->my_level??'none')!=='supervise')continue; ?>
  <div class="pp-perm-section" id="pp-perm-<?php echo (int)$p->id; ?>" style="display:none">
    <h4 style="font-weight:700;margin:6px 0 2px"><?php echo $esc($p->name); ?></h4>
    <p style="color:#667085;font-size:13px;margin:0">Inherit uses the plugin level. Restricted means only the roles/people below can open this pipeline, each at the level you pick. Everyone else sees nothing.</p>
    <?php echo form_open(get_uri('project_pipeline/save_project_permissions')); ?>
      <input type="hidden" name="project_id" value="<?php echo (int)$p->id; ?>">
      <input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
      <label>Pipeline access</label>
      <select name="visibility" class="form-control" style="max-width:380px">
        <option value="inherit" <?php echo $p->visibility==='inherit'?'selected':''; ?>>Inherit plugin permission</option>
        <option value="restricted" <?php echo $p->visibility==='restricted'?'selected':''; ?>>Restricted — levels below</option>
      </select>
      <div class="pp-perm-cols">
        <div><label>Roles</label>
          <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$roleRows,'field'=>'role_level','current'=>$grants[(int)$p->id]['role'])); ?></div>
        <div><label>People</label>
          <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$userRows,'field'=>'user_level','current'=>$grants[(int)$p->id]['user'])); ?></div>
      </div>
      <div class="pp-row">
        <button type="button" class="pp-ghost pp-close-modal" data-modal="pp-permissions-modal">Cancel</button>
        <button type="submit" class="pp-btn">Save permissions</button>
      </div>
    <?php echo form_close(); ?>
  </div>
  <?php endforeach; ?>

  <?php if($is_admin): ?>
  <div class="pp-perm-section" id="pp-perm-0" style="display:none">
    <h4 style="font-weight:700;margin:6px 0 2px">Plugin permissions (all pipelines)</h4>
    <p style="color:#667085;font-size:13px;margin:0">Levels below apply in restricted mode. In all-team-members mode everyone gets the default level, and a pipeline can still be restricted above.</p>
    <?php echo form_open(get_uri('project_pipeline/save_permissions')); ?>
      <input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
        <div><label>Access mode</label>
          <select name="access_mode" class="form-control">
            <option value="all_staff" <?php echo $access_mode==='all_staff'?'selected':''; ?>>All team members</option>
            <option value="restricted" <?php echo $access_mode==='restricted'?'selected':''; ?>>Restricted — only selected roles / people</option>
          </select></div>
        <div><label>Default level (all team members mode)</label>
          <select name="default_level" class="form-control">
            <option value="view" <?php echo $default_level==='view'?'selected':''; ?>>View only</option>
            <option value="edit" <?php echo $default_level==='edit'?'selected':''; ?>>Edit</option>
            <option value="supervise" <?php echo $default_level==='supervise'?'selected':''; ?>>Supervise</option>
          </select></div>
      </div>
      <div class="pp-perm-cols">
        <div><label>Roles</label>
          <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$roleRows,'field'=>'role_level','current'=>$plugin_grants['role'])); ?></div>
        <div><label>People</label>
          <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$userRows,'field'=>'user_level','current'=>$plugin_grants['user'])); ?></div>
      </div>
      <div class="pp-row">
        <button type="button" class="pp-ghost pp-close-modal" data-modal="pp-permissions-modal">Cancel</button>
        <button type="submit" class="pp-btn">Save plugin permissions</button>
      </div>
    <?php echo form_close(); ?>
  </div>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<?php echo view('ProjectPipeline\Views\item_modal',array('staff_list'=>$staff_list,'stages'=>$stages,'statuses'=>$statuses)); ?>
<script>
(function(){
  function show(id){var e=document.getElementById(id);if(e)e.classList.add('show');}
  function hide(id){var e=document.getElementById(id);if(e)e.classList.remove('show');}
  document.querySelectorAll('.pp-close-modal').forEach(function(b){
    b.onclick=function(){hide(b.getAttribute('data-modal'));};});
  document.querySelectorAll('.pp-modal-bg').forEach(function(m){
    m.addEventListener('click',function(e){if(e.target===m)m.classList.remove('show');});});
  document.querySelectorAll('.pp-open-board').forEach(function(b){b.onclick=function(){
    document.getElementById('pp-list').style.display='none';
    document.querySelectorAll('.pp-board-section').forEach(function(s){s.style.display='none';});
    var s=document.getElementById('pp-board-'+b.getAttribute('data-board'));
    if(s)s.style.display='';};});
  document.querySelectorAll('.pp-back-list').forEach(function(b){b.onclick=function(){
    document.querySelectorAll('.pp-board-section').forEach(function(s){s.style.display='none';});
    document.getElementById('pp-list').style.display='';};});
  var form=document.getElementById('pp-pipeline-form');
  function set(id,v){var e=document.getElementById(id);if(e)e.value=v;}
  var newBtn=document.getElementById('pp-new-pipeline');
  if(newBtn)newBtn.onclick=function(){
    form.action='<?php echo get_uri('project_pipeline/create_pipeline'); ?>';
    set('pp-pipeline-id','');set('pp-pipeline-name','');set('pp-pipeline-desc','');set('pp-pipeline-color','#0000FE');
    document.getElementById('pp-pipeline-modal-title').textContent='New Pipeline';
    document.getElementById('pp-pipeline-submit').textContent='Create pipeline';
    show('pp-pipeline-modal');
    setTimeout(function(){document.getElementById('pp-pipeline-name').focus();},50);};
  document.querySelectorAll('.pp-edit-pipeline').forEach(function(b){b.onclick=function(){
    form.action='<?php echo get_uri('project_pipeline/save_project'); ?>';
    set('pp-pipeline-id',b.dataset.id);set('pp-pipeline-name',b.dataset.name);
    set('pp-pipeline-desc',b.dataset.desc);set('pp-pipeline-color',b.dataset.color||'#0000FE');
    document.getElementById('pp-pipeline-modal-title').textContent='Edit Pipeline';
    document.getElementById('pp-pipeline-submit').textContent='Save pipeline';
    show('pp-pipeline-modal');};});
  document.querySelectorAll('.pp-open-permissions').forEach(function(b){b.onclick=function(){
    document.querySelectorAll('.pp-perm-section').forEach(function(s){s.style.display='none';});
    var s=document.getElementById('pp-perm-'+b.getAttribute('data-pipeline'));
    if(s)s.style.display='';
    show('pp-permissions-modal');};});
})();
</script>
