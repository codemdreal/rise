<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$roleRows=array();foreach($roles??array() as $r)$roleRows[(int)$r->id]=$r->title;
$userRows=array();foreach($staff_list??array() as $u)$userRows[(int)$u->id]=trim($u->first_name.' '.$u->last_name).(!empty($u->is_admin)?' (admin)':''); ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:1180px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700;margin:6px 0 4px">Project Pipeline</h3>
  <p style="color:#667085;margin-bottom:18px">Idea &rarr; Features (pick by version) &rarr; UI Mockup &rarr; Database Design &rarr; Frontend + Backend. Convert an Idea to a Feature, then a Feature to a real RISE Task.</p>
  <?php if(!empty($message)): ?><div id="pp-toast" style="position:fixed;top:22px;right:22px;z-index:10000;background:#101828;color:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 16px 40px rgba(16,24,40,.28);display:flex;gap:10px;align-items:center;max-width:400px">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#32d583" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    <span style="font-size:14px"><?php echo $esc($message); ?></span></div>
  <script>setTimeout(function(){var t=document.getElementById('pp-toast');if(t)t.style.display='none';},5000);</script><?php endif; ?>

  <?php if(!empty($denied)): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:28px;text-align:center;color:#667085">
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#98a2b3" stroke-width="2" stroke-linecap="round"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
    <p style="margin:12px 0 0">You do not have access to Project Pipeline. Ask an admin to give you View, Edit or Supervise permission.</p>
  </div>
  <?php else: ?>

  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px">
    <span style="font-size:12px;font-weight:700;color:#475467;background:#F2F4F7;border-radius:999px;padding:6px 13px">View only — see everything</span>
    <span style="font-size:12px;font-weight:700;color:#0000FE;background:#EEF2FF;border-radius:999px;padding:6px 13px">Edit — add, edit, convert</span>
    <span style="font-size:12px;font-weight:700;color:#027A48;background:#ECFDF3;border-radius:999px;padding:6px 13px">Supervise — status, assignee, delete</span>
  </div>

  <?php foreach($projects as $p):
    $return_to='';$show_linked=true;
    echo view('ProjectPipeline\Views\board',array('p'=>$p,'staff'=>$staff,'stages'=>$stages,'statuses'=>$statuses,'return_to'=>$return_to,'show_linked'=>$show_linked));
  endforeach; ?>
  <?php if(!$projects): ?><p style="color:#667085">No projects are visible to you yet. Ask an admin for permission.</p><?php endif; ?>

  <?php if($is_admin): ?>
  <div style="background:#101828;border-radius:16px;padding:22px;margin-bottom:18px;color:#fff">
    <h5 style="font-weight:700;margin-top:0;color:#fff">Admin — who can use Project Pipeline</h5>
    <p style="color:#D0D5DD;font-size:13px">Three levels: <strong>View only</strong> sees the board, <strong>Edit</strong> can add/edit items and convert Idea &rarr; Feature &rarr; Task, <strong>Supervise</strong> can also change status, assignee, selection and delete. Admins always have Supervise. A person's own level beats their role level.</p>
    <?php echo form_open(get_uri('project_pipeline/save_permissions')); ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
        <div><label style="font-weight:600">Access mode</label>
          <select name="access_mode" class="form-control">
            <option value="all_staff" <?php echo $access_mode==='all_staff'?'selected':''; ?>>All team members</option>
            <option value="restricted" <?php echo $access_mode==='restricted'?'selected':''; ?>>Restricted — only selected roles / people</option>
          </select></div>
        <div><label style="font-weight:600">Default level (all team members mode)</label>
          <select name="default_level" class="form-control">
            <option value="view" <?php echo $default_level==='view'?'selected':''; ?>>View only</option>
            <option value="edit" <?php echo $default_level==='edit'?'selected':''; ?>>Edit</option>
            <option value="supervise" <?php echo $default_level==='supervise'?'selected':''; ?>>Supervise</option>
          </select></div>
      </div>
      <p style="color:#98A2B3;font-size:12.5px;margin:14px 0 4px">Levels below apply in restricted mode. In all-team-members mode everyone gets the default level, and per-project permissions below can still restrict a project.</p>
      <div style="background:#fff;border-radius:12px;padding:16px 18px;margin-top:10px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px">
          <div><label style="font-weight:700;color:#1d2939">Roles</label>
            <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$roleRows,'field'=>'role_level','current'=>$plugin_grants['role'])); ?></div>
          <div><label style="font-weight:700;color:#1d2939">People</label>
            <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$userRows,'field'=>'user_level','current'=>$plugin_grants['user'])); ?></div>
        </div>
      </div>
      <button type="submit" class="btn" style="margin-top:16px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save plugin permissions</button>
    <?php echo form_close(); ?>
  </div>

  <?php foreach($projects as $p): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:16px;padding:20px 22px;margin-bottom:18px">
    <h5 style="font-weight:700;margin-top:0">Permissions — <?php echo $esc($p->name); ?></h5>
    <p style="color:#667085;font-size:13px">Inherit uses the plugin level above. Restricted means only the roles/people below can open this project, each at the level you pick. Everyone else sees nothing.</p>
    <?php echo form_open(get_uri('project_pipeline/save_project_permissions')); ?>
      <input type="hidden" name="project_id" value="<?php echo (int)$p->id; ?>">
      <label style="font-weight:600">Project access</label>
      <select name="visibility" class="form-control" style="max-width:380px">
        <option value="inherit" <?php echo $p->visibility==='inherit'?'selected':''; ?>>Inherit plugin permission</option>
        <option value="restricted" <?php echo $p->visibility==='restricted'?'selected':''; ?>>Restricted — levels below</option>
      </select>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px;margin-top:16px">
        <div><label style="font-weight:700">Roles</label>
          <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$roleRows,'field'=>'role_level','current'=>$grants[(int)$p->id]['role'])); ?></div>
        <div><label style="font-weight:700">People</label>
          <?php echo view('ProjectPipeline\Views\level_rows',array('rows'=>$userRows,'field'=>'user_level','current'=>$grants[(int)$p->id]['user'])); ?></div>
      </div>
      <button type="submit" class="btn" style="margin-top:16px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save permissions for <?php echo $esc($p->name); ?></button>
    <?php echo form_close(); ?>
  </div>
  <?php endforeach; ?>

  <div style="background:#fff;border:1px solid #eaecf0;border-radius:16px;padding:20px 22px">
    <h5 style="font-weight:700;margin-top:0">Admin — projects</h5>
    <?php echo form_open(get_uri('project_pipeline/save_project'),array('id'=>'pp-project-form')); ?>
      <input type="hidden" name="id" id="pp-project-id" value="">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div><label style="font-weight:600">Name</label><input name="name" id="pp-project-name" required class="form-control"></div>
        <div><label style="font-weight:600">Colour</label><input name="color" id="pp-project-color" class="form-control" value="#0000FE"></div>
        <div><label style="font-weight:600">Linked RISE project</label><select name="linked_project_id" id="pp-project-linked" class="form-control">
          <option value="0">Not linked</option>
          <?php foreach($rise_projects as $rp): ?><option value="<?php echo (int)$rp->id; ?>"><?php echo $esc($rp->title); ?> (#<?php echo (int)$rp->id; ?>)</option><?php endforeach; ?></select>
          <div style="color:#98a2b3;font-size:12px;margin-top:4px">Shows this pipeline as a tab inside that project page, and Feature &rarr; Task creates tasks there.</div></div>
        <div><label style="font-weight:600">Visibility</label><select name="visibility" id="pp-project-visibility" class="form-control">
          <option value="inherit">Inherit plugin permission</option>
          <option value="restricted">Restricted — levels in permission panel</option></select></div>
      </div>
      <label style="font-weight:600;margin-top:12px">Description</label>
      <textarea name="description" id="pp-project-desc" rows="2" class="form-control"></textarea>
      <button type="submit" class="btn" style="margin-top:14px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save project</button>
      <button type="button" id="pp-project-reset" class="btn" style="margin-top:14px;border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:10px 18px">Clear</button>
    <?php echo form_close(); ?>
    <?php foreach($projects as $p): ?>
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;border-bottom:1px solid #f2f4f7;padding:9px 0">
        <strong style="font-size:14px"><?php echo $esc($p->name); ?><?php if(!empty($p->linked_project_id)): ?> <span style="font-size:11px;font-weight:700;color:#0000FE;background:#EEF2FF;border-radius:999px;padding:2px 9px">Linked: <?php echo $esc($p->linked_title?:('#'.(int)$p->linked_project_id)); ?></span><?php endif; ?></strong>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn btn-sm pp-edit-project" style="border:1px solid #d0d5dd;background:#fff;border-radius:6px"
            data-id="<?php echo (int)$p->id; ?>" data-name="<?php echo $esc($p->name); ?>" data-desc="<?php echo $esc($p->description); ?>"
            data-color="<?php echo $esc($p->color); ?>" data-linked="<?php echo (int)($p->linked_project_id??0); ?>" data-visibility="<?php echo $esc($p->visibility); ?>">Edit project</button>
          <?php echo form_open(get_uri('project_pipeline/delete_project'),array('class'=>'pp-confirm','data-confirm'=>'Delete this project and all its items?','data-ok'=>'Delete')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$p->id; ?>">
            <button type="submit" class="btn btn-sm" style="border:1px solid #fecdca;background:#fff;color:#b42318;border-radius:6px">Delete</button>
          <?php echo form_close(); ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <script>
  (function(){
    function set(id,v){var e=document.getElementById(id);if(e)e.value=v;}
    document.querySelectorAll('.pp-edit-project').forEach(function(b){b.onclick=function(){
      set('pp-project-id',b.dataset.id);set('pp-project-name',b.dataset.name);set('pp-project-desc',b.dataset.desc);
      set('pp-project-color',b.dataset.color);set('pp-project-visibility',b.dataset.visibility);set('pp-project-linked',b.dataset.linked||'0');
      document.getElementById('pp-project-form').scrollIntoView({behavior:'smooth'});};});
    var pr=document.getElementById('pp-project-reset');if(pr)pr.onclick=function(){document.getElementById('pp-project-form').reset();set('pp-project-id','');};
  })();
  </script>
  <?php endif; ?>
  <?php endif; ?>
</div>
</div>
<?php if(empty($denied))echo view('ProjectPipeline\Views\item_modal',array('staff_list'=>$staff_list,'stages'=>$stages,'statuses'=>$statuses)); ?>
