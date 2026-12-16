<?php $esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<div id="page-content" class="page-wrapper clearfix">
  <div class="card">
    <div class="card-header"><h4><span data-feather="phone-call" class="icon-16"></span> <?php echo app_lang('calling'); ?></h4></div>
    <div class="card-body">
      <p class="text-muted">
        <?php echo app_lang('calling_hint'); ?>
        <?php if (!empty($trunk['name']) || !empty($trunk['host'])) { ?>
          <br><?php echo app_lang('sip_trunk'); ?>: <strong><?php echo $esc($trunk['name'] ?: $trunk['host']); ?></strong>
          <?php if ($trunk['caller_id']) { ?> · <?php echo app_lang('caller_id'); ?>: <strong><?php echo $esc($trunk['caller_id']); ?></strong><?php } ?>
        <?php } ?>
      </p>
      <button type="button" class="btn btn-success" onclick="window.SipCalling&&SipCalling.open()">
        <span data-feather="phone" class="icon-16"></span> <?php echo app_lang('open_dial_pad'); ?>
      </button>
      <?php if (empty($trunk['websocket_url'])) { ?>
        <div class="alert alert-warning mt15"><?php echo app_lang('sip_websocket_missing'); ?></div>
      <?php } ?>
    </div>
  </div>

  <div class="card mt15">
    <div class="card-header"><h4><?php echo app_lang('call_history'); ?><?php echo $is_admin ? ' (' . app_lang('all_team') . ')' : ''; ?></h4></div>
    <div class="card-body">
      <?php if (!$logs) { ?><p class="text-muted"><?php echo app_lang('no_calls_yet'); ?></p><?php } else { ?>
      <div class="table-responsive"><table class="table table-striped">
        <thead><tr>
          <th><?php echo app_lang('date'); ?></th><th><?php echo app_lang('direction'); ?></th>
          <th><?php echo app_lang('number'); ?></th><th><?php echo app_lang('contact'); ?></th>
          <?php if ($is_admin) { ?><th><?php echo app_lang('agent'); ?></th><?php } ?>
          <th><?php echo app_lang('status'); ?></th><th><?php echo app_lang('duration'); ?></th>
          <th><?php echo app_lang('call_note'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($logs as $l) { ?>
          <tr>
            <td><?php echo $esc($l->started_at); ?></td>
            <td><?php echo $l->direction === 'inbound' ? app_lang('inbound') : app_lang('outbound'); ?></td>
            <td><a href="#" onclick="window.SipCalling&&SipCalling.dial('<?php echo $esc($l->number); ?>','<?php echo $esc(addslashes($l->contact_name)); ?>');return false;"><?php echo $esc($l->number); ?></a></td>
            <td><?php echo $esc($l->contact_name); ?></td>
            <?php if ($is_admin) { ?><td><?php echo $esc($l->agent_name); ?></td><?php } ?>
            <td><?php echo $esc(str_replace('_', ' ', $l->status)); ?></td>
            <td><?php echo $l->duration_seconds ? gmdate('i:s', (int) $l->duration_seconds) : '-'; ?></td>
            <td><?php echo $esc($l->note); ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table></div>
      <?php } ?>
    </div>
  </div>
</div>
