<aside class="auth-brand" aria-hidden="true">
  <span class="auth-ring"></span><span class="auth-dots"></span>
  <span class="auth-plus" style="left:52px;top:210px">+</span><span class="auth-plus" style="right:120px;bottom:190px;color:#7c3aed">+</span>
  <div class="auth-brand-inner">
    <div><span class="auth-logo-chip"><?php if (get_setting("show_logo_in_signin_page") === "yes") { ?><img src="<?php echo get_logo_url(); ?>" alt="" /><?php } else { ?><span class="auth-logo-text"><?php echo get_setting("app_title") ? get_setting("app_title") : app_lang("dashboard"); ?></span><?php } ?></span></div>
    <p class="auth-eyebrow"><?php echo app_lang("auth_brand_eyebrow"); ?></p>
    <h2 class="auth-headline"><?php echo app_lang("auth_brand_headline"); ?></h2>
    <p class="auth-brand-sub"><?php echo app_lang("auth_brand_sub"); ?></p>
    <ul class="auth-features">
      <li><span class="auth-check"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><?php echo app_lang("auth_feature_projects"); ?></li>
      <li><span class="auth-check"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><?php echo app_lang("auth_feature_clients"); ?></li>
      <li><span class="auth-check"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><?php echo app_lang("auth_feature_invoices"); ?></li>
    </ul>
    <div class="auth-mock-wrap">
      <div class="auth-chip"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg> <?php echo app_lang("auth_mock_paid"); ?></div>
      <div class="auth-mock">
        <div class="auth-mock-head"><span class="auth-mock-title"><?php echo app_lang("dashboard"); ?></span><span class="auth-pill"><?php echo app_lang("auth_mock_today"); ?></span></div>
        <div class="auth-mock-row"><span class="auth-mock-ico" style="background:#7c3aed"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 4v5"/></svg></span><span><?php echo app_lang("projects"); ?><span class="auth-bar"><i style="width:82%"></i></span></span><span>82%</span></div>
        <div class="auth-mock-row"><span class="auth-mock-ico" style="background:#65a30d"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span><span><?php echo app_lang("tasks"); ?><span class="auth-bar lime"><i style="width:64%"></i></span></span><span>64%</span></div>
        <div class="auth-mock-row"><span class="auth-mock-ico" style="background:#d97706"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15h6"/></svg></span><span><?php echo app_lang("invoices"); ?><span class="auth-bar amber"><i style="width:91%"></i></span></span><span>91%</span></div>
      </div>
    </div>
  </div>
</aside>
