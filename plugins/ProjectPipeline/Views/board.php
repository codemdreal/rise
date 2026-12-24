<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$stageColor=array('idea'=>'#7C3AED','feature'=>'#0000FE','ui'=>'#DB2777','database'=>'#0B7285','frontend'=>'#B54708','backend'=>'#027A48');
$statusColor=array('todo'=>'#667085','in_progress'=>'#0000FE','review'=>'#B54708','done'=>'#027A48');
$statusBg=array('todo'=>'#F2F4F7','in_progress'=>'#EEF2FF','review'=>'#FFFAEB','done'=>'#ECFDF3');
$initials=function($name){$parts=preg_split('/\s+/',trim((string)$name));$out='';
  foreach(array_slice($parts,0,2) as $w)if($w!=='')$out.=strtoupper(mb_substr($w,0,1));
  return $out?:'?';};
$level=$p->my_level??'none';
$levelBadge=array('view'=>array('View only','#475467','#F2F4F7'),'edit'=>array('Edit','#0000FE','#EEF2FF'),
  'supervise'=>array('Supervise','#027A48','#ECFDF3'),'none'=>array('No access','#B42318','#FEF3F2'));
$canEdit=in_array($level,array('edit','supervise'),true);
$canSupervise=$level==='supervise';
$returnTo=$return_to??'';
$memberOptions=array();foreach($p->members??array() as $m)
  $memberOptions[]=array('id'=>(int)$m->id,'name'=>trim($m->first_name.' '.$m->last_name));
$membersJson=htmlspecialchars(json_encode($memberOptions),ENT_QUOTES,'UTF-8'); ?>
<style>
.pp-menu-wrap{position:relative;display:inline-block}
.pp-menu-btn{width:34px;height:34px;border:1px solid #d0d5dd;background:#fff;border-radius:9px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;color:#475467}
.pp-menu-btn:hover{background:#F9FAFB;color:#101828}
.pp-menu{position:absolute;right:0;top:40px;z-index:10000;background:#fff;border:1px solid #eaecf0;border-radius:12px;box-shadow:0 16px 40px rgba(16,24,40,.18);padding:6px;min-width:210px;display:none}
.pp-menu.show{display:block}
.pp-menu button,.pp-menu form button{display:flex;width:100%;align-items:center;gap:9px;background:none;border:0;border-radius:8px;padding:9px 11px;font-size:13.5px;font-weight:600;color:#1d2939;cursor:pointer;text-align:left}
.pp-menu button:hover,.pp-menu form button:hover{background:#F2F4F7}
.pp-menu .pp-menu-danger{color:#B42318}
.pp-menu .pp-menu-convert{color:#6941C6}
.pp-menu .pp-menu-task{color:#027A48}
</style>
<div style="background:#fff;border:1px solid #eaecf0;border-radius:16px;padding:20px 22px;margin-bottom:18px">
  <div style="display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap">
    <div>
      <h4 style="font-weight:700;margin:0"><span style="display:inline-block;width:11px;height:11px;border-radius:3px;background:<?php echo $esc($p->color); ?>;margin-right:8px"></span><?php echo $esc($p->name); ?>
      <span style="font-size:11px;font-weight:700;color:<?php echo $levelBadge[$level][1]; ?>;background:<?php echo $levelBadge[$level][2]; ?>;border-radius:999px;padding:3px 10px;margin-left:6px;vertical-align:2px">Your access: <?php echo $levelBadge[$level][0]; ?></span>
      <?php if($p->visibility==='restricted'): ?><span style="font-size:11px;font-weight:700;color:#B54708;background:#FFFAEB;border:1px solid #FEDF89;border-radius:999px;padding:2px 9px">Restricted</span><?php endif; ?></h4>
      <p style="color:#667085;font-size:13px;margin:6px 0 0;max-width:760px"><?php echo $esc($p->description); ?></p>
      <?php if(!empty($show_linked)&&!empty($p->linked_project_id)): ?><p style="margin:8px 0 0"><a href="<?php echo get_uri('projects/view/'.(int)$p->linked_project_id); ?>" style="display:inline-flex;gap:6px;align-items:center;font-size:12px;font-weight:700;color:#0000FE;background:#EEF2FF;border:1px solid #C7D2FE;border-radius:999px;padding:4px 12px;text-decoration:none"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#0000FE" stroke-width="2.4" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>RISE Project: <?php echo $esc($p->linked_title?:('#'.(int)$p->linked_project_id)); ?></a></p><?php endif; ?>
    </div>
    <div style="text-align:right;min-width:150px">
      <div style="font-weight:700"><?php echo (int)$p->done; ?> / <?php echo (int)$p->total; ?> complete</div>
      <div style="height:8px;background:#eaecf0;border-radius:999px;margin-top:7px;overflow:hidden"><div style="height:100%;width:<?php echo (int)$p->progress; ?>%;background:<?php echo $esc($p->color); ?>"></div></div>
    </div>
  </div>

  <?php if($level==='view'): ?>
  <div style="display:flex;gap:10px;align-items:center;background:#F9FAFB;border:1px solid #eaecf0;border-radius:12px;padding:11px 14px;margin-top:16px;color:#475467;font-size:13px">
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#667085" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
    <span><strong>View only.</strong> You can see everything here. Ask an admin for <strong>Edit</strong> permission to add, edit or convert items.</span>
  </div>
  <?php endif; ?>

  <?php foreach($stages as $k=>$label): ?>
  <div style="margin-top:20px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:2px solid <?php echo $stageColor[$k]; ?>;padding-bottom:7px">
      <h6 style="font-weight:700;margin:0;color:<?php echo $stageColor[$k]; ?>;font-size:14px"><?php echo $esc($label); ?>
        <span style="font-size:11px;font-weight:700;color:#fff;background:<?php echo $stageColor[$k]; ?>;border-radius:999px;padding:2px 9px;margin-left:5px"><?php echo count($p->by_stage[$k]); ?></span></h6>
      <?php if($canEdit): ?>
      <button type="button" class="btn btn-sm pp-add-item" data-project="<?php echo (int)$p->id; ?>" data-stage="<?php echo $k; ?>"
        data-level="<?php echo $level; ?>" data-return="<?php echo $esc($returnTo); ?>" data-members="<?php echo $membersJson; ?>"
        style="background:<?php echo $stageColor[$k]; ?>;color:#fff;font-weight:600;border-radius:8px;padding:6px 14px;display:inline-flex;gap:6px;align-items:center">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>Add</button>
      <?php endif; ?>
    </div>
    <?php if(!$p->by_stage[$k]): ?>
      <div style="border:1.5px dashed #d0d5dd;border-radius:12px;padding:16px;text-align:center;color:#98a2b3;font-size:13px;margin-top:10px">
        No <?php echo $esc(strtolower($label)); ?> items yet.<?php echo $canEdit?' Use the Add button above to create the first one.':''; ?></div>
    <?php endif; ?>
    <?php foreach($p->by_stage[$k] as $it): ?>
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;border-bottom:1px solid #f2f4f7;padding:10px 0;<?php echo $it->selected?'':'opacity:.45'; ?>">
        <div>
          <strong style="font-size:14px"><?php echo $esc($it->title); ?></strong>
          <?php if($it->version): ?><span style="font-size:11px;font-weight:700;color:#0000FE;background:#EEF2FF;border-radius:999px;padding:2px 8px;margin-left:6px"><?php echo $esc(strtoupper($it->version)); ?></span><?php endif; ?>
          <?php if(!$it->selected): ?><span style="font-size:11px;font-weight:700;color:#667085;background:#F2F4F7;border-radius:999px;padding:2px 8px">Not selected</span><?php endif; ?>
          <?php if(!empty($it->origin_title)): ?><span style="font-size:11px;font-weight:700;color:#7C3AED;background:#F4F0FF;border-radius:999px;padding:2px 8px">From idea: <?php echo $esc($it->origin_title); ?></span><?php endif; ?>
          <?php if(!empty($it->converted_feature_id)): ?><span style="font-size:11px;font-weight:700;color:#027A48;background:#ECFDF3;border-radius:999px;padding:2px 8px">Converted to Feature</span><?php endif; ?>
          <?php if(!empty($it->converted_task_id)): ?><a href="<?php echo get_uri('tasks/view/'.(int)$it->converted_task_id); ?>" target="_blank" style="font-size:11px;font-weight:700;color:#027A48;background:#ECFDF3;border-radius:999px;padding:2px 8px;text-decoration:none">RISE Task #<?php echo (int)$it->converted_task_id; ?></a><?php endif; ?>
          <div style="color:#667085;font-size:12.5px;margin-top:2px"><?php echo $esc($it->description); ?></div>
          <?php $assigneeName=$it->assignee_id&&isset($staff[(int)$it->assignee_id])?$staff[(int)$it->assignee_id]:''; ?>
          <div style="display:flex;align-items:center;gap:7px;margin-top:7px">
            <?php if($assigneeName): ?>
            <span style="width:24px;height:24px;border-radius:50%;background:#0000FE;color:#fff;font-size:10.5px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0"><?php echo $esc($initials($assigneeName)); ?></span>
            <span style="font-size:12.5px;font-weight:600;color:#344054"><?php echo $esc($assigneeName); ?></span>
            <?php else: ?>
            <span style="width:24px;height:24px;border-radius:50%;background:#EAECF0;color:#98a2b3;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"></path></svg></span>
            <span style="font-size:12.5px;font-weight:600;color:#98a2b3">Unassigned</span>
            <?php endif; ?>
          </div>
        </div>
        <div style="display:flex;gap:7px;align-items:center;flex-shrink:0;flex-wrap:wrap;justify-content:flex-end">
          <?php $st=$it->status;$stColor=$statusColor[$st]??'#667085'; ?>
          <span style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:800;color:<?php echo $stColor; ?>;background:<?php echo $statusBg[$st]??'#F2F4F7'; ?>;border:1.5px solid <?php echo $stColor; ?>;border-radius:999px;padding:4px 12px;white-space:nowrap">
            <?php if($st==='done'): ?><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="<?php echo $stColor; ?>" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <?php elseif($st==='in_progress'): ?><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="<?php echo $stColor; ?>" stroke-width="2.6" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
            <?php elseif($st==='review'): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="<?php echo $stColor; ?>" stroke-width="2.4" stroke-linecap="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            <?php else: ?><span style="width:8px;height:8px;border-radius:50%;background:<?php echo $stColor; ?>;display:inline-block"></span><?php endif; ?>
            <?php echo $esc($statuses[$st]??$st); ?></span>
          <?php if($canEdit): ?>
          <span class="pp-menu-wrap">
          <button type="button" class="pp-menu-btn" aria-label="Item actions" title="Item actions">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.9"></circle><circle cx="12" cy="12" r="1.9"></circle><circle cx="12" cy="19" r="1.9"></circle></svg>
          </button>
          <span class="pp-menu">
          <button type="button" class="pp-edit-item"
            data-id="<?php echo (int)$it->id; ?>" data-project="<?php echo (int)$p->id; ?>" data-stage="<?php echo $esc($it->stage); ?>"
            data-title="<?php echo $esc($it->title); ?>" data-desc="<?php echo $esc($it->description); ?>" data-version="<?php echo $esc($it->version); ?>"
            data-selected="<?php echo (int)$it->selected; ?>" data-assignee="<?php echo (int)$it->assignee_id; ?>"
            data-status="<?php echo $esc($it->status); ?>" data-order="<?php echo (int)$it->sort_order; ?>"
            data-level="<?php echo $level; ?>" data-return="<?php echo $esc($returnTo); ?>" data-members="<?php echo $membersJson; ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>Edit</button>
          <?php if($k==='idea'&&empty($it->converted_feature_id)):
            echo form_open(get_uri('project_pipeline/convert_feature'),array('class'=>'pp-confirm','data-confirm'=>'Convert this idea to a Feature? The idea stays here and a linked feature is created.','data-ok'=>'Convert to Feature','style'=>'display:block;margin:0')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$it->id; ?>"><input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
            <button type="submit" class="pp-menu-convert"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>Convert to Feature</button>
          <?php echo form_close(); endif; ?>
          <?php if($k==='feature'&&empty($it->converted_task_id)):
            echo form_open(get_uri('project_pipeline/convert_task'),array('class'=>'pp-confirm','data-confirm'=>'Create a real RISE Task from this feature in the linked project?','data-ok'=>'Create Task','style'=>'display:block;margin:0')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$it->id; ?>"><input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
            <button type="submit" class="pp-menu-task"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 5l1 1 2-2M4 11l1 1 2-2M4 17l1 1 2-2"/></svg>Convert to Task</button>
          <?php echo form_close(); endif; ?>
          <?php if($canSupervise):
            echo form_open(get_uri('project_pipeline/delete_item'),array('class'=>'pp-confirm','data-confirm'=>'Delete this item?','data-ok'=>'Delete','style'=>'display:block;margin:0')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$it->id; ?>"><input type="hidden" name="return_to" value="<?php echo $esc($returnTo); ?>">
            <button type="submit" class="pp-menu-danger"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>Delete</button>
          <?php echo form_close(); endif; ?>
          </span></span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
</div>
<script>
(function(){
  if(window.__ppMenuInit)return;window.__ppMenuInit=true;
  document.addEventListener('click',function(e){
    var btn=e.target.closest?e.target.closest('.pp-menu-btn'):null;
    document.querySelectorAll('.pp-menu.show').forEach(function(m){
      if(!btn||m!==btn.parentElement.querySelector('.pp-menu'))m.classList.remove('show');});
    if(btn){e.stopPropagation();btn.parentElement.querySelector('.pp-menu').classList.toggle('show');}
  });
})();
</script>
