<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<div style="padding:6px 2px 24px">
<?php if(!empty($message)): ?><div id="pp-toast" style="position:fixed;top:22px;right:22px;z-index:10000;background:#101828;color:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 16px 40px rgba(16,24,40,.28);display:flex;gap:10px;align-items:center;max-width:400px">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#32d583" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
  <span style="font-size:14px"><?php echo $esc($message); ?></span></div>
<script>setTimeout(function(){var t=document.getElementById('pp-toast');if(t)t.style.display='none';},5000);</script><?php endif; ?>
<?php if(empty($pipeline)): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:28px;text-align:center;color:#667085">
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#98a2b3" stroke-width="2" stroke-linecap="round"><path d="M12 2 2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>
    <?php if(($my_level??'none')==='none'&&!empty($rise_project)): ?>
    <p style="margin:12px 0 4px;font-weight:600;color:#344054">You do not have pipeline permission for this project.</p>
    <p style="margin:0 0 16px;font-size:13px">Ask an admin to give you View, Edit or Supervise permission in Project Pipeline.</p>
    <?php else: ?>
    <p style="margin:12px 0 4px;font-weight:600;color:#344054">No pipeline linked to this project yet.</p>
    <p style="margin:0 0 16px;font-size:13px"><?php echo $is_admin?'Link one from Project Pipeline: edit the pipeline project and pick this RISE project in "Linked RISE project".':'Ask an admin to link a pipeline to this project.'; ?></p>
    <?php endif; ?>
    <a href="<?php echo get_uri('project_pipeline'); ?>" style="display:inline-block;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px;text-decoration:none">Open Project Pipeline</a>
  </div>
<?php else: ?>
  <div style="display:flex;justify-content:flex-end;margin-bottom:10px">
    <a href="<?php echo get_uri('project_pipeline'); ?>" style="font-size:12.5px;font-weight:700;color:#0000FE;text-decoration:none">Open full pipeline</a>
  </div>
  <?php echo view('ProjectPipeline\Views\board',array('p'=>$pipeline,'staff'=>$staff,'stages'=>$stages,'statuses'=>$statuses,
    'return_to'=>'tab:'.(int)($rise_project->id??0),'show_linked'=>false)); ?>
  <?php echo view('ProjectPipeline\Views\item_modal',array('staff_list'=>$staff_list,'stages'=>$stages,'statuses'=>$statuses)); ?>
<?php endif; ?>
</div>
