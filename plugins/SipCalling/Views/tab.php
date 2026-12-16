<?php $esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<div class="p15">
  <h4><span data-feather="phone-call" class="icon-16"></span> <?php echo app_lang('calling'); ?> — <?php echo $esc($name); ?></h4>
  <?php if ($phone) { ?>
    <p><?php echo app_lang('phone'); ?>: <strong><?php echo $esc($phone); ?></strong></p>
    <button type="button" class="btn btn-success"
      onclick="window.SipCalling&&SipCalling.dial(<?php echo $esc(json_encode($phone)); ?>,<?php echo $esc(json_encode($name)); ?>,<?php echo $esc(json_encode($context_type)); ?>,<?php echo (int) $context_id; ?>)">
      <span data-feather="phone" class="icon-16"></span> <?php echo app_lang('call'); ?> <?php echo $esc($phone); ?>
    </button>
  <?php } else { ?>
    <p class="text-muted"><?php echo app_lang('no_phone_number'); ?></p>
    <button type="button" class="btn btn-default" onclick="window.SipCalling&&SipCalling.open()"><?php echo app_lang('open_dial_pad'); ?></button>
  <?php } ?>

  <h5 class="mt20"><?php echo app_lang('call_history'); ?></h5>
  <?php if (!$logs) { ?><p class="text-muted"><?php echo app_lang('no_calls_yet'); ?></p><?php } else { ?>
  <div class="table-responsive"><table class="table table-striped">
    <thead><tr><th><?php echo app_lang('date'); ?></th><th><?php echo app_lang('direction'); ?></th>
    <th><?php echo app_lang('number'); ?></th><th><?php echo app_lang('status'); ?></th>
    <th><?php echo app_lang('duration'); ?></th><th><?php echo app_lang('call_note'); ?></th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l) { ?>
      <tr><td><?php echo $esc($l->started_at); ?></td>
      <td><?php echo $l->direction === 'inbound' ? app_lang('inbound') : app_lang('outbound'); ?></td>
      <td><?php echo $esc($l->number); ?></td><td><?php echo $esc(str_replace('_', ' ', $l->status)); ?></td>
      <td><?php echo $l->duration_seconds ? gmdate('i:s', (int) $l->duration_seconds) : '-'; ?></td>
      <td><?php echo $esc($l->note); ?></td></tr>
    <?php } ?>
    </tbody></table></div>
  <?php } ?>
</div>
<script>if(window.feather)feather.replace();</script>
