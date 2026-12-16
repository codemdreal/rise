<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}; ?>
<div id="page-content" class="page-wrapper clearfix">
<div style="max-width:760px;margin:0 auto;padding:8px 4px 40px">
  <h3 style="font-weight:700">Apply for Leave — Settings</h3>
  <p style="color:#667085">Team members apply from the left menu <strong>Apply for Leave</strong>. Admins, and members whose role has Leave permission for specific members, approve or reject with a message. Decisions use the existing leave notifications (in-app and email per Settings &gt; Notifications).</p>
  <?php if(!empty($message)): ?><div style="background:#ecfdf3;border:1px solid #abefc6;color:#067647;border-radius:8px;padding:12px 16px;margin-bottom:16px"><?php echo $esc($message); ?></div><?php endif; ?>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:20px">
    <?php echo form_open(get_uri('leave_apply_settings/save')); ?>
      <label style="display:block;margin-bottom:14px"><input type="checkbox" name="enabled" value="1" <?php echo $enabled?'checked':''; ?>> <strong>Enable Apply for Leave page</strong> for team members</label>
      <label style="display:block;margin-bottom:14px"><input type="checkbox" name="require_reject_message" value="1" <?php echo $require_reject?'checked':''; ?>> <strong>Require a message when rejecting</strong> (approval message is always optional)</label>
      <label style="display:block;margin-bottom:18px"><input type="checkbox" name="seed_types" value="1"> Add default leave types if missing (Casual, Sick, Earned)</label>
      <button type="submit" class="btn" style="background:#0000FE;color:#fff;font-weight:600;border-radius:8px;padding:10px 22px">Save settings</button>
    <?php echo form_close(); ?>
  </div>
  <div style="background:#fff;border:1px solid #eaecf0;border-radius:12px;padding:20px;margin-top:18px">
    <h5 style="font-weight:700;margin-top:0">Leave types</h5>
    <?php foreach($types as $t): ?><div style="padding:6px 0;border-bottom:1px solid #f2f4f7"><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?php echo $esc($t->color); ?>;margin-right:8px"></span><?php echo $esc($t->title); ?> <span style="color:#667085">(<?php echo $esc($t->status); ?>)</span></div><?php endforeach; ?>
    <p style="color:#667085;margin-top:12px">Manage types in Settings &gt; Leave types. Pending applications right now: <strong><?php echo (int)$pending; ?></strong>.</p>
    <p style="color:#667085">Who can approve: admins always; other members need Leave permission in their role (Settings &gt; Roles), either for all members or specific members. Nobody approves their own application.</p>
  </div>
</div>
</div>
