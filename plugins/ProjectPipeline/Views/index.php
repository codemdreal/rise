<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:860px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700;margin:6px 0 4px">Project Pipeline</h3>
  <p style="color:#667085;margin-bottom:18px">Idea &rarr; Features (pick by version) &rarr; UI Mockup &rarr; Database Design &rarr; Frontend + Backend.</p>
  <?php if(!empty($message)): ?><div id="pp-toast" style="position:fixed;top:22px;right:22px;z-index:10004;background:#101828;color:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 16px 40px rgba(16,24,40,.28);display:flex;gap:10px;align-items:center;max-width:420px">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#32d583" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    <span style="font-size:14px"><?php echo $esc($message); ?></span></div>
  <script>setTimeout(function(){var t=document.getElementById('pp-toast');if(t)t.style.display='none';},5000);</script><?php endif; ?>

  <div style="background:#fff;border:1px solid #eaecf0;border-radius:16px;padding:34px 28px;text-align:center">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>
    <h4 style="font-weight:700;color:#101828;margin:14px 0 6px">Pipelines live inside projects</h4>
    <p style="color:#667085;max-width:560px;margin:0 auto 20px">Every pipeline belongs to a project, and one project can have many pipelines. Open a project and use its <strong>Project Pipeline</strong> tab to create a pipeline, add ideas and features, and convert a feature to a task. Without a project, a pipeline cannot be created.</p>
    <a href="<?php echo get_uri('projects/all_projects'); ?>" style="display:inline-block;background:#0000FE;color:#fff;font-weight:700;border-radius:9px;padding:11px 24px;text-decoration:none">Open Projects</a>
  </div>

  <?php if($is_admin&&!empty($unlinked)): ?>
  <div style="background:#FFFAEB;border:1px solid #FEDF89;border-radius:16px;padding:22px;margin-top:18px">
    <h5 style="font-weight:700;margin-top:0;color:#B54708">Admin — pipelines without a project (<?php echo count($unlinked); ?>)</h5>
    <p style="color:#7A2E0E;font-size:13.5px">These older pipelines are not attached to any project, so nobody can open them. Attach each one to a project and it will appear in that project's Project Pipeline tab. Nothing is deleted.</p>
    <?php foreach($unlinked as $p): ?>
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:13px 16px;margin-top:10px">
      <div><strong style="font-size:14px"><?php echo $esc($p->name); ?></strong>
        <div style="color:#667085;font-size:12.5px"><?php echo $esc($p->description); ?></div></div>
      <?php echo form_open(get_uri('project_pipeline/attach_pipeline'),array('style'=>'display:flex;gap:8px;align-items:center')); ?>
        <input type="hidden" name="id" value="<?php echo (int)$p->id; ?>">
        <select name="rise_project_id" required class="form-control" style="min-width:220px">
          <option value="">Pick a project…</option>
          <?php foreach($rise_projects as $rp): ?><option value="<?php echo (int)$rp->id; ?>"><?php echo $esc($rp->title); ?> (#<?php echo (int)$rp->id; ?>)</option><?php endforeach; ?>
        </select>
        <button type="submit" class="btn" style="background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:9px 18px;white-space:nowrap">Attach to project</button>
      <?php echo form_close(); ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if($is_admin&&!empty($deleted_pipelines)): ?>
  <div style="background:#FEF3F2;border:1px solid #FECDCA;border-radius:16px;padding:22px;margin-top:18px">
    <h5 style="font-weight:700;margin-top:0;color:#B42318">Admin — deleted pipelines (<?php echo count($deleted_pipelines); ?>)</h5>
    <p style="color:#7A271A;font-size:13.5px">Deleting is soft: nothing is lost. Restore brings the pipeline, all its items and its permissions back exactly as they were.</p>
    <?php foreach($deleted_pipelines as $dp): ?>
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:13px 16px;margin-top:10px">
      <div><strong style="font-size:14px"><?php echo $esc($dp->name); ?></strong>
        <div style="color:#667085;font-size:12.5px"><?php echo (int)$dp->item_count; ?> items<?php echo $dp->linked_title?' · project: '.$esc($dp->linked_title):''; ?></div></div>
      <?php echo form_open(get_uri('project_pipeline/restore_project'),array('style'=>'display:inline')); ?>
        <input type="hidden" name="id" value="<?php echo (int)$dp->id; ?>">
        <button type="submit" class="btn" style="background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:9px 18px;white-space:nowrap">Restore</button>
      <?php echo form_close(); ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</div>
