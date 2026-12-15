<?php
/** OAuth error / denial page. Flat solid colours, compact. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $esc($title); ?> — Rise MCP</title>
<style>
  body{font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f4f5f7;color:#1c1e21;margin:0;padding:24px}
  .wrap{max-width:520px;margin:40px auto}
  .card{background:#fff;border:1px solid #dde1e6;border-radius:10px;padding:26px}
  h1{font-size:20px;margin:0 0 10px}
  p{font-size:14px;line-height:1.55;color:#374151;margin:0}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1><?php echo $esc($title); ?></h1>
    <p><?php echo $esc($message); ?></p>
  </div>
</div>
</body>
</html>
