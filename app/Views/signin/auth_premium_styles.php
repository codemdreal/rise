<style>
/* Premium auth v2 — split screen, flat solid colours only (no gradients), scoped. */
body.auth-premium{background:#faf9fc;color:#17141f;margin:0}
.auth-premium *{box-sizing:border-box}
.auth-split{display:grid;grid-template-columns:minmax(440px,1.05fr) 1fr;min-height:100vh}
.auth-brand{position:relative;overflow:hidden;background:#160f2e;color:#fff;padding:44px 52px;display:flex;flex-direction:column}
.auth-brand:before{content:"";position:absolute;width:560px;height:560px;border:1px solid rgba(255,255,255,.14);border-radius:50%;right:-240px;top:-240px}
.auth-brand:after{content:"";position:absolute;width:340px;height:340px;border:1px solid rgba(200,241,105,.35);border-radius:50%;left:-170px;bottom:-150px}
.auth-dots{position:absolute;right:44px;bottom:44px;width:132px;height:84px;opacity:.5;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='22' height='22'%3E%3Ccircle cx='3' cy='3' r='3' fill='%237c3aed'/%3E%3C/svg%3E")}
.auth-ring{position:absolute;border-radius:50%;border:14px solid #7c3aed;width:120px;height:120px;right:70px;top:120px;opacity:.9}
.auth-plus{position:absolute;color:#c8f169;font-size:34px;font-weight:300;line-height:1}
.auth-brand-inner{position:relative;z-index:2;display:flex;flex-direction:column;min-height:100%}
.auth-logo-chip{display:inline-flex;align-items:center;background:#fff;border-radius:14px;padding:10px 16px;max-width:220px}
.auth-logo-chip img{max-height:38px;max-width:180px;width:auto;display:block}
.auth-logo-text{font-size:22px;font-weight:800;letter-spacing:-.03em;color:#17141f}
.auth-eyebrow{margin:52px 0 16px;color:#c8f169;font-size:12px;font-weight:800;letter-spacing:.18em;text-transform:uppercase}
.auth-headline{font-size:46px;line-height:1.06;letter-spacing:-.035em;font-weight:800;margin:0;max-width:520px}
.auth-headline em{font-style:normal;color:#c8f169}
.auth-brand-sub{color:#c9c3dd;font-size:16px;line-height:1.65;margin:18px 0 30px;max-width:480px}
.auth-features{list-style:none;padding:0;margin:0 0 36px;display:grid;gap:14px}
.auth-features li{display:flex;gap:12px;align-items:center;font-size:15px;font-weight:600}
.auth-check{width:26px;height:26px;flex:0 0 26px;border-radius:50%;background:#7c3aed;display:flex;align-items:center;justify-content:center;color:#fff}
.auth-mock-wrap{position:relative;margin-top:auto;max-width:470px}
.auth-mock{background:#fff;color:#17141f;border-radius:20px;padding:20px 22px;transform:rotate(-1.6deg);box-shadow:0 24px 50px rgba(0,0,0,.28);animation:authFloat 6s ease-in-out infinite}
.auth-mock-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
.auth-mock-title{font-weight:800;letter-spacing:-.02em}
.auth-pill{background:#ede9fe;color:#6d28d9;border-radius:999px;padding:4px 10px;font-size:11px;font-weight:800}
.auth-mock-row{display:grid;grid-template-columns:34px 1fr auto;gap:12px;align-items:center;padding:10px 0;border-top:1px solid #efedf4;font-size:13px;font-weight:600}
.auth-mock-ico{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff}
.auth-bar{height:6px;background:#eceaf2;border-radius:99px;margin-top:7px;overflow:hidden}
.auth-bar i{display:block;height:100%;background:#7c3aed;border-radius:99px}
.auth-bar.lime i{background:#65a30d}.auth-bar.amber i{background:#d97706}
.auth-chip{position:absolute;right:-18px;top:-24px;background:#c8f169;color:#1d2a05;border-radius:14px;padding:10px 14px;font-size:13px;font-weight:800;transform:rotate(3deg);box-shadow:0 14px 30px rgba(0,0,0,.25);display:flex;gap:8px;align-items:center;animation:authFloat 5s ease-in-out infinite reverse}
@keyframes authFloat{0%,100%{transform:translateY(0) rotate(-1.6deg)}50%{transform:translateY(-8px) rotate(-1.6deg)}}
.auth-chip{animation-name:authFloatChip}@keyframes authFloatChip{0%,100%{transform:translateY(0) rotate(3deg)}50%{transform:translateY(-7px) rotate(3deg)}}
.auth-main{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 28px 24px;position:relative}
.auth-mobile-brand{display:none}
.auth-premium .form-signin{width:100%;max-width:460px;margin:0 auto;animation:authUp .55s ease both}
@keyframes authUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.auth-premium .auth-card,.auth-premium .card{background:#fff;border:1px solid #e8e4f2;border-radius:24px;box-shadow:0 18px 45px rgba(22,15,46,.08);overflow:hidden;margin:0}
.auth-premium .auth-head,.auth-premium .card-header{background:#fff;border:none;padding:36px 38px 6px;text-align:left}
.auth-premium .auth-logo{display:none}
.auth-premium .auth-title,.auth-premium .form-signin-heading{font-size:30px;font-weight:800;letter-spacing:-.03em;margin:0;color:#17141f}
.auth-premium .auth-sub{margin:8px 0 0;color:#6f6a7d;font-size:14.5px;line-height:1.55}
.auth-premium .auth-body,.auth-premium #signup-box{padding:24px 38px 36px}
.auth-premium .auth-field,.auth-premium .form-group{margin-bottom:17px}
.auth-premium label{font-size:13px;font-weight:700;color:#332e42;margin-bottom:8px;display:block;padding:0}
.auth-premium .col-md-12{padding:0;width:100%}
.auth-premium .auth-label-row{display:flex;justify-content:space-between;align-items:baseline;gap:12px}
.auth-premium .auth-link,.auth-premium #signin_link a,.auth-premium .auth-foot a{color:#6d28d9;font-weight:700;text-decoration:none;font-size:13.5px}
.auth-premium .auth-link:hover,.auth-premium a:hover{text-decoration:underline}
.auth-premium .auth-input{position:relative}
.auth-premium .auth-icon{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#9b95ad;pointer-events:none;z-index:2}
.auth-premium .form-control{height:52px;border:1.5px solid #e1ddee;border-radius:14px;background:#f7f6fa;font-size:15px;color:#17141f;box-shadow:none;padding:12px 46px 12px 16px;width:100%;transition:border-color .18s,background .18s,box-shadow .18s}
.auth-premium .auth-input .form-control{padding-left:45px}
.auth-premium .form-control:focus{border-color:#7c3aed;background:#fff;box-shadow:0 0 0 4px #ede9fe;outline:none}
.auth-premium .form-control::placeholder{color:#aaa4ba}
.auth-premium .auth-eye{position:absolute;right:7px;top:50%;transform:translateY(-50%);background:none;border:none;padding:9px;cursor:pointer;color:#9b95ad;display:flex;border-radius:10px;z-index:2}
.auth-premium .auth-eye:hover,.auth-premium .auth-eye.is-on{color:#6d28d9;background:#f3efff}
.auth-premium .auth-btn,.auth-premium .btn-primary,.auth-premium .btn-default{height:52px;background:#6d28d9;border:1.5px solid #6d28d9;color:#fff;border-radius:14px;font-size:15.5px;font-weight:800;width:100%;display:flex;align-items:center;justify-content:center;gap:9px;transition:background .18s,transform .18s;margin-top:6px;text-decoration:none}
.auth-premium .auth-btn:hover,.auth-premium .btn-primary:hover{background:#5b21b6;border-color:#5b21b6;color:#fff;transform:translateY(-1px)}
.auth-premium .btn-default{background:#fff;color:#6d28d9}
.auth-premium .auth-btn svg{transition:transform .18s}.auth-premium .auth-btn:hover svg{transform:translateX(3px)}
.auth-premium .auth-alert,.auth-premium .alert{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:14px;padding:12px 15px;font-size:14px;margin-bottom:17px}
.auth-premium .auth-alert-row{display:flex;gap:8px;align-items:center}
.auth-premium label.error{color:#dc2626;font-size:13px;margin-top:7px}
.auth-premium .form-control.error{border-color:#dc2626;background:#fff7f7}
.auth-premium .auth-foot,.auth-premium #signin_link{text-align:center;margin:20px 0 0;color:#6f6a7d;font-size:14px}
.auth-premium .auth-strength{display:flex;gap:5px;margin-top:9px}.auth-premium .auth-strength i{height:5px;flex:1;border-radius:99px;background:#e8e4f2;transition:background .2s}
.auth-premium .auth-strength.s1 i:nth-child(1){background:#dc2626}.auth-premium .auth-strength.s2 i:nth-child(-n+2){background:#d97706}
.auth-premium .auth-strength.s3 i:nth-child(-n+3){background:#65a30d}.auth-premium .auth-strength.s4 i{background:#16a34a}
.auth-premium a[href*="social_login/"]{border-radius:14px!important;height:52px!important;display:flex!important;align-items:center;justify-content:center;gap:10px;font-weight:700;border:1.5px solid #e1ddee!important;background:#fff!important;color:#17141f!important;margin-top:12px;text-decoration:none;transition:border-color .18s,transform .18s}
.auth-premium a[href*="social_login/"]:hover{border-color:#7c3aed!important;transform:translateY(-1px);text-decoration:none}
.auth-premium .signup-result-icon{width:64px;height:64px;margin:8px auto 18px;border-radius:20px;background:#ede9fe;color:#6d28d9;display:flex;align-items:center;justify-content:center}
.auth-premium .signup-result-icon.success{background:#ecfccb;color:#4d7c0f}
.auth-premium .signup-result-heading{font-size:24px;font-weight:800;letter-spacing:-.02em}
.auth-premium .signup-result-message,.auth-premium .signup-result-note{color:#6f6a7d;line-height:1.6}
.auth-premium .footer,.auth-premium footer{text-align:center;color:#aaa4ba;font-size:12.5px;margin-top:22px}
.auth-premium .form-check-input{width:18px;height:18px;accent-color:#6d28d9}
@media(max-width:991px){.auth-split{grid-template-columns:1fr}.auth-brand{display:none}.auth-main{padding:28px 16px 20px;justify-content:flex-start}
.auth-mobile-brand{display:flex;align-items:center;gap:12px;width:100%;max-width:460px;margin:6px auto 20px}
.auth-mobile-mark{width:44px;height:44px;border-radius:13px;background:#160f2e;color:#c8f169;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:19px}
.auth-mobile-brand b{font-size:17px;letter-spacing:-.02em}.auth-mobile-brand span{display:block;color:#6f6a7d;font-size:12.5px}}
@media(max-width:520px){.auth-premium .auth-head,.auth-premium .card-header{padding:28px 24px 4px}.auth-premium .auth-body,.auth-premium #signup-box{padding:20px 24px 28px}.auth-premium .auth-title{font-size:26px}}
@media(prefers-reduced-motion:reduce){.auth-premium *{animation:none!important;transition:none!important}}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('[data-auth-eye]').forEach(function(btn){
    btn.addEventListener('click',function(){var i=document.getElementById(btn.getAttribute('data-auth-eye'));if(!i)return;var show=i.type==='password';i.type=show?'text':'password';btn.classList.toggle('is-on',show);i.focus();});
  });
  document.querySelectorAll('[data-auth-strength]').forEach(function(input){
    var meter=document.createElement('div');meter.className='auth-strength';meter.innerHTML='<i></i><i></i><i></i><i></i>';
    input.closest('.auth-input,.form-group').appendChild(meter);
    input.addEventListener('input',function(){var v=input.value,s=0;if(v.length>=6)s++;if(v.length>=10)s++;if(/[A-Z]/.test(v)&&/[a-z]/.test(v))s++;if(/\d/.test(v)&&/[^A-Za-z0-9]/.test(v))s++;meter.className='auth-strength s'+(v?s:0);});
  });
});
</script>
