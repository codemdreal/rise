<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$stageColor=array('idea'=>'#7C3AED','feature'=>'#0000FE','ui'=>'#DB2777','database'=>'#0B7285','frontend'=>'#B54708','backend'=>'#027A48');
$statusColor=array('todo'=>'#667085','in_progress'=>'#0000FE','review'=>'#B54708','done'=>'#027A48'); ?>
<div style="padding:6px 2px 24px">
<?php if(empty($pipeline)): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:28px;text-align:center;color:#667085">
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#98a2b3" stroke-width="2" stroke-linecap="round"><path d="M12 2 2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>
    <p style="margin:12px 0 4px;font-weight:600;color:#344054">No pipeline linked to this project yet.</p>
    <p style="margin:0 0 16px;font-size:13px"><?php echo $is_admin?'Link one from Project Pipeline: edit the pipeline project and pick this RISE project in "Linked RISE project".':'Ask an admin to link a pipeline to this project.'; ?></p>
    <a href="<?php echo get_uri('project_pipeline'); ?>" style="display:inline-block;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px;text-decoration:none">Open Project Pipeline</a>
  </div>
<?php else: $p=$pipeline; ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:20px 22px">
    <div style="display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap">
      <div>
        <h4 style="font-weight:700;margin:0"><span style="display:inline-block;width:11px;height:11px;border-radius:3px;background:<?php echo $esc($p->color); ?>;margin-right:8px"></span><?php echo $esc($p->name); ?></h4>
        <p style="color:#667085;font-size:13px;margin:6px 0 0;max-width:760px"><?php echo $esc($p->description); ?></p>
      </div>
      <div style="text-align:right;min-width:170px">
        <div style="font-weight:700"><?php echo (int)$p->done; ?> / <?php echo (int)$p->total; ?> done</div>
        <div style="height:8px;background:#eaecf0;border-radius:999px;margin-top:7px;overflow:hidden"><div style="height:100%;width:<?php echo (int)$p->progress; ?>%;background:<?php echo $esc($p->color); ?>"></div></div>
        <a href="<?php echo get_uri('project_pipeline'); ?>" style="display:inline-block;margin-top:10px;font-size:12.5px;font-weight:700;color:#0000FE;text-decoration:none">Open full pipeline</a>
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
        <span style="font-size:11.5px;font-weight:700;color:#fff;background:<?php echo $statusColor[$it->status]??'#667085'; ?>;border-radius:999px;padding:4px 11px;flex-shrink:0"><?php echo $esc($statuses[$it->status]??$it->status); ?></span>
      </div>
    <?php endforeach; endforeach; ?>
  </div>
<?php endif; ?>
</div>
