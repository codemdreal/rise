<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:1080px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700;margin:6px 0 4px">Apply for Leave</h3>
  <p style="color:#667085;margin-bottom:18px">Apply for leave, track your applications<?php if($is_approver): ?>, and approve or reject applications with a message<?php endif; ?>.</p>
  <?php if(!empty($message)): ?><div style="background:#ecfdf3;border:1px solid #abefc6;color:#067647;border-radius:8px;padding:12px 16px;margin-bottom:16px"><?php echo $esc($message); ?></div><?php endif; ?>

  <?php if(isset($balance)): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:16px 20px;margin-bottom:18px;display:flex;gap:28px;flex-wrap:wrap">
    <div><div style="color:#667085;font-size:13px">Allowance (this <?php echo $esc($balance['period']); ?>)</div><strong style="font-size:20px"><?php echo $balance['allowance']===null?'No limit':$esc(rtrim(rtrim((string)$balance['allowance'],'0'),'.')).' day(s)'; ?></strong></div>
    <div><div style="color:#667085;font-size:13px">Used (approved)</div><strong style="font-size:20px"><?php echo $esc(rtrim(rtrim((string)$balance['used'],'0'),'.')); ?></strong></div>
    <div><div style="color:#667085;font-size:13px">Pending</div><strong style="font-size:20px"><?php echo $esc(rtrim(rtrim((string)$balance['pending'],'0'),'.')); ?></strong></div>
    <div><div style="color:#667085;font-size:13px">Remaining</div><strong style="font-size:20px;color:#067647"><?php echo $balance['remaining']===null?'—':$esc(rtrim(rtrim((string)$balance['remaining'],'0'),'.')); ?></strong></div>
  </div>
  <?php endif; ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;align-items:start">
    <div style="background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:20px">
      <h5 style="font-weight:700;margin-top:0">New application</h5>
      <?php echo form_open(get_uri('leave_apply/apply'),array('id'=>'al-apply-form')); ?>
        <label style="font-weight:600">Leave type</label>
        <select name="leave_type_id" required class="form-control" style="margin-bottom:12px">
          <option value="">Select</option>
          <?php foreach($types as $t): ?><option value="<?php echo (int)$t->id; ?>"><?php echo $esc($t->title); ?></option><?php endforeach; ?>
        </select>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div><label style="font-weight:600">Start date</label><input type="date" name="start_date" required class="form-control"></div>
          <div><label style="font-weight:600">End date</label><input type="date" name="end_date" class="form-control"></div>
        </div>
        <label style="font-weight:600;margin-top:12px">Reason</label>
        <textarea name="reason" required rows="4" class="form-control" placeholder="Why do you need this leave?"></textarea>
        <button type="submit" class="btn" style="margin-top:16px;background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Submit application</button>
      <?php echo form_close(); ?>
    </div>

    <div style="background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:20px">
      <h5 style="font-weight:700;margin-top:0">My applications</h5>
      <?php if(!$mine): ?><p style="color:#667085">No applications yet.</p><?php endif; ?>
      <?php foreach($mine as $r): ?>
        <div style="border-bottom:1px solid #f2f4f7;padding:10px 0">
          <strong><?php echo $esc($r->leave_type_title); ?></strong>
          <span style="float:right;font-weight:700;color:<?php echo $r->status==='approved'?'#067647':($r->status==='rejected'?'#b42318':'#b54708'); ?>"><?php echo $esc(ucfirst($r->status)); ?></span><br>
          <span style="color:#667085"><?php echo $esc($r->start_date); ?> to <?php echo $esc($r->end_date); ?> (<?php echo $esc(rtrim(rtrim((string)$r->total_days,'0'),'.')); ?> day(s))</span><br>
          <span><?php echo $esc($r->reason); ?></span>
          <?php if($r->status==='approved'&&!empty($r->approval_message)): ?><br><span style="color:#067647">Approver message: <?php echo $esc($r->approval_message); ?></span><?php endif; ?>
          <?php if($r->status==='rejected'&&!empty($r->rejection_reason)): ?><br><span style="color:#b42318">Reason for rejection: <?php echo $esc($r->rejection_reason); ?></span><?php endif; ?>
          <?php if($r->status==='pending'): ?>
            <?php echo form_open(get_uri('leave_apply/cancel'),array('style'=>'display:inline')); ?>
              <input type="hidden" name="id" value="<?php echo (int)$r->id; ?>">
              <button type="submit" class="btn btn-sm" style="margin-top:6px;border:1px solid #d0d5dd;border-radius:6px;background:#fff">Cancel</button>
            <?php echo form_close(); ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if($is_approver): ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:20px;margin-top:18px">
    <h5 style="font-weight:700;margin-top:0">Pending approval (<?php echo count($pending); ?>)</h5>
    <?php if(!$pending): ?><p style="color:#667085">Nothing waiting for your decision.</p><?php endif; ?>
    <?php foreach($pending as $r): ?>
      <div style="border-bottom:1px solid #f2f4f7;padding:14px 0">
        <strong><?php echo $esc($r->applicant_name); ?></strong> — <?php echo $esc($r->leave_type_title); ?><br>
        <span style="color:#667085"><?php echo $esc($r->start_date); ?> to <?php echo $esc($r->end_date); ?> (<?php echo $esc(rtrim(rtrim((string)$r->total_days,'0'),'.')); ?> day(s))</span><br>
        <span><?php echo $esc($r->reason); ?></span>
        <?php echo form_open(get_uri('leave_apply/decide'),array('class'=>'al-decide-form','style'=>'margin-top:10px')); ?>
          <input type="hidden" name="id" value="<?php echo (int)$r->id; ?>">
          <input type="hidden" name="status" value="">
          <textarea name="message" rows="2" class="form-control" placeholder="Message to the applicant<?php echo $require_reject?' (required when rejecting)':' (optional)'; ?>"></textarea>
          <button type="button" class="btn al-decide" data-status="approved" style="margin-top:10px;background:#067647;color:#fff;font-weight:600;border-radius:8px;padding:9px 20px">Approve</button>
          <button type="button" class="btn al-decide" data-status="rejected" style="margin-top:10px;background:#b42318;color:#fff;font-weight:600;border-radius:8px;padding:9px 20px">Reject</button>
        <?php echo form_close(); ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</div>
<div id="al-popup" style="display:none;position:fixed;inset:0;background:rgba(16,24,40,.55);z-index:9999;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:14px;max-width:400px;width:92%;padding:26px;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.25)">
    <h4 id="al-popup-title" style="font-weight:700;margin-top:0"></h4>
    <p id="al-popup-text" style="color:#667085"></p>
    <button id="al-popup-yes" class="btn" style="color:#fff;font-weight:600;border-radius:8px;padding:10px 24px;margin-right:8px">Yes, continue</button>
    <button id="al-popup-no" class="btn" style="border:1px solid #d0d5dd;background:#fff;border-radius:8px;padding:10px 24px">Cancel</button>
  </div>
</div>
<script>
(function(){
  var pendingForm=null;
  var popup=document.getElementById('al-popup');
  document.querySelectorAll('.al-decide').forEach(function(btn){
    btn.addEventListener('click',function(){
      var form=btn.closest('form');var status=btn.getAttribute('data-status');
      var msg=form.querySelector('textarea[name=message]').value.trim();
      if(status==='rejected'&&<?php echo $require_reject?'true':'false'; ?>&&!msg){
        document.getElementById('al-popup-title').textContent='Message required';
        document.getElementById('al-popup-text').textContent='Please write a message for the applicant before rejecting.';
        document.getElementById('al-popup-yes').style.display='none';
        document.getElementById('al-popup-no').textContent='OK';
        popup.style.display='flex';pendingForm=null;return;
      }
      form.querySelector('input[name=status]').value=status;pendingForm=form;
      document.getElementById('al-popup-title').textContent=status==='approved'?'Approve this leave?':'Reject this leave?';
      document.getElementById('al-popup-text').textContent='The applicant will be notified'+(msg?' with your message.':'.');
      var yes=document.getElementById('al-popup-yes');yes.style.display='';yes.style.background=status==='approved'?'#067647':'#b42318';
      document.getElementById('al-popup-no').textContent='Cancel';
      popup.style.display='flex';
    });
  });
  document.getElementById('al-popup-yes').addEventListener('click',function(){popup.style.display='none';if(pendingForm)pendingForm.submit();});
  document.getElementById('al-popup-no').addEventListener('click',function(){popup.style.display='none';pendingForm=null;});
})();
</script>
