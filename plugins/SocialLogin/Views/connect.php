<?php
/** Connect step (second step after signup/signin). Flat solid colours. */
$esc = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$lang = function ($key, $fallback) {
    if (function_exists('app_lang')) { $v = app_lang($key); if ($v && $v !== 'default_lang.' . $key) { return $v; } }
    return $fallback;
};
$googleIcon = '<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.3 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.3 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>';
$facebookIcon = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#ffffff" d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5z"/></svg>';
$checkIcon = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#137333" d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo view('includes/head'); ?>
</head>

<body class="public-view signin-page">
    <div class="scrollable-page">
        <div class="form-signin">
            <div class="card bg-white mb15">
                <div class="card-header text-center">
                    <?php if (get_setting("show_logo_in_signin_page") === "yes") { ?>
                        <img class="p20 mw100p" src="<?php echo get_logo_url(); ?>" />
                    <?php } else { ?>
                        <h2><?php echo $esc($lang('connect_your_account', 'Connect your account')); ?></h2>
                    <?php } ?>
                </div>
                <div class="card-body p30 rounded-bottom">
                    <h4 class="text-center"><?php echo $esc($lang('connect_your_account', 'Connect your account')); ?></h4>
                    <p class="text-muted text-center"><?php echo $esc($lang('connect_account_hint', 'One last step: connect your Google or Facebook account so you can sign in with one click next time. The email must match your account email')); ?>
                    <strong><?php echo $esc($user->email); ?></strong>.</p>

                    <?php if (!empty($error)) { ?>
                        <div class="alert alert-danger" role="alert">
                            <i data-feather="alert-circle" class="icon-16"></i>
                            <?php echo $esc($error); ?>
                        </div>
                    <?php } ?>
                    <?php if (!empty($message)) { ?>
                        <div class="alert alert-success" role="alert">
                            <i data-feather="check-circle" class="icon-16"></i>
                            <?php echo $esc($message); ?>
                        </div>
                    <?php } ?>
                    <?php if (!$ready) { ?>
                        <p class="text-muted text-center"><?php echo $esc($lang('no_social_login_enabled', 'No social login is enabled right now.')); ?></p>
                    <?php } ?>

                    <?php foreach (array('google' => $googleIcon, 'facebook' => $facebookIcon) as $p => $icon) {
                        if (!in_array($p, $ready, true)) { continue; }
                        if (isset($links[$p])) { ?>
                            <div class="alert alert-success d-flex align-items-center" role="alert">
                                <?php echo $checkIcon; ?>
                                <span class="ml10"><strong><?php echo ucfirst($p); ?></strong> <?php echo $esc($lang('social_connected', 'social_connected')); ?> — <?php echo $esc($links[$p]->email); ?></span>
                            </div>
                        <?php } else { ?>
                            <div class="form-group">
                                <a class="w-100 btn btn-lg <?php echo $p === 'facebook' ? 'btn-primary' : 'btn-default'; ?> d-flex align-items-center justify-content-center" href="<?php echo $esc(get_uri('social_login/connect/' . $p)); ?>">
                                    <?php echo $icon; ?><span class="ml10"><?php echo $esc($lang('connect_with', 'Connect with')); ?> <?php echo ucfirst($p); ?></span>
                                </a>
                            </div>
                        <?php } } ?>

                    <?php if ($can_continue) { ?>
                        <a class="w-100 btn btn-lg btn-primary" href="<?php echo $esc(get_uri('dashboard/view')); ?>"><?php echo $esc($lang('continue_to_dashboard', 'Continue to dashboard')); ?></a>
                    <?php } elseif (!$require) { ?>
                        <div class="mt20 text-center"><?php echo anchor(get_uri('dashboard/view'), $esc($lang('skip_for_now', 'Skip for now'))); ?></div>
                    <?php } ?>
                </div>
            </div>
        </div>

        <?php echo view("includes/footer"); ?>
    </div>
</body>

</html>
