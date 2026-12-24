<?php $esc=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$opts=array('none'=>'No access','view'=>'View only','edit'=>'Edit','supervise'=>'Supervise');
$optColor=array('none'=>'#98a2b3','view'=>'#475467','edit'=>'#0000FE','supervise'=>'#027A48'); ?>
<?php foreach($rows as $rid=>$rname): $cur=$current[(int)$rid]??'none'; ?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid #f2f4f7">
  <span style="font-size:13.5px;font-weight:500;color:#1d2939"><?php echo $esc($rname); ?></span>
  <span style="display:inline-flex;align-items:center;gap:7px">
    <span style="width:9px;height:9px;border-radius:50%;background:<?php echo $optColor[$cur]; ?>;display:inline-block"></span>
    <select name="<?php echo $esc($field); ?>[<?php echo (int)$rid; ?>]" class="form-control" style="width:138px;height:34px;padding:4px 8px;font-size:13px;font-weight:600;color:<?php echo $optColor[$cur]; ?>">
      <?php foreach($opts as $v=>$label): ?><option value="<?php echo $v; ?>" <?php echo $cur===$v?'selected':''; ?>><?php echo $label; ?></option><?php endforeach; ?>
    </select>
  </span>
</div>
<?php endforeach; ?>
<?php if(!$rows): ?><div style="color:#98a2b3;font-size:13px;padding:6px 0">None found.</div><?php endif; ?>
