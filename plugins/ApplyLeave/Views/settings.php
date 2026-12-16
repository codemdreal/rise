<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$card='background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:20px;margin-top:18px';
$btn='background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px'; ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:860px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700">Apply for Leave — Settings</h3>
  <p style="color:#667085">Team members apply from the left menu <strong>Apply for Leave</strong>. Admins, and members whose role has Leave permission, approve or reject with a message.</p>
  <?php if(!empty($message)): ?><div style="background:#ecfdf3;border:1px solid #abefc6;color:#067647;border-radius:8px;padding:12px 16px;margin-bottom:16px"><?php echo $esc($message); ?></div><?php endif; ?>

  <div style="<?php echo $card; ?>;margin-top:0">
    <?php echo form_open(get_uri('leave_apply_settings/save')); ?>
      <label style="display:block;margin-bottom:14px"><input type="checkbox" name="enabled" value="1" <?php echo $enabled?'checked':''; ?>> <strong>Enable Apply for Leave page</strong> for team members</label>
      <label style="display:block;margin-bottom:14px"><input type="checkbox" name="require_reject_message" value="1" <?php echo $require_reject?'checked':''; ?>> <strong>Require a message when rejecting</strong></label>
      <label style="display:block;margin-bottom:18px"><input type="checkbox" name="seed_types" value="1"> Add default leave types if missing (Casual, Sick, Earned, Personal, Family, Emergency, Maternity, Paternity, Bereavement, Unpaid, Study/Exam, Other)</label>
      <button type="submit" class="btn" style="<?php echo $btn; ?>">Save settings</button>
    <?php echo form_close(); ?>
  </div>

  <div style="<?php echo $card; ?>">
    <h5 style="font-weight:700;margin-top:0">Leave allowance (maximum days)</h5>
    <p style="color:#667085">Blank = no limit. Per-person override wins over per-role. Per-type cap applies in addition. Used days count approved leave in the period.</p>
    <?php echo form_open(get_uri('leave_apply_settings/save_allowance')); ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
        <div><label style="font-weight:600">Period</label>
          <select name="period" class="form-control">
            <option value="year" <?php echo $period==='year'?'selected':''; ?>>Per year</option>
            <option value="month" <?php echo $period==='month'?'selected':''; ?>>Per month</option>
          </select></div>
        <div><label style="font-weight:600">When exceeding</label>
          <select name="mode" class="form-control">
            <option value="block" <?php echo $mode==='block'?'selected':''; ?>>Block apply / approve</option>
            <option value="warn" <?php echo $mode==='warn'?'selected':''; ?>>Warn only, allow</option>
          </select></div>
      </div>
      <h6 style="font-weight:700">Maximum days per role</h6>
      <?php foreach($roles as $r): ?>
        <div style="display:grid;grid-template-columns:1fr 160px;gap:10px;align-items:center;padding:6px 0;border-bottom:1px solid #f2f4f7">
          <span><?php echo $esc($r->title); ?></span>
          <input type="number" min="0" step="0.5" name="role_allowance[<?php echo (int)$r->id; ?>]" class="form-control" placeholder="No limit" value="<?php echo isset($role_allowance[(string)$r->id])?$esc($role_allowance[(string)$r->id]):''; ?>">
        </div>
      <?php endforeach; ?>
      <?php if(!$roles): ?><p style="color:#667085">No roles found.</p><?php endif; ?>

      <h6 style="font-weight:700;margin-top:18px">Maximum days per leave type (optional)</h6>
      <?php foreach($types as $t): ?>
        <div style="display:grid;grid-template-columns:1fr 160px;gap:10px;align-items:center;padding:6px 0;border-bottom:1px solid #f2f4f7">
          <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?php echo $esc($t->color); ?>;margin-right:8px"></span><?php echo $esc($t->title); ?></span>
          <input type="number" min="0" step="0.5" name="type_allowance[<?php echo (int)$t->id; ?>]" class="form-control" placeholder="No limit" value="<?php echo isset($type_allowance[(string)$t->id])?$esc($type_allowance[(string)$t->id]):''; ?>">
        </div>
      <?php endforeach; ?>

      <h6 style="font-weight:700;margin-top:18px">Per-person override</h6>
      <?php foreach($users as $u): ?>
        <div style="display:grid;grid-template-columns:1fr 160px;gap:10px;align-items:center;padding:6px 0;border-bottom:1px solid #f2f4f7">
          <span><?php echo $esc(trim($u->first_name.' '.$u->last_name)); ?></span>
          <input type="number" min="0" step="0.5" name="user_allowance[<?php echo (int)$u->id; ?>]" class="form-control" placeholder="Use role limit" value="<?php echo isset($user_allowance[(string)$u->id])?$esc($user_allowance[(string)$u->id]):''; ?>">
        </div>
      <?php endforeach; ?>
      <button type="submit" class="btn" style="<?php echo $btn; ?>;margin-top:16px">Save allowance</button>
    <?php echo form_close(); ?>
  </div>

  <div style="<?php echo $card; ?>">
    <h5 style="font-weight:700;margin-top:0">Leave types</h5>
    <?php foreach($types as $t): ?>
      <?php echo form_open(get_uri('leave_apply_settings/save_type'),array('style'=>'display:grid;grid-template-columns:1fr 70px 120px auto auto;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid #f2f4f7')); ?>
        <input type="hidden" name="id" value="<?php echo (int)$t->id; ?>">
        <input type="text" name="title" required class="form-control" value="<?php echo $esc($t->title); ?>">
        <input type="color" name="color" class="form-control" style="padding:2px" value="<?php echo $esc($t->color?:'#83c340'); ?>">
        <select name="status" class="form-control">
          <option value="active" <?php echo $t->status==='active'?'selected':''; ?>>Active</option>
          <option value="inactive" <?php echo $t->status!=='active'?'selected':''; ?>>Inactive</option>
        </select>
        <button type="submit" class="btn btn-sm" style="border:1px solid #d0d5dd;background:#fff;border-radius:6px">Save</button>
      <?php echo form_close(); ?>
      <?php echo form_open(get_uri('leave_apply_settings/delete_type'),array('style'=>'display:inline')); ?>
        <input type="hidden" name="id" value="<?php echo (int)$t->id; ?>">
        <button type="submit" class="btn btn-sm al-del-type" style="border:1px solid #fecdca;background:#fff;color:#b42318;border-radius:6px">Delete <?php echo $esc($t->title); ?></button>
      <?php echo form_close(); ?>
    <?php endforeach; ?>
    <h6 style="font-weight:700;margin-top:18px">Add leave type</h6>
    <?php echo form_open(get_uri('leave_apply_settings/save_type'),array('style'=>'display:grid;grid-template-columns:1fr 70px auto;gap:8px;align-items:center')); ?>
      <input type="text" name="title" required class="form-control" placeholder="e.g. Hajj Leave">
      <input type="color" name="color" class="form-control" style="padding:2px" value="#83c340">
      <button type="submit" class="btn" style="<?php echo $btn; ?>">Add type</button>
    <?php echo form_close(); ?>
    <p style="color:#667085;margin-top:12px">Pending applications right now: <strong><?php echo (int)$pending; ?></strong>. Who can approve: admins always; other members need Leave permission in their role (Settings &gt; Roles).</p>
  </div>
</div>
</div>
<div id="al-popup" style="display:none;position:fixed;inset:0;background:rgba(16,24,40,.55);z-index:9999;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:14px;max-width:400px;width:92%;padding:26px;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.25)">
    <h4 style="font-weight:700;margin-top:0">Delete this leave type?</h4>
    <p style="color:#667085">Existing applications keep their history.</p>
    <button id="al-popup-yes" class="btn" style="background:#b42318;color:#fff;font-weight:600;border-radius:8px;padding:10px 24px;margin-right:8px">Yes, delete</button>
    <button id="al-popup-no" class="btn" style="border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:10px 24px">Cancel</button>
  </div>
</div>
<script>
(function(){var f=null,popup=document.getElementById('al-popup');
document.querySelectorAll('.al-del-type').forEach(function(b){b.addEventListener('click',function(e){e.preventDefault();f=b.closest('form');popup.style.display='flex';});});
document.getElementById('al-popup-yes').addEventListener('click',function(){popup.style.display='none';if(f)f.submit();});
document.getElementById('al-popup-no').addEventListener('click',function(){popup.style.display='none';f=null;});})();
</script>
