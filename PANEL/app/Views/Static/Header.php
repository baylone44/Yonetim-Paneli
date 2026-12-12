<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
  <meta http-equiv="X-UA-Compatible" content="ie=edge"/>
  <title><?php require_once VIEWPATH.'Static/Title.php' ?> - <?=$ayarSiteAdi->setting_content?></title>
  <link href="<?=base_url('assets/css/tabler.min.css').'?'.versionKey?>" rel="stylesheet"/>
  <link href="<?=base_url('assets/css/tabler-vendors.min.css').'?'.versionKey?>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style id="panel-pro-boot">
  html body.panel-pro{font-family:"Outfit","Segoe UI",system-ui,sans-serif!important;letter-spacing:-.015em!important;color:#101828!important;background:#e8f0f4!important;background-attachment:fixed!important;outline:3px solid #0e7490!important;outline-offset:-3px!important}
  html body.panel-pro.theme-dark{color:#f2f4f7!important;background:#0a1018!important;outline-color:#22d3ee!important}
  html body.panel-pro .navbar{background:rgba(255,255,255,.95)!important;backdrop-filter:blur(14px)!important;border-bottom:2px solid #0e7490!important;box-shadow:0 12px 32px rgba(16,24,40,.08)!important;position:relative!important}
  html body.panel-pro.theme-dark .navbar{background:rgba(15,23,34,.95)!important;border-bottom-color:#22d3ee!important}
  html body.panel-pro .navbar:after{content:"";display:block;position:absolute;left:0;right:0;bottom:-2px;height:3px;background:linear-gradient(90deg,#0e7490,#b45309,#0891b2)!important}
  html body.panel-pro .navbar .nav-link{font-weight:600!important;border-radius:9px!important}
  html body.panel-pro .navbar .nav-link:hover{background:rgba(14,116,144,.14)!important;color:#155e75!important}
  html body.panel-pro .dropdown-menu{border-radius:14px!important;border:1px solid #e4e7ec!important;box-shadow:0 16px 40px rgba(16,24,40,.14)!important}
  html body.panel-pro .dropdown-item:hover{background:rgba(14,116,144,.12)!important;color:#155e75!important}
  html body.panel-pro .page-title{font-weight:800!important;letter-spacing:-.04em!important;font-size:1.7rem!important;color:#0e7490!important}
  html body.panel-pro .page-pretitle{color:#0e7490!important;text-transform:uppercase!important;letter-spacing:.14em!important;font-weight:700!important}
  html body.panel-pro .card,html body.panel-pro .ek-card,html body.panel-pro .md-card,html body.panel-pro .sk-card,html body.panel-pro .bas-card,html body.panel-pro .pe-card{background:#fff!important;border:1px solid #cfe0e8!important;border-radius:14px!important;box-shadow:0 12px 32px rgba(16,24,40,.08)!important}
  html body.panel-pro.theme-dark .card,html body.panel-pro.theme-dark .ek-card,html body.panel-pro.theme-dark .bas-card{background:#0f1722!important;border-color:#1f2a37!important}
  html body.panel-pro .card-header,html body.panel-pro .ek-head,html body.panel-pro .md-head{background:linear-gradient(180deg,#eef8fa,#fff)!important;border-bottom:1px solid #d7e8ee!important}
  html body.panel-pro .btn{border-radius:10px!important;font-weight:600!important}
  html body.panel-pro .btn-primary{background:#0e7490!important;border-color:#0e7490!important;color:#fff!important;box-shadow:0 8px 20px rgba(14,116,144,.35)!important}
  html body.panel-pro .btn-primary:hover{background:#155e75!important;border-color:#155e75!important;color:#fff!important}
  html body.panel-pro .btn-ek-orange,html body.panel-pro .btn-warning{background:#b45309!important;border-color:#b45309!important;color:#fff!important}
  html body.panel-pro .form-control,html body.panel-pro .form-select{border-radius:10px!important;border-color:#c9d4dc!important}
  html body.panel-pro .form-control:focus,html body.panel-pro .form-select:focus{border-color:#0e7490!important;box-shadow:0 0 0 4px rgba(14,116,144,.18)!important}
  html body.panel-pro .table thead th{text-transform:uppercase!important;font-size:.72rem!important;letter-spacing:.06em!important;color:#667085!important;font-weight:700!important;background:#eef6f8!important}
  html body.panel-pro .table tbody tr:hover{background:rgba(14,116,144,.1)!important}
  html body.panel-pro .nav-tabs .nav-link.active{color:#0e7490!important;box-shadow:inset 0 -2px 0 #0e7490!important;font-weight:700!important}
  html body.panel-pro .badge{border-radius:999px!important;font-weight:700!important}
  html body.panel-pro .modal-content{border-radius:14px!important;box-shadow:0 16px 40px rgba(16,24,40,.14)!important}
  </style>
  </style>
  <link rel="icon" href="<?=base_url('favicon.ico').'?'.versionKey?>">
  <?=$ayarJavascriptKodlari->setting_content?>
<style id="menu-row-fix2">
.navbar,.navbar .container-xl,.navbar-collapse,.navbar-nav{overflow:visible!important}
.navbar{position:relative!important;z-index:10000!important}
header.navbar{z-index:10050!important}
header.navbar .dropdown-menu{z-index:10060!important}
.page-wrapper,.page-body{position:relative!important;z-index:1!important}
.dropdown-menu{z-index:10001!important}
.nav-item.dropdown,.dropdown-menu-column,.dropdown-menu>.dropdown,.dropdown-menu>.dropend,.dropdown-menu>div,.dropdown-menu>li{position:relative!important}
.dropdown-menu .dropdown-menu{position:absolute!important;top:100%!important;left:0!important;right:auto!important;bottom:auto!important;transform:none!important;margin:.15rem 0 0!important;z-index:10002!important}
</style>
<link href="<?=base_url('assets/css/tema-saas.css').'?'.(is_file(FCPATH.'assets/css/tema-saas.css')?filemtime(FCPATH.'assets/css/tema-saas.css'):1)?>" rel="stylesheet"/>
<link href="<?=base_url('assets/css/komuta-merkezi.css').'?'.(is_file(FCPATH.'assets/css/komuta-merkezi.css')?filemtime(FCPATH.'assets/css/komuta-merkezi.css'):1)?>" rel="stylesheet"/>
</head>
<body class="panel-pro saas antialiased d-flex flex-column <?=get_cookie('karanlik_tema')=="acik"?'theme-dark':''?>" data-url="<?=base_url()?>">
  <header class="navbar navbar-expand-md navbar-light d-print-none">
    <div class="container-xl">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-menu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="navbar-brand d-none-navbar-horizontal pe-0 pe-md-3">
        <a href="<?=base_url('Anasayfa/Index')?>">
          <img src="<?=base_url('assets/img/logo.png').'?v='.@filemtime(FCPATH.'assets/img/logo.png')?>" width="110" height="32" alt="logo" class="navbar-brand-image">
        </a>
      </div>
      <?php if (IsAllowedViewModule('oyuncuArayabilsin')): ?>
        <form class="navbar-nav flex-row align-items-center OyuncuAra">
          <div class="w-50">
            <select class="form-select" name="user_column">
              <option value="id">ID</option>
              <option value="login" selected><?=lang('Genel.hesapAdi')?></option>
              <option value="mail"><?=lang('Genel.eposta')?></option>
              <?php if (IsAllowedViewModule('karakterDetayGorebilsin')): ?>
                <option value="name"><?=lang('Genel.karakterAdi')?></option>
              <?php endif; ?>
            </select>
          </div>
          <div class="w-50">
            <input type="text" class="form-control" autocomplete="off" name="user_search" placeholder="<?=lang('Genel.arama')?>" aria-label="<?=lang('Genel.arama')?>">
          </div>
          <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
          <button type="submit" class="btn btn-primary btn-sm px-2" style="height:36px;">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><circle cx="10" cy="10" r="7"></circle><line x1="21" y1="21" x2="15" y2="15"></line></svg>
          </button>
        </form>
      <?php endif; ?>
      <div class="navbar-nav flex-row order-md-last">
        <div class="nav-item d-none d-md-flex align-items-center me-3" id="panelSaat" title="Bilgisayar saati">
          <div style="line-height:1.15;text-align:right">
            <div id="psSaat" style="font-weight:800;font-size:1.05rem;font-variant-numeric:tabular-nums;letter-spacing:.02em">--:--:--</div>
            <div id="psTarih" class="text-muted" style="font-size:.72rem;font-weight:600;white-space:nowrap">&nbsp;</div>
          </div>
        </div>
        <script>
        (function(){
          var s=document.getElementById('psSaat'), t=document.getElementById('psTarih'); if(!s) return;
          function tick(){ var d=new Date();
            s.textContent=d.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
            t.textContent=d.toLocaleDateString('tr-TR',{day:'2-digit',month:'long',year:'numeric',weekday:'long'}); }
          tick(); setInterval(tick,1000);
        })();
        </script>
        <?php if (get_cookie('karanlik_tema')=="acik"): ?>
          <div class="nav-item dropdown d-flex me-2">
            <a href="<?=base_url('KaranlikTema/Kapat')?>" class="nav-link px-0">
              <svg xmlns="http://www.w3.org/2000/svg" class="icon text-yellow" style="width:28px;height:28px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="4" /><path d="M3 12h1m8 -9v1m8 8h1m-9 8v1m-6.4 -15.4l.7 .7m12.1 -.7l-.7 .7m0 11.4l.7 .7m-12.1 -.7l-.7 .7" /></svg>
            </a>
          </div>
        <?php else: ?>
          <div class="nav-item dropdown d-flex me-2">
            <a href="<?=base_url('KaranlikTema/Ac')?>" class="nav-link px-0">
              <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z" /></svg>
            </a>
          </div>
        <?php endif; ?>
        <?php if (IsAllowedViewModule('onBellekTemizleyebilsin')): ?>
          <div class="nav-item dropdown d-flex me-2">
            <a href="<?=base_url('OnBellekleriTemizle')?>" class="OnBellekleriTemizle nav-link px-0">
              <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="4" y1="7" x2="20" y2="7" /><line x1="10" y1="11" x2="10" y2="17" /><line x1="14" y1="11" x2="14" y2="17" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
            </a>
          </div>
        <?php endif; ?>
        <?php if (session('is_admin')): ?>
        <div class="nav-item d-flex me-3">
          <a href="<?=base_url('Anasayfa/Index')?>#bekleyenKart" class="nav-link px-0 position-relative" id="bekleyenRozetLink" title="Bekleyen işlemler (sunucuya gönderilmemiş değişiklikler)" aria-label="Bekleyen işlemler">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 7v5l3 3"/></svg>
            <?php $bekSayi = \App\Libraries\BekleyenIslem::Say(); ?>
            <span class="badge bg-orange position-absolute top-0 start-100 translate-middle <?=$bekSayi>0?'':'d-none'?>" id="bekleyenRozet" style="font-size:.65rem"><?=$bekSayi?></span>
          </a>
        </div>
        <script>
        (function(){
          var r=document.getElementById('bekleyenRozet'); if(!r) return;
          function yaz(n){ r.textContent=n; r.classList.toggle('d-none',!(n>0)); }
          window.addEventListener('bekleyen:sayi',function(e){ yaz(e.detail); });
          function cek(){ if(document.hidden) return;
            fetch('<?=base_url('Bekleyen/Sayi')?>',{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}})
              .then(function(x){return x.json();}).then(function(j){ if(j&&j.ok) yaz(j.sayi); }).catch(function(){}); }
          setInterval(cek,30000);
        })();
        </script>
        <?php endif; ?>
        <div class="nav-item dropdown d-flex me-3">
          <a href="javascript:void(0)" class="sonIslemKayitlariGetir nav-link px-0" data-bs-toggle="dropdown">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10 5a2 2 0 0 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6" /><path d="M9 17v1a3 3 0 0 0 6 0v-1" /></svg>
            <span class="islemKayitiSayisi badge bg-red d-none"></span>
          </a>
          <div class="dropdown-menu dropdown-menu-end dropdown-menu-card" style="width: 320px;">
            <div class="card islemKayitlari" style="max-height:475px;overflow-y:auto"></div>
            <hr class="m-0">
            <div class="card">
              <div class="card-body text-center">
                <a class="text-dark text-decoration-none" href="<?=base_url('IslemKayitlari/Index')?>"><?=lang('IslemKayitlari.sayfa.tumIslemKayitlari')?></a>
              </div>
            </div>
          </div>
        </div>
        <div class="nav-item dropdown">
          <a href="javascript:void(0)" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Menu">
            <span class="avatar avatar-sm avatar-rounded adminAvatar" style="background-image: url(<?=base_url('assets/img/avatar.png')?>)"></span>
            <div class="d-none d-xl-block ps-2">
              <div><?=$kullaniciBilgileri->user_name?></div>
            </div>
          </a>
          <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
            <a href="<?=base_url('Hesap/KullaniciAdi')?>" class="dropdown-item"><?=lang('Hesap.sayfa.hesabim')?></a>
            <div class="dropdown-divider"></div>
            <a href="<?=base_url('CikisYap')?>" class="dropdown-item"><?=lang('CikisYap.sayfa.cikisYap')?></a>
          </div>
        </div>
      </div>
    </div>
  </header>
  <?=view('Static/Menu')?>