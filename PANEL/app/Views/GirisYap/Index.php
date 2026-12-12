<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
  <meta http-equiv="X-UA-Compatible" content="ie=edge"/>
  <meta name="robots" content="noindex,nofollow"/>
  <title><?=lang('GirisYap.sayfa.girisYap').' - '.lang('Genel.yonetimPaneli')?></title>
  <link href="<?=base_url('assets/css/giris-yap.css')?>?v=1" rel="stylesheet"/>
  <link rel="icon" href="<?=base_url('favicon.ico')?>">
</head>
<body class="gy-body" data-url="<?=base_url()?>">

  <!-- Karanlik fantastik kale / savasci siluetleri (yerel SVG) -->
  <div class="gy-scene" aria-hidden="true">
    <div class="gy-stars"></div>
    <div class="gy-moon"></div>
    <svg viewBox="0 0 1600 600" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="gyHill" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#0a2630"/><stop offset="1" stop-color="#030f15"/>
        </linearGradient>
        <linearGradient id="gyCastle" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#0d3340"/><stop offset="1" stop-color="#051a22"/>
        </linearGradient>
      </defs>
      <!-- uzak daglar -->
      <path d="M0 420 L120 330 L230 400 L360 300 L470 390 L600 320 L700 410 L0 600Z" fill="#081f29" opacity=".7"/>
      <path d="M900 410 L1010 320 L1130 395 L1260 290 L1380 390 L1500 330 L1600 400 L1600 600 L900 600Z" fill="#081f29" opacity=".7"/>
      <!-- sol kale -->
      <g fill="url(#gyCastle)">
        <path d="M60 600 V330 h24 v-26 h14 v26 h14 v-26 h14 v26 h24 V600Z"/>
        <path d="M170 600 V250 l30-60 30 60 V600Z"/>
        <path d="M240 600 V360 h22 v-22 h12 v22 h12 v-22 h12 v22 h22 V600Z"/>
        <path d="M330 600 V300 l22-50 22 50 V600Z"/>
        <path d="M0 600 V470 h60 V600Z"/>
      </g>
      <g fill="#19e6d0" opacity=".55">
        <rect x="193" y="300" width="7" height="14" rx="3"/><rect x="198" y="400" width="7" height="14" rx="3"/>
        <rect x="345" y="360" width="6" height="12" rx="3"/><rect x="100" y="420" width="7" height="14" rx="3"/>
      </g>
      <!-- sag kale -->
      <g fill="url(#gyCastle)">
        <path d="M1180 600 V340 h22 v-22 h12 v22 h12 v-22 h12 v22 h22 V600Z"/>
        <path d="M1290 600 V220 l36-72 36 72 V600Z"/>
        <path d="M1390 600 V350 h26 v-26 h14 v26 h14 v-26 h14 v26 h26 V600Z"/>
        <path d="M1500 600 V420 h100 V600Z"/>
      </g>
      <g fill="#e8c26a" opacity=".6">
        <rect x="1322" y="260" width="7" height="14" rx="3"/><rect x="1326" y="360" width="7" height="14" rx="3"/>
        <rect x="1420" y="390" width="6" height="12" rx="3"/>
      </g>
      <!-- on plan tepe -->
      <path d="M0 540 C250 500 450 560 700 535 S1150 500 1400 540 S1560 530 1600 525 V600 H0Z" fill="url(#gyHill)"/>
      <!-- savasci siluetleri -->
      <g fill="#02090d">
        <!-- sol: kilic ve kalkanli savasci -->
        <g transform="translate(470 440)">
          <circle cx="20" cy="10" r="10"/>
          <path d="M8 4 q12-14 24 0 l-4 6z"/>
          <path d="M8 24 h24 l6 52 h-10 l-3 -22 -3 22 h-10z"/>
          <path d="M34 28 l34 -62 4 3 -28 66z"/>
          <ellipse cx="2" cy="44" rx="12" ry="18"/>
        </g>
        <!-- sag: mizrakli savasci -->
        <g transform="translate(1100 440) scale(1.1)">
          <circle cx="20" cy="10" r="10"/>
          <path d="M9 3 l11 -14 11 14z"/>
          <path d="M8 24 h24 l6 52 h-10 l-3 -22 -3 22 h-10z"/>
          <rect x="46" y="-44" width="3.5" height="130"/>
          <path d="M44 -44 l5.5 -22 5.5 22z"/>
        </g>
        <!-- orta: ejderha binicisi degil, uzak nobetci -->
        <g transform="translate(790 470) scale(.7)">
          <circle cx="20" cy="10" r="10"/>
          <path d="M8 24 h24 l6 52 h-10 l-3 -22 -3 22 h-10z"/>
          <path d="M34 28 l30 -50 4 3 -24 52z"/>
        </g>
      </g>
    </svg>
    <div class="gy-mist"></div>
  </div>

  <main class="gy-wrap">
    <div class="gy-status">
      <span class="gy-badge<?=$sunucuOnline?'':' off'?>" id="gyBadge">
        <span class="dot"></span>
        Sunucu Durumu: <b><?=$sunucuOnline?'Çevrimiçi':'Çevrimdışı'?></b>
      </span>
    </div>

    <form class="gy-card GirisYap" autocomplete="off" novalidate>
      <div class="gy-head">
        <h1 class="gy-logo">SUNUCU</h1>
        <p class="gy-title">YÖNETİM PANELİ</p>
        <p class="gy-sub">Sunucu Komuta Merkezi</p>
        <div class="gy-sep"></div>
      </div>

      <?php $alert = session()->getFlashdata('alert'); ?>
      <div class="gy-alert error" id="gyAlert" role="alert" aria-live="assertive">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span id="gyAlertText"></span>
      </div>
      <?php if ($alert): ?>
      <div class="gy-alert <?=esc($alert['type']==='success'?'success':'error')?> show" role="status">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span><?=esc($alert['text'])?></span>
      </div>
      <?php endif; ?>

      <div class="gy-field">
        <label class="gy-label" for="gyName"><?=lang('Genel.kullaniciAdi')?></label>
        <div class="gy-input-wrap">
          <svg class="ic" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <input type="text" id="gyName" name="name" class="gy-input" autocomplete="username" autofocus
                 placeholder="<?=lang('GirisYap.sayfa.kullaniciAdiGir')?>">
        </div>
      </div>

      <div class="gy-field">
        <label class="gy-label" for="gyPass"><?=lang('Genel.sifre')?></label>
        <div class="gy-input-wrap">
          <svg class="ic" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input type="password" id="gyPass" name="password" class="gy-input" autocomplete="off"
                 placeholder="<?=lang('GirisYap.sayfa.sifreGiriniz')?>">
          <button type="button" class="gy-eye sifreyiGoster" title="<?=lang('Genel.sifreyiGoster')?>" aria-label="<?=lang('Genel.sifreyiGoster')?>">
            <svg class="see" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </div>
      </div>

      <label class="gy-remember">
        <input type="checkbox" name="remember" checked/>
        <span class="gy-box"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
        <span><?=lang('GirisYap.sayfa.beniHatirla')?></span>
      </label>

      <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
      <button type="submit" class="gy-btn" id="gyBtn">
        <span class="gy-spin"></span>
        <span class="gy-btn-text"><?=lang('GirisYap.sayfa.girisYap')?></span>
      </button>

      <div class="gy-secure">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
        <span><b>Sistem Güvenliği Aktif</b> • SSL/IP Korumalı</span>
      </div>
    </form>
  </main>

  <script src="<?=base_url('assets/js/jquery.min.js')?>"></script>
  <script type="text/javascript">
  $(function() {
    var $alert = $('#gyAlert'), $btn = $('#gyBtn'), $card = $('.GirisYap');
    function hata(msg) {
      $('#gyAlertText').html(msg);
      $alert.addClass('show');
      $card.removeClass('gy-shake'); void $card[0].offsetWidth; $card.addClass('gy-shake');
    }
    $('.sifreyiGoster').on('click', function() {
      var $p = $('#gyPass'), goster = $p.attr('type') === 'password';
      $p.attr('type', goster ? 'text' : 'password');
      $(this).toggleClass('on', goster);
    });
    $card.on('submit', function(e) {
      e.preventDefault();
      if ($btn.prop('disabled')) return;
      $alert.removeClass('show');
      var url = $("body").data("url");
      $.ajax({
        type: "post",
        url: url + "/GirisYap/GirisYap",
        contentType: false,
        processData: false,
        data: new FormData(this),
        dataType: "json",
        beforeSend: function() { $btn.addClass('loading').prop('disabled', true).find('.gy-btn-text').text('Giriş yapılıyor...'); }
      }).done(function(response) {
        if (response.error) {
          hata(response.error);
          $btn.removeClass('loading').prop('disabled', false).find('.gy-btn-text').text('<?=lang('GirisYap.sayfa.girisYap')?>');
        } else {
          $btn.find('.gy-btn-text').text('Yönlendiriliyor...');
          window.location.href = url + "/Anasayfa/Index";
        }
      }).fail(function(xhr) {
        hata((xhr.responseJSON && xhr.responseJSON.message) || 'Sunucuya ulaşılamadı. Lütfen tekrar deneyiniz.');
        $btn.removeClass('loading').prop('disabled', false).find('.gy-btn-text').text('<?=lang('GirisYap.sayfa.girisYap')?>');
      });
    });
  });
  </script>
</body>
</html>
