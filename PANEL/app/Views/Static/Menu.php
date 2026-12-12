<div class="navbar-expand-md">
  <div class="collapse navbar-collapse" id="navbar-menu">
    <a class="saas-brand" href="<?=base_url('Anasayfa/Index')?>"><?php if (is_file(FCPATH.'assets/img/logo.png')): ?><img class="saas-logo-img" src="<?=base_url('assets/img/logo.png')?>?v=<?=@filemtime(FCPATH.'assets/img/logo.png')?>" alt="logo"><?php else: ?><span class="saas-logo">M2</span><?php endif; ?><span><small>Yönetim Paneli</small></span></a>
    <div class="navbar navbar-light">
      <div class="container-xl">
        <ul class="navbar-nav">
          <li class="nav-item <?=WebTitle('Anasayfa')?'active':false?>">
            <a class="nav-link" href="<?=base_url('Anasayfa/Index')?>" >
              <span class="nav-link-icon d-inline-block">
                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><polyline points="5 12 3 12 12 3 21 12 19 12" /><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7" /><path d="M9 21v-6a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v6" /></svg>
              </span>
              <span class="nav-link-title">
                <?=lang('Anasayfa.sayfa.anasayfa')?>
              </span>
            </a>
          </li>
<?php ob_start(); ?>
                <?php if (IsAllowedViewModule('gmGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('GM/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="9" cy="7" r="4" /><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /><path d="M21 21v-2a4 4 0 0 0 -3 -3.85" /></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('GM.sayfa.gm')?>
                    </span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('hesapKayitGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('HesapKayit/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0" /><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" /><path d="M15 8h6" /><path d="M18 5v6" /></svg>
                    </span>
                    <span class="nav-link-title">Hesap Kayit</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('yasaklarGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Yasaklar/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="9"/><line x1="5.7" y1="5.7" x2="18.3" y2="18.3"/></svg>
                    </span>
                    <span class="nav-link-title">Yasaklar</span>
                  </a>
                <?php endif; ?>
          <?php if (
            IsAllowedViewModule('bootKayitGorebilsin')
            || IsAllowedViewModule('gmKomutKayitGorebilsin')
            || IsAllowedViewModule('nesneKayitlariGorebilsin')
            || IsAllowedViewModule('levelKayitlariGorebilsin')
            || IsAllowedViewModule('pazarKayitlariGorebilsin')
            ): ?>
            <div class="dropend"><a class="dropdown-item dropdown-toggle" href="#mkayit" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false"><?=lang('Kayitlar.sayfa.kayitlar')?></a><div class="dropdown-menu">
                <?php if (IsAllowedViewModule('bootKayitGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Kayitlar/Boot')?>" >
                    <?=lang('Kayitlar.sayfa.bootKayitlari')?>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('gmKomutKayitGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Kayitlar/GM')?>" >
                    <?=lang('Kayitlar.sayfa.gmKomutKayitlari')?>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('nesneKayitlariGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Kayitlar/NesneMarket')?>" >
                    <?=lang('Kayitlar.sayfa.nesneMarketKayitlari')?>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('levelKayitlariGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Kayitlar/Level')?>" >
                    <?=lang('Kayitlar.sayfa.levelKayitlari')?>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('pazarKayitlariGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Kayitlar/Pazar')?>" >
                    <?=lang('Kayitlar.sayfa.pazarKayitlari')?>
                  </a>
                <?php endif; ?>
              </div></div>
          <?php endif; ?>
<?php $__grp = ob_get_clean(); if (strpos($__grp, '<a ') !== false): ?>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="javascript:void(0)" data-bs-toggle="dropdown" role="button" aria-expanded="false">
<span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg></span>
<span class="nav-link-title">Hesap Yönetimi</span>
</a>
<div class="dropdown-menu">
<?=$__grp?>
</div>
</li>
<?php endif; ?>
<?php if (IsAllowedViewModule('baslangicGorebilsin')): ?>
<li class="nav-item <?=WebTitle('Baslangic')?'active':false?>">
  <a class="nav-link" href="<?=base_url('Baslangic/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12v9"/><path d="M12 12l-8 -4.5"/></svg>
                    </span>
                    <span class="nav-link-title">Karakter Başlangıç Eşyaları</span>
                  </a>
</li>
<?php endif; ?>
<?php if (IsAllowedViewModule('botGorebilsin')): ?>
<li class="nav-item <?=WebTitle('Bot')?'active':false?>">
  <a class="nav-link" href="<?=base_url('Bot/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 4m0 2a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v4a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2z"/><path d="M12 2v2"/><path d="M9 12v9"/><path d="M15 12v9"/><path d="M5 16l4 -2"/><path d="M15 14l4 2"/><path d="M9 18h6"/><path d="M10 8v.01"/><path d="M14 8v.01"/></svg>
                    </span>
                    <span class="nav-link-title">Bot Oyuncu</span>
                  </a>
</li>
<?php endif; ?>
<?php ob_start(); ?>
          <?php if (
            IsAllowedViewModule('esyaGorebilsin')
            || IsAllowedViewModule('esyaArayabilsin')
            ): ?>
            <div class="dropend"><a class="dropdown-item dropdown-toggle" href="#mesya" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false"><?=lang('Esya.sayfa.esyaYonetimi')?></a><div class="dropdown-menu">
                <?php if (IsAllowedViewModule('esyaGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Esya/Index')?>" >
                    <?=lang('Esya.sayfa.esyalar')?>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('esyaArayabilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Esya/Ara')?>" >
                    <?=lang('Esya.sayfa.ara')?>
                  </a>
                <?php endif; ?>
              </div></div>
          <?php endif; ?>
          <?php if (IsAllowedViewModule('canavarGorebilsin') || session('is_admin') || IsAllowedViewModule('mobDropGorebilsin') || IsAllowedViewModule('rankDropGorebilsin')): ?>
            <div class="dropend"><a class="dropdown-item dropdown-toggle" href="#mcanavar" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false"><?=lang('Canavar.sayfa.canavarlar')?></a><div class="dropdown-menu">
                <?php if (IsAllowedViewModule('canavarGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Canavar/Index')?>">
                    <span class="nav-link-title">Canavar Listesi</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('bossDuyuruGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('BossDuyuru/Index')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 8a3 3 0 0 1 0 6"/><path d="M10 8v11a1 1 0 0 1 -1 1h-1a1 1 0 0 1 -1 -1v-5"/><path d="M12 8l4.5 -3.8a.9 .9 0 0 1 1.5 .7v12.2a.9 .9 0 0 1 -1.5 .7l-4.5 -3.8h-8a1 1 0 0 1 -1 -1v-4a1 1 0 0 1 1 -1h8"/></svg></span>
                    <span class="nav-link-title">Boss Duyuru Yönetimi</span>
                  </a>
                <?php endif; ?>
              </div></div>
          <?php endif; ?>
                <?php if (session('is_admin')): ?>
                  <a class="dropdown-item" href="<?=base_url('OyunKonsepti/Index')?>">
                    <span class="nav-link-title">Oyun Yapısı &amp; Drop Dönüştürücü</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('metinYonetimiGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('MetinYonetimi/Index')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/></svg></span>
                    <span class="nav-link-title">Metin Yönetimi</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('efsunYonetimiGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('EfsunYonetimi/Index')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/></svg></span>
                    <span class="nav-link-title">Efsun Yönetimi</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('esyaGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('SebnemIksir/Index')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 3h6"/><path d="M10 3v5l-4.5 9a3 3 0 0 0 2.7 4h7.6a3 3 0 0 0 2.7 -4l-4.5 -9v-5"/><path d="M7 15h10"/></svg></span>
                    <span class="nav-link-title">Şebnem &amp; İksir Yönetimi</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('yukseltmeGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Yukseltme/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><rect x="4" y="4" width="16" height="16" rx="2"></rect><line x1="9" y1="12" x2="15" y2="12"></line><line x1="12" y1="9" x2="12" y2="15"></line></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('Yukseltme.sayfa.yukseltme')?>
                    </span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('balikcilikGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Balikcilik/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" /><circle cx="12" cy="12" r="3" /></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('Balikcilik.sayfa.balikcilik')?>
                    </span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('carkGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Cark/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" /><circle cx="12" cy="12" r="3" /></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('Cark.sayfa.cark')?>
                    </span>
                  </a>
                <?php endif; ?>
<?php if (IsAllowedViewModule('biyologGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Biyolog/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 3h6l-1 7l3 5a3 3 0 0 1 -2.6 4.5h-4.8a3 3 0 0 1 -2.6 -4.5l3 -5z"/><path d="M8 3h8"/></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('Biyolog.sayfa.biyolog')?>
                    </span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('npcGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('NPC/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" /><circle cx="12" cy="12" r="3" /></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('NPC.sayfa.npc')?>
                    </span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('sandikIcerikGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('SandikIcerik/Index')?>"><span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 4l-4 4h16l-4 -4z"/><path d="M4 8v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-10"/><path d="M10 12h4"/></svg></span>
                    <span class="nav-link-title">Sandik Icerikleri</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin')): ?>
                  <a class="dropdown-item" href="<?=base_url('HaritaYonetimi/Index')?>"><span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7l6 -3l6 3l6 -3v13l-6 3l-6 -3l-6 3v-13"/><path d="M9 4v13"/><path d="M15 7v13"/></svg></span>
                    <span class="nav-link-title">Harita Yonetimi</span>
                  </a>
                <?php endif; ?>
                                <?php if (session('is_admin') || IsAllowedViewModule('isinlanmaYuzuguGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('IsinlanmaYuzugu/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z"/></svg>
                    </span>
                    <span class="nav-link-title">Isinlanma Yuzugu</span>
                  </a>
                <?php endif; ?>
<?php $__grp = ob_get_clean(); if (strpos($__grp, '<a ') !== false): ?>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="javascript:void(0)" data-bs-toggle="dropdown" role="button" aria-expanded="false">
<span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M21 16.008v-8.018a1.98 1.98 0 0 0 -1 -1.717l-7 -4.008a2.016 2.016 0 0 0 -2 0l-7 4.008c-.619 .355 -1 1.01 -1 1.718v8.018c0 .709 .381 1.363 1 1.717l7 4.008a2.016 2.016 0 0 0 2 0l7 -4.008c.619 -.355 1 -1.01 1 -1.718z"/><path d="M12 22v-10"/><path d="M12 12l8.73 -5.04"/><path d="M3.27 6.96l8.73 5.04"/></svg></span>
<span class="nav-link-title">Oyun Yönetimi</span>
</a>
<div class="dropdown-menu">
<?=$__grp?>
</div>
</li>
<?php endif; ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#navbar-etkinlik" data-bs-toggle="dropdown" role="button" aria-expanded="false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 7l0 5l3 3" /></svg></span>
                <span class="nav-link-title">Etkinlikler</span>
              </a>
              <div class="dropdown-menu">
                <?php if (session('is_admin') || IsAllowedViewModule('etkinlikGorebilsin') || IsAllowedViewModule('etkinlikDuzenleyebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('EtkinlikKontrol/Firsat')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 8m0 1a1 1 0 0 1 1 -1h16a1 1 0 0 1 1 1v2a1 1 0 0 1 -1 1h-16a1 1 0 0 1 -1 -1z" /><path d="M12 8l0 13" /><path d="M19 12v7a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2v-7" /><path d="M7.5 8a2.5 2.5 0 0 1 0 -5a4.8 8 0 0 1 4.5 5a4.8 8 0 0 1 4.5 -5a2.5 2.5 0 0 1 0 5" /></svg></span>
                    <span class="nav-link-title">Firsati Yakala</span>
                  </a>
                                    <a class="dropdown-item" href="<?=base_url('VarMisin/Index')?>">
                    <span class="nav-link-title">Var misin Yok musun?</span>
                  </a>
                  <a class="dropdown-item" href="<?=base_url('EtkinlikTakvimi/Index')?>">
                    <span class="nav-link-title">Etkinlik Takvimi</span>
                  </a>
<a class="dropdown-item" href="<?=base_url('EtkinlikKontrol/BattlePass')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9l8 -4.5" /><path d="M12 12l8 -4.5" /><path d="M12 12v9" /><path d="M12 12l-8 -4.5" /></svg></span>
                    <span class="nav-link-title">Battle Pass</span>
                  </a>
                  <a class="dropdown-item" href="<?=base_url('EtkinlikKontrol/Sezon')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l2.5 5.5l5.5 .8l-4 4l1 5.7l-5 -2.7l-5 2.7l1 -5.7l-4 -4l5.5 -.8z" /></svg></span>
                    <span class="nav-link-title">Sezon Etkinlikleri</span>
                  </a>
                <?php endif; ?>
              </div>
            </li>
<?php ob_start(); ?>
          <?php if (
            IsAllowedViewModule('nesneMarketEsyaGorebilsin')
            || IsAllowedViewModule('nesneMarketKategoriGorebilsin')
            ): ?>
            <div class="dropend"><a class="dropdown-item dropdown-toggle" href="#mnesne" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false"><?=lang('NesneMarket.sayfa.nesneMarket')?></a><div class="dropdown-menu">
                <?php if (IsAllowedViewModule('nesneMarketEsyaGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('NesneMarket/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-menu-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><line x1="4" y1="6" x2="20" y2="6"></line><line x1="4" y1="12" x2="20" y2="12"></line><line x1="4" y1="18" x2="20" y2="18"></line></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('NesneMarket.sayfa.nesneMarketEsya')?>
                    </span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('nesneMarketKategoriGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('NesneMarket/Kategori')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M4 4h6v6h-6z"></path><path d="M14 4h6v6h-6z"></path><path d="M4 14h6v6h-6z"></path><circle cx="17" cy="17" r="3"></circle></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('NesneMarket.sayfa.kategoriler')?>
                    </span>
                  </a>
                <?php endif; ?>
              </div></div>
          <?php endif; ?>
          <?php if (IsAllowedViewModule('webMarketGorebilsin') || IsAllowedViewModule('webMarketYedekAlabilsin')): ?>
            <div class="dropend"><a class="dropdown-item dropdown-toggle" href="#mweb" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false"><?=lang('WebMarket.sayfa.webMarket')?></a><div class="dropdown-menu">
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('WebMarket/Urunler')?>" >
                    <span class="nav-link-title">Ürünler</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Pazar/Index')?>" >
                    <span class="nav-link-title">Oyuncu Pazarı</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('WebMarket/Bannerlar')?>" >
                    <span class="nav-link-title">Vitrin Bannerları</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('WebMarket/Kategoriler')?>" >
                    <span class="nav-link-title"><?=lang('WebMarket.sayfa.kategoriler')?></span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('WebMarket/Cark')?>" >
                    <span class="nav-link-title"><?=lang('WebMarket.sayfa.cark')?></span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('DestekTalepleri')?>" >
                    <span class="nav-link-title">Destek Talepleri</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('SiteVitrin')?>" >
                    <span class="nav-link-title">Site Vitrin</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('oyun/')?>" target="_blank" rel="noopener">
                    <span class="nav-link-title">Oyuncu Portalı (siteyi aç)</span>
                  </a>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('webMarketYedekAlabilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('WebMarket/Yedek')?>" >
                    <span class="nav-link-title"><?=lang('WebMarket.sayfa.yedek')?></span>
                  </a>
                <?php endif; ?>
              </div></div>
          <?php endif; ?>
<?php $__grp = ob_get_clean(); if (strpos($__grp, '<a ') !== false): ?>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="javascript:void(0)" data-bs-toggle="dropdown" role="button" aria-expanded="false">
<span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 21l18 0"/><path d="M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4"/><path d="M5 21l0 -10.15"/><path d="M19 21l0 -10.15"/><path d="M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4"/></svg></span>
<span class="nav-link-title">Mağaza</span>
</a>
<div class="dropdown-menu">
<?=$__grp?>
</div>
</li>
<?php endif; ?>
<?php ob_start(); ?>
                <?php if (session('is_admin')): ?>
                  <a class="dropdown-item" href="<?=base_url('SistemKontrol/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M7 6a7.75 7.75 0 1 0 10 0"/><path d="M12 4l0 8"/></svg>
                    </span>
                    <span class="nav-link-title">Sistem Ac / Kapat</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin')): ?>
                  <a class="dropdown-item" href="<?=base_url('WikiYonetimi/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 19a9 9 0 0 1 9 0a9 9 0 0 1 9 0"/><path d="M3 6a9 9 0 0 1 9 0a9 9 0 0 1 9 0"/><path d="M3 6l0 13"/><path d="M12 6l0 13"/><path d="M21 6l0 13"/></svg>
                    </span>
                    <span class="nav-link-title">Wiki Yönetimi</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('otopackGorebilsin') || IsAllowedViewModule('otopackDuzenleyebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Otopack/Index')?>" >
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5l0 9l-8 4.5l-8 -4.5l0 -9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12l0 9"/><path d="M12 12l-8 -4.5"/></svg>
                    </span>
                    <span class="nav-link-title">Oto Yama (Otopack)</span>
                  </a>
                <?php endif; ?>
<?php if (session('is_admin') || IsAllowedViewModule('duyuruGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Duyuru/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 8a3 3 0 0 1 0 6"/><path d="M10 8v11a1 1 0 0 1 -1 1h-1a1 1 0 0 1 -1 -1v-5"/><path d="M12 8h0l4.524 -3.77a.9 .9 0 0 1 1.476 .692v12.156a.9 .9 0 0 1 -1.476 .692l-4.524 -3.77h-8a1 1 0 0 1 -1 -1v-4a1 1 0 0 1 1 -1h8"/></svg>
                    </span>
                    <span class="nav-link-title">Duyuru</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('bakimGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Bakim/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M7 10h3v-3l-3.5 -3.5a6 6 0 0 1 8 8l6 6a2 2 0 0 1 -3 3l-6 -6a6 6 0 0 1 -8 -8l3.5 3.5"/></svg>
                    </span>
                    <span class="nav-link-title">Bakim</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin') || IsAllowedViewModule('oyunTemizligiGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('OyunTemizligi/Index')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7h16"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3h6v3"/></svg></span>
                    <span class="nav-link-title">Oyun Temizliği (Wipe)</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin')): /* Otopilot & Hata Merkezi: yalniz Super Admin */ ?>
                  <a class="dropdown-item" href="<?=base_url('OtopilotMerkezi/Index')?>">
                    <span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9z"/><path d="M9 12l2 2l4 -4"/></svg></span>
                    <span class="nav-link-title">Otopilot &amp; Hata Merkezi</span>
                  </a>
                <?php endif; ?>
                <?php if (session('is_admin')): /* FreeBSD Terminal: yalniz Super Admin */ ?>
                  <a class="dropdown-item" href="<?=base_url('FreebsdTerminal/Index')?>"><span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 9l3 3l-3 3"/><path d="M13 15l3 0"/><path d="M3 4m0 2a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z"/></svg></span>
                    <span class="nav-link-title">FreeBSD Terminal</span>
                  </a>
                <?php endif; ?>
<?php $__grp = ob_get_clean(); if (strpos($__grp, '<a ') !== false): ?>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="javascript:void(0)" data-bs-toggle="dropdown" role="button" aria-expanded="false">
<span class="nav-link-icon d-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 4m0 3a3 3 0 0 1 3 -3h12a3 3 0 0 1 3 3v2a3 3 0 0 1 -3 3h-12a3 3 0 0 1 -3 -3z"/><path d="M3 12m0 3a3 3 0 0 1 3 -3h12a3 3 0 0 1 3 3v2a3 3 0 0 1 -3 3h-12a3 3 0 0 1 -3 -3z"/><path d="M7 8l0 .01"/><path d="M7 16l0 .01"/></svg></span>
<span class="nav-link-title">Sunucu</span>
</a>
<div class="dropdown-menu">
<?=$__grp?>
</div>
</li>
<?php endif; ?>
            <?php if (session('is_admin') || IsAllowedViewModule('genelAyarGorebilsin')): ?>
<li class="nav-item <?=WebTitle('GenelAyarlar')?'active':false?>">
  <a class="nav-link" href="<?=base_url('GenelAyarlar/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 8a4 4 0 0 1 4 4a4 4 0 0 1 -4 4a4 4 0 0 1 -4 -4a4 4 0 0 1 4 -4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="M20 12h2"/><path d="M2 12h2"/></svg>
                    </span>
                    <span class="nav-link-title">Genel Ayarlar</span>
                  </a>
</li>
<?php endif; ?>
          <?php if (
            IsAllowedViewModule('logoyuGuncelleyebilsin')
            || IsAllowedViewModule('faviconGuncelleyebilsin')
            || IsAllowedViewModule('siteAyarlariniGuncelleyebilsin')
            || IsAllowedViewModule('javascriptKodlariniGuncelleyebilsin')
            || IsAllowedViewModule('smtpAyarlariniGuncelleyebilsin')
            || IsAllowedViewModule('p2pAyarlariGuncelleyebilsin')
            || IsAllowedViewModule('ikonAyarlariGuncelleyebilsin')
            || IsAllowedViewModule('kullanicilariGorebilsin')
            || IsAllowedViewModule('efsunIsimGorebilsin')
            || IsAllowedViewModule('haritaIsimGorebilsin')
            ): ?>
<li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="javascript:void(0)" data-bs-toggle="dropdown" role="button" aria-expanded="false" >
                <span class="nav-link-icon d-inline-block">
                  <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><circle cx="4.5" cy="12" r="2.5"></circle><circle cx="20.5" cy="12" r="1.5"></circle><circle cx="13" cy="12" r="2"></circle></svg>
                </span>
                <span class="nav-link-title">
                  <?=lang('Anasayfa.sayfa.panelIslemleri')?>
                </span>
              </a>
              <div class="dropdown-menu">
                <?php if (
                  IsAllowedViewModule('efsunIsimGorebilsin')
                  || IsAllowedViewModule('haritaIsimGorebilsin')
                  ): ?>
                  <div class="dropend">
                    <a class="dropdown-item dropdown-toggle" href="#veriIslemleri" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false" >
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><circle cx="14" cy="6" r="2"></circle><line x1="4" y1="6" x2="12" y2="6"></line><line x1="16" y1="6" x2="20" y2="6"></line><circle cx="8" cy="12" r="2"></circle><line x1="4" y1="12" x2="6" y2="12"></line><line x1="10" y1="12" x2="20" y2="12"></line><circle cx="17" cy="18" r="2"></circle><line x1="4" y1="18" x2="15" y2="18"></line><line x1="19" y1="18" x2="20" y2="18"></line></svg>
                      <?=lang('VeriIslemleri.sayfa.veriIslemleri')?>
                    </a>
                    <div class="dropdown-menu">
                      <?php if (IsAllowedViewModule('efsunIsimGorebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('VeriIslemleri/ID')?>" >
                          <?=lang('VeriIslemleri.sayfa.efsunIsimleriID')?>
                        </a>
                        <a class="dropdown-item" href="<?=base_url('VeriIslemleri/Text')?>" >
                          <?=lang('VeriIslemleri.sayfa.efsunIsimleriText')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('haritaIsimGorebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('VeriIslemleri/Harita')?>" >
                          <?=lang('VeriIslemleri.sayfa.haritaIsimleri')?>
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if (
                  IsAllowedViewModule('logoyuGuncelleyebilsin')
                  || IsAllowedViewModule('faviconGuncelleyebilsin')
                  || IsAllowedViewModule('siteAyarlariniGuncelleyebilsin')
                  || IsAllowedViewModule('javascriptKodlariniGuncelleyebilsin')
                  || IsAllowedViewModule('smtpAyarlariniGuncelleyebilsin')
                  || IsAllowedViewModule('p2pAyarlariGuncelleyebilsin')
                  || IsAllowedViewModule('ikonAyarlariGuncelleyebilsin')
                  ): ?>
                  <div class="dropend">
                    <a class="dropdown-item dropdown-toggle" href="#ayarlar" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false" >
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" /><circle cx="12" cy="12" r="3" /></svg>
                      <?=lang('Ayarlar.sayfa.ayarlar')?>
                    </a>
                    <div class="dropdown-menu">
                      <?php if (IsAllowedViewModule('logoyuGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/LogoYukle')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="15" y1="8" x2="15.01" y2="8" /><rect x="4" y="4" width="16" height="16" rx="3" /><path d="M4 15l4 -4a3 5 0 0 1 3 0l5 5" /><path d="M14 14l1 -1a3 5 0 0 1 3 0l2 2" /></svg>
                          <?=lang('Ayarlar.sayfa.logoYukle')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('faviconGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/FaviconYukle')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="15" y1="8" x2="15.01" y2="8" /><rect x="4" y="4" width="16" height="16" rx="3" /><path d="M4 15l4 -4a3 5 0 0 1 3 0l5 5" /><path d="M14 14l1 -1a3 5 0 0 1 3 0l2 2" /></svg>
                          <?=lang('Ayarlar.sayfa.faviconYukle')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('siteAyarlariniGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/Site')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" /><circle cx="12" cy="12" r="3" /></svg>
                          <?=lang('Ayarlar.sayfa.siteAyarlari')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('javascriptKodlariniGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/Javascript')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><polyline points="7 8 3 12 7 16" /><polyline points="17 8 21 12 17 16" /><line x1="14" y1="4" x2="10" y2="20" /></svg>
                          <?=lang('Ayarlar.sayfa.javascriptKodlari')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('smtpAyarlariniGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/SMTP')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><rect x="3" y="5" width="18" height="14" rx="2" /><polyline points="3 7 12 13 21 7" /></svg>
                          <?=lang('Ayarlar.sayfa.smtpAyarlari')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('p2pAyarlariGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/P2P')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M7 12l5 5l-1.5 1.5a3.536 3.536 0 1 1 -5 -5l1.5 -1.5z"></path><path d="M17 12l-5 -5l1.5 -1.5a3.536 3.536 0 1 1 5 5l-1.5 1.5z"></path><path d="M3 21l2.5 -2.5"></path><path d="M18.5 5.5l2.5 -2.5"></path><path d="M10 11l-2 2"></path><path d="M13 14l-2 2"></path></svg>
                          <?=lang('Ayarlar.sayfa.p2pAyarlari')?>
                        </a>
                      <?php endif; ?>
                      <?php if (IsAllowedViewModule('ikonAyarlariGuncelleyebilsin')): ?>
                        <a class="dropdown-item" href="<?=base_url('Ayarlar/Ikon')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><line x1="15" y1="8" x2="15.01" y2="8"></line><rect x="4" y="4" width="16" height="16" rx="3"></rect><path d="M4 15l4 -4a3 5 0 0 1 3 0l5 5"></path><path d="M14 14l1 -1a3 5 0 0 1 3 0l2 2"></path></svg>
                          <?=lang('Ayarlar.sayfa.ikonAyarlari')?>
                        </a>
                      <?php endif; ?>
                      <?php if (session('is_admin')): ?>
                        <a class="dropdown-item <?=WebTitle('Tasima')?'active':''?>" href="<?=base_url('Ayarlar/Tasima')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12v9"/><path d="M12 12l-8 -4.5"/></svg>
                          Taşıma ve Kurulum
                        </a>
                        <a class="dropdown-item <?=WebTitle('AiDoktor')?'active':''?>" href="<?=base_url('Ayarlar/AiDoktor')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M19.5 12.572l-7.5 7.428l-7.5 -7.428a5 5 0 1 1 7.5 -6.566a5 5 0 1 1 7.5 6.572"/></svg>
                          AI Sistem Doktoru
                        </a>
                        <a class="dropdown-item <?=WebTitle('BaglantiKasasi')?'active':''?>" href="<?=base_url('Ayarlar/BaglantiKasasi')?>" >
                          <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><rect x="5" y="11" width="14" height="10" rx="2"/><circle cx="12" cy="16" r="1"/><path d="M8 11v-4a4 4 0 0 1 8 0v4"/></svg>
                          Bağlantı Kasası
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if (IsAllowedViewModule('kullanicilariGorebilsin')): ?>
                  <a class="dropdown-item" href="<?=base_url('Kullanicilar/Index')?>">
                    <span class="nav-link-icon d-inline-block">
                      <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="9" cy="7" r="4" /><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /><path d="M21 21v-2a4 4 0 0 0 -3 -3.85" /></svg>
                    </span>
                    <span class="nav-link-title">
                      <?=lang('Kullanicilar.sayfa.kullanicilar')?>
                    </span>
                  </a>
                <?php endif; ?>
              </div>
            </li>
          <?php endif; ?>
</ul>
      </div>
    </div>
  </div>
</div>
<div class="content">
<script>
/* Yan menü: açık alt menünün yüksekliğini ekranın kalan alanına sığdır (iç kaydırma son öğeye ulaşsın) */
(function(){
  var nav=document.getElementById('navbar-menu'); if(!nav) return;
  /* Pencere ekranın altına taşmışsa (görev çubuğunun arkasına girmişse) yalnızca görünen alanı say */
  function visH(){
    var h=window.innerHeight;
    try{
      var topOnScreen=(window.screenY||window.screenTop||0)+(window.outerHeight-window.innerHeight);
      var v=(screen.availTop||0)+screen.availHeight-topOnScreen;
      if(v>200&&v<h) h=v;
    }catch(e){}
    return h;
  }
  function fit(){
    nav.querySelectorAll('.nav-item > .dropdown-menu').forEach(function(m){
      if(!m.classList.contains('show')){ m.style.removeProperty('max-height'); return; }
      m.style.removeProperty('max-height');
      var h=visH()-m.getBoundingClientRect().top-24;
      /* akordeon: yukseklik siniri yok */
    });
  }
  new MutationObserver(function(){ setTimeout(fit,0); }).observe(nav,{subtree:true,attributes:true,attributeFilter:['class']});
  nav.addEventListener('scroll',fit,{passive:true});
  window.addEventListener('resize',fit);
  /* Footer.php'deki menu-row-js alt menüyü 0/80/200 ms'de konumlandırıyor; ondan sonra tekrar sığdır */
  document.addEventListener('click',function(){ [30,100,250,500].forEach(function(t){ setTimeout(fit,t); }); },true);
  fit();
})();
</script>
<?php
// Otonom files tanima: VDS'te kurulu bulunmayan ozel modullerin menu baglantilari gizlenir (Ayarlar > Sistem Doktoru'ndan kapatilabilir).
// Guvenlik: yalniz veritabanina erisilerek yapilmis bir taramaya gore gizlenir; tarama yoksa ya da DB okunamadiysa hicbir sey gizlenmez.
$__ofCfg = \ServerConfig::load();
$__ofK = is_file(WRITEPATH . 'files_kesif.json') ? json_decode((string) @file_get_contents(WRITEPATH . 'files_kesif.json'), true) : null;
if (!empty($__ofCfg['MenuModulGizle']) && is_array($__ofK) && !empty($__ofK['ok']) && !empty($__ofK['mysql']['erisim'])) {
  $__ofSec = [];
  foreach ((array) ($__ofK['moduller'] ?? []) as $__m) {
    if (!empty($__m['kurulu'])) { continue; }
    foreach ((array) ($__m['rota'] ?? []) as $__r) {
      $__r = preg_replace('/[^A-Za-z0-9_\/]/', '', (string) $__r);
      if ($__r === '') { continue; }
      $__ofSec[] = '.navbar a[href*="/' . $__r . '"]';
      $__ofSec[] = '.navbar li:has(> a[href*="/' . $__r . '"])';
    }
  }
  if ($__ofSec) { echo '<style id="otonom-menu-gizle">' . implode(',', $__ofSec) . '{display:none!important}</style>'; }
}
?>
