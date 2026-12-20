<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:1080px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700;margin:6px 0 4px">Intern Roadmap</h3>
  <p style="color:#667085;margin-bottom:18px">What each department has completed, what is running now, and what comes next. Add the Intern Roadmap widget from your dashboard editor to keep it on your dashboard.</p>
  <?php if(!empty($message)): ?><div id="ir-toast" style="position:fixed;top:22px;right:22px;z-index:10000;background:#101828;color:#ffffff;border-radius:12px;padding:14px 18px;box-shadow:0 16px 40px rgba(16,24,40,.28);display:flex;gap:10px;align-items:center;max-width:380px">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#32d583" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    <span style="font-size:14px"><?php echo $esc($message); ?></span></div>
  <script>setTimeout(function(){var t=document.getElementById('ir-toast');if(t)t.style.display='none';},4500);</script><?php endif; ?>

  <?php echo $widget_html; ?>

  <?php if($is_admin): ?>
  <div style="background:#ffffff;border:1px solid #eaecf0;border-radius:14px;padding:20px 22px;margin-top:6px">
    <h5 style="font-weight:700;margin-top:0">Admin — manage roadmap</h5>
    <p style="color:#667085;font-size:13px">Status <strong>Auto</strong> follows the dates: past topics show Completed, the topic running today is pointed as Now Running, future topics are Upcoming. Pick a status to override.</p>

    <h6 style="font-weight:700;margin:20px 0 10px">Add / edit topic</h6>
    <?php echo form_open(get_uri('intern_roadmap/save_topic'),array('id'=>'ir-topic-form')); ?>
      <input type="hidden" name="id" id="ir-topic-id" value="">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div><label style="font-weight:600">Department</label>
          <select name="department_id" id="ir-topic-dept" required class="form-control">
            <?php foreach($roadmap as $dept): ?><option value="<?php echo (int)$dept->id; ?>"><?php echo $esc($dept->name); ?></option><?php endforeach; ?>
          </select></div>
        <div><label style="font-weight:600">Title</label><input name="title" id="ir-topic-title" required class="form-control" placeholder="Week 1 — Linux + Git foundation"></div>
        <div><label style="font-weight:600">Start date</label><input type="date" name="start_date" id="ir-topic-start" class="form-control"></div>
        <div><label style="font-weight:600">End date</label><input type="date" name="end_date" id="ir-topic-end" class="form-control"></div>
        <div><label style="font-weight:600">Status</label>
          <select name="status" id="ir-topic-status" class="form-control">
            <option value="auto">Auto (by date)</option><option value="completed">Completed</option>
            <option value="current">Now running</option><option value="upcoming">Upcoming</option>
          </select></div>
        <div><label style="font-weight:600">Order</label><input type="number" name="sort_order" id="ir-topic-order" class="form-control" value="0"></div>
      </div>
      <label style="font-weight:600;margin-top:12px">Description</label>
      <textarea name="description" id="ir-topic-desc" rows="2" class="form-control" placeholder="What will be learned / done in this topic"></textarea>
      <button type="submit" class="btn" style="margin-top:14px;background:#0000FE;color:#ffffff;font-weight:600;border-radius:8px;padding:10px 22px">Save topic</button>
      <button type="button" id="ir-topic-reset" class="btn" style="margin-top:14px;border:1px solid #d0d5dd;background:#ffffff;border-radius:8px;padding:10px 18px">Clear</button>
    <?php echo form_close(); ?>

    <?php foreach($roadmap as $dept): ?>
    <h6 style="font-weight:700;margin:24px 0 8px"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?php echo $esc($dept->color); ?>;margin-right:7px"></span><?php echo $esc($dept->name); ?> topics</h6>
    <?php if(!$dept->topics): ?><p style="color:#667085;font-size:13px">No topics yet.</p><?php endif; ?>
    <?php foreach($dept->topics as $t): ?>
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;border-bottom:1px solid #f2f4f7;padding:9px 0">
        <div><strong style="font-size:14px"><?php echo $esc($t->title); ?></strong>
          <span style="color:#98a2b3;font-size:12px"> <?php echo $esc($t->start_date); ?> – <?php echo $esc($t->end_date); ?> · <?php echo $esc($t->effective_status); ?><?php echo $t->status!=='auto'?' (manual)':''; ?></span></div>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn btn-sm ir-edit-topic" style="border:1px solid #d0d5dd;background:#ffffff;border-radius:6px"
            data-id="<?php echo (int)$t->id; ?>" data-dept="<?php echo (int)$dept->id; ?>" data-title="<?php echo $esc($t->title); ?>"
            data-desc="<?php echo $esc($t->description); ?>" data-start="<?php echo $esc($t->start_date); ?>" data-end="<?php echo $esc($t->end_date); ?>"
            data-status="<?php echo $esc($t->status); ?>" data-order="<?php echo (int)$t->sort_order; ?>">Edit</button>
          <?php echo form_open(get_uri('intern_roadmap/delete_topic'),array('class'=>'ir-confirm-form','data-confirm'=>'Delete this roadmap topic?')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$t->id; ?>">
            <button type="submit" class="btn btn-sm" style="border:1px solid #fecdca;background:#ffffff;color:#b42318;border-radius:6px">Delete</button>
          <?php echo form_close(); ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php endforeach; ?>

    <h6 style="font-weight:700;margin:26px 0 10px">Add / edit department</h6>
    <?php echo form_open(get_uri('intern_roadmap/save_department'),array('id'=>'ir-dept-form')); ?>
      <input type="hidden" name="id" id="ir-dept-id" value="">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
        <div><label style="font-weight:600">Name</label><input name="name" id="ir-dept-name" required class="form-control" placeholder="DevOps"></div>
        <div><label style="font-weight:600">Colour</label><input type="color" name="color" id="ir-dept-color" class="form-control" value="#0000FE" style="height:38px;padding:4px"></div>
        <div><label style="font-weight:600">Order</label><input type="number" name="sort_order" id="ir-dept-order" class="form-control" value="0"></div>
        <div><label style="font-weight:600">Description</label><input name="description" id="ir-dept-desc" class="form-control"></div>
      </div>
      <button type="submit" class="btn" style="margin-top:14px;background:#101828;color:#ffffff;font-weight:600;border-radius:8px;padding:10px 22px">Save department</button>
      <button type="button" id="ir-dept-reset" class="btn" style="margin-top:14px;border:1px solid #d0d5dd;background:#ffffff;border-radius:8px;padding:10px 18px">Clear</button>
    <?php echo form_close(); ?>
    <?php foreach($roadmap as $dept): ?>
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;border-bottom:1px solid #f2f4f7;padding:9px 0">
        <strong style="font-size:14px"><?php echo $esc($dept->name); ?></strong>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn btn-sm ir-edit-dept" style="border:1px solid #d0d5dd;background:#ffffff;border-radius:6px"
            data-id="<?php echo (int)$dept->id; ?>" data-name="<?php echo $esc($dept->name); ?>" data-color="<?php echo $esc($dept->color); ?>"
            data-desc="<?php echo $esc($dept->description); ?>" data-order="<?php echo (int)$dept->sort_order; ?>">Edit</button>
          <?php echo form_open(get_uri('intern_roadmap/delete_department'),array('class'=>'ir-confirm-form','data-confirm'=>'Delete this department and all its topics?')); ?>
            <input type="hidden" name="id" value="<?php echo (int)$dept->id; ?>">
            <button type="submit" class="btn btn-sm" style="border:1px solid #fecdca;background:#ffffff;color:#b42318;border-radius:6px">Delete</button>
          <?php echo form_close(); ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</div>
<div id="ir-popup" style="display:none;position:fixed;inset:0;background:rgba(16,24,40,.55);z-index:10001;align-items:center;justify-content:center">
  <div style="background:#ffffff;border-radius:14px;max-width:400px;width:92%;padding:26px;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.25)">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#b42318" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:10px"><path d="M3 6h18"></path><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"></path><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path></svg>
    <h4 style="font-weight:700;margin-top:0">Are you sure?</h4>
    <p id="ir-popup-text" style="color:#667085"></p>
    <button id="ir-popup-yes" class="btn" style="background:#b42318;color:#ffffff;font-weight:600;border-radius:8px;padding:10px 24px;margin-right:8px">Yes, delete</button>
    <button id="ir-popup-no" class="btn" style="border:1px solid #d0d5dd;background:#ffffff;border-radius:8px;padding:10px 24px">Cancel</button>
  </div>
</div>
<script>
(function(){
  var pending=null,popup=document.getElementById('ir-popup');
  document.querySelectorAll('.ir-confirm-form').forEach(function(form){
    form.addEventListener('submit',function(ev){
      ev.preventDefault();pending=form;
      document.getElementById('ir-popup-text').textContent=form.getAttribute('data-confirm')||'';
      popup.style.display='flex';
    });
  });
  document.getElementById('ir-popup-yes').addEventListener('click',function(){popup.style.display='none';if(pending)pending.submit();});
  document.getElementById('ir-popup-no').addEventListener('click',function(){popup.style.display='none';pending=null;});
  function set(id,v){var el=document.getElementById(id);if(el)el.value=v||'';}
  document.querySelectorAll('.ir-edit-topic').forEach(function(btn){
    btn.addEventListener('click',function(){
      set('ir-topic-id',btn.getAttribute('data-id'));set('ir-topic-dept',btn.getAttribute('data-dept'));
      set('ir-topic-title',btn.getAttribute('data-title'));set('ir-topic-desc',btn.getAttribute('data-desc'));
      set('ir-topic-start',btn.getAttribute('data-start'));set('ir-topic-end',btn.getAttribute('data-end'));
      set('ir-topic-status',btn.getAttribute('data-status'));set('ir-topic-order',btn.getAttribute('data-order'));
      document.getElementById('ir-topic-form').scrollIntoView({behavior:'smooth',block:'center'});
    });
  });
  document.querySelectorAll('.ir-edit-dept').forEach(function(btn){
    btn.addEventListener('click',function(){
      set('ir-dept-id',btn.getAttribute('data-id'));set('ir-dept-name',btn.getAttribute('data-name'));
      set('ir-dept-color',btn.getAttribute('data-color'));set('ir-dept-desc',btn.getAttribute('data-desc'));
      set('ir-dept-order',btn.getAttribute('data-order'));
      document.getElementById('ir-dept-form').scrollIntoView({behavior:'smooth',block:'center'});
    });
  });
  var tr=document.getElementById('ir-topic-reset');if(tr)tr.addEventListener('click',function(){document.getElementById('ir-topic-form').reset();set('ir-topic-id','');});
  var dr=document.getElementById('ir-dept-reset');if(dr)dr.addEventListener('click',function(){document.getElementById('ir-dept-form').reset();set('ir-dept-id','');});
})();
</script>
