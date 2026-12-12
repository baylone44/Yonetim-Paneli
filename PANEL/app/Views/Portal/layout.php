<?php
/** Portal ana sablonu (Hira teması). Veri: $ayar, $baslik, $giris, $oyuncular, $loncalar, $istatistik, $icerik */
$asset = function ($p) { return base_url('assets/portal/hira/' . $p); };
$adi = esc($ayar['oyun_adi'] ?? 'Metin2');
$logo = trim((string) ($ayar['logo'] ?? ''));
if ($logo !== '') {
    if (strpos($logo, '//') === 0) { $logo = 'https:' . $logo; }
    elseif (!preg_match('~^https?://~i', $logo)) { $logo = base_url(ltrim($logo, '/')); }
}
$link = function ($u) { $u = trim((string) $u); return preg_match('~^(https?://|/)~i', $u) ? esc($u) : '#'; };
$mesaj = session()->getFlashdata('portal_mesaj');
?><!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $baslik !== '' ? esc($baslik) . ' - ' : '' ?><?= $adi ?><?= !empty($ayar['slogan']) ? ' - ' . esc($ayar['slogan']) : '' ?></title>
  <meta name="description" content="<?= $adi ?>">
  <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
  <link rel="stylesheet" href="<?= $asset('assets/css/css-reset.css') ?>">
  <link rel="stylesheet" href="<?= $asset('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= $asset('assets/css/extra.css') ?>">
  <style>
    .logo-header .logo{display:block;margin:0 auto;width:200px;max-width:100%;height:auto;cursor:pointer}
    .portal-alert{margin:0 0 14px;padding:11px 14px;border-radius:6px;font-size:14px;color:#fff}
    .portal-alert.error{background:#a33;border:1px solid #d55}
    .portal-alert.success{background:#2a7a3d;border:1px solid #3fae5a}
    .portal-form label{display:block;margin:12px 0 4px;font-weight:600}
    .portal-form input[type=text],.portal-form input[type=password],.portal-form input[type=email]{width:100%;box-sizing:border-box;padding:10px;border-radius:5px;border:1px solid #555;background:#1b1b1b;color:#eee}
    .portal-form .hp{position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden}
    .portal-form button{margin-top:16px;cursor:pointer}
    .portal-form button.linkbtn{background:none;border:0;color:inherit;cursor:pointer;font:inherit;padding:0}
    .portal-table{width:100%;border-collapse:collapse}
    .portal-table th,.portal-table td{padding:9px 8px;border-bottom:1px solid rgba(255,255,255,.12);text-align:left}
    .portal-pager{display:flex;gap:10px;justify-content:center;margin:14px 0}
    .portal-stat{display:flex;gap:18px;flex-wrap:wrap;margin:6px 0 16px}
    .portal-stat div{background:rgba(0,0,0,.35);border-radius:6px;padding:10px 16px}
    .portal-stat b{display:block;font-size:20px}
    form.inline{display:inline;margin:0}
  </style>
</head>
<body>
<div class="top-panel">
  <div class="wrap">
    <div class="login-panel">
<?php if ($giris): ?>
      <a href="<?= base_url('portal/profil') ?>" class="button">HESABIM (<?= esc($giris['login']) ?>)</a>
      <form class="inline" method="post" action="<?= base_url('portal/cikis') ?>"><?= csrf_field() ?><button type="submit" class="button button-bg">ÇIKIŞ</button></form>
<?php else: ?>
      <a href="<?= base_url('portal/giris') ?>" class="button button-bg">GİRİŞ</a>
      <a href="<?= base_url('portal/kayit') ?>" class="button button-bg">HIZLI KAYIT</a>
<?php endif; ?>
    </div>
    <div class="top-menu">
      <ul>
        <li><a href="<?= base_url('portal') ?>">Anasayfa</a></li>
        <li><a href="<?= base_url('portal/kayit') ?>">Kayıt Ol</a></li>
        <li><a href="<?= base_url('portal/market') ?>">Market</a></li>
        <li>
          <a href="#">Sıralama</a>
          <ul>
            <li><a href="<?= base_url('portal/siralama/oyuncu') ?>">Oyuncu Sıralaması</a></li>
            <li><a href="<?= base_url('portal/siralama/lonca') ?>">Lonca Sıralaması</a></li>
          </ul>
        </li>
        <li><a href="<?= $link($ayar['tanitim'] ?? '') ?>">Tanıtım</a></li>
        <li><a href="<?= $link($ayar['forum'] ?? '') ?>">Forum</a></li>
      </ul>
    </div>
  </div>
</div>
<div class="wrapper">
  <header class="header">
    <div class="logo-header">
      <a href="<?= base_url('portal') ?>"><?php if ($logo !== ''): ?><img src="<?= esc($logo) ?>" alt="<?= $adi ?>" class="logo"><?php else: ?><h1 class="logo" style="text-align:center;color:#fff;font-size:34px"><?= $adi ?></h1><?php endif; ?></a>
    </div>
    <div class="glare-red glare"></div>
    <div class="glare-blue glare"></div>
    <div class="glare-yellow"></div>
    <div class="light"></div>
  </header>
  <div class="container">
    <aside class="left-sidebar">
      <a href="<?= $link($ayar['tanitim'] ?? '') ?>" class="hero-guides-block">
        <div class="block-info"><span>OYUN TANITIMI</span>Oyunumuz hakkında<br>daha fazla ve detaylı bilgi<br>için tanıtım sayfamıza <br> göz atabilirsiniz.</div>
      </a>
      <div class="rankings-block">
        <div class="sidebar-title sidebar-title-light"><a href="<?= base_url('portal/siralama/oyuncu') ?>">+ Tüm liste</a>Oyuncu Sıralaması <br></div>
        <div class="rankings">
          <div class="rankings-title"><div class="rank-number">#</div> <div class="rank-name">Karakter adı</div> <div class="rank-lvl">Seviye</div></div>
<?php foreach ($oyuncular as $i => $o): ?>
          <a title="<?= esc($o['name']) ?>" class="rankings-title-block"><div class="rank-number"><?= $i + 1 ?></div> <div class="rank-name"><?= esc($o['name']) ?></div> <div class="rank-lvl"><span class="purple"><?= (int) $o['level'] ?></span></div></a>
<?php endforeach; ?>
        </div>
      </div>
      <div class="top-guilds-block">
        <div class="sidebar-title sidebar-title-dark"><a href="<?= base_url('portal/siralama/lonca') ?>">+ Tüm liste</a>Lonca Sıralaması </div>
        <div class="top-guilds">
          <div class="rankings-title"><div class="guild-img">#</div> <div class="clan-team">Lonca Adı</div> <div class="points">Puan</div></div>
<?php foreach ($loncalar as $i => $l): ?>
          <div class="guilds"><div class="rank-number"><?= $i + 1 ?></div><div class="clan-team"><span class="clan-team-name"><?= esc($l['name']) ?></span></div><div class="points"><?= (int) $l['ladder_point'] ?></div></div>
<?php endforeach; ?>
        </div>
      </div>
    </aside>
    <main class="content">
<?php if ($mesaj): ?>
      <div class="portal-alert <?= esc($mesaj['tur']) ?>"><?= esc($mesaj['metin']) ?></div>
<?php endif; ?>
      <?= $icerik ?>
    </main>
  </div>
  <footer class="footer">
    <div class="soc-block"><div class="social">Bizi Takip Edin :
      <a href="<?= $link($ayar['facebook'] ?? '') ?>" class="fb" target="_blank" rel="noopener"></a>
      <a href="<?= $link($ayar['instagram'] ?? '') ?>" class="inst" target="_blank" rel="noopener"></a>
    </div></div>
    <div class="footer-menu"><ul>
      <li><a href="<?= base_url('portal') ?>">Anasayfa</a></li>
      <li><a href="<?= base_url('portal/kayit') ?>">Kayıt Ol</a></li>
      <li><a href="<?= base_url('portal/siralama/oyuncu') ?>">Sıralama</a></li>
      <li><a href="<?= $link($ayar['tanitim'] ?? '') ?>">Tanıtım</a></li>
    </ul></div>
    <div class="copyright"><p>Copyright &copy; <?= $adi ?> - <?= date('Y') ?> - Tüm hakları saklıdır.</p></div>
  </footer>
</div>
</body>
</html>
