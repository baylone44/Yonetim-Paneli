<?=view('Static/Header')?>
<?php
  $S = $settings ?? [];
  $v = function ($k) use ($S) { return esc((string) ($S[$k] ?? '')); };
  $canEdit = !empty($can['edit']);
  $canAdd  = !empty($can['add']);
  $canDel  = !empty($can['delete']);
  $dis = $canEdit ? '' : 'disabled';

  // sekme => [baslik, ikon, [grup => [[anahtar, etiket, tur, ipucu], ...]]]   tur: t metin, s anahtar, n sayi
  $sekmeler = [
    'genel' => ['Genel', 'ti-settings', [
      'Kimlik' => [
        ['oyun_adi', 'Oyun adı', 't', 'Sekme başlığında ve üst bölümde görünür.'], ['slogan', 'Slogan', 't', 'Arama motoru başlığına eklenir.'],
        ['logo', 'Logo yolu', 't', 'Örn: data/upload/logo.png (site köküne göre).'],
      ],
      'Bağlantılar' => [
        ['tanitim', 'Oyun tanıtım adresi', 't', 'Tanıtım butonlarının gideceği adres.'], ['forum', 'Forum adresi', 't', ''],
        ['footer_name', 'Alt bilgi adı', 't', ''], ['footer_link', 'Alt bilgi bağlantısı', 't', ''],
      ],
      'Kayıt' => [['register_status', 'Yeni kayıtlara izin ver', 's', 'Kapatırsanız kayıt formu çalışmaz.']],
    ]],
    'istatistik' => ['İstatistikler', 'ti-chart-bar', [
      'Gösterge sayaçları' => [
        ['total_online_status', 'Çevrimiçi sayısını göster', 's', ''], ['online', 'Çevrimiçi (sabit değer)', 't', 'Boşsa gerçek değer kullanılır.'],
        ['today_login_status', 'Bugünkü girişleri göster', 's', ''], ['todaylogin', 'Bugünkü giriş (sabit)', 't', ''],
        ['total_account_status', 'Toplam hesabı göster', 's', ''], ['totalaccount', 'Toplam hesap (sabit)', 't', ''],
        ['total_player_status', 'Toplam karakteri göster', 's', ''], ['totalplayer', 'Toplam karakter (sabit)', 't', ''],
      ],
    ]],
    'sosyal' => ['Sosyal medya', 'ti-brand-discord', [
      'Video ve ağlar' => [
        ['youtube', 'YouTube bağlantısı', 't', ''], ['instagram', 'Instagram bağlantısı', 't', ''],
        ['facebook', 'Facebook bağlantısı', 't', ''], ['facebook_status', 'Facebook göster', 's', ''], ['facebook_like_status', 'Facebook beğen kutusu', 's', ''],
        ['discord_status', 'Discord göster', 's', ''], ['discord_link', 'Discord bağlantısı', 't', ''], ['discord_id', 'Discord sunucu ID', 't', ''],
        ['whatsapp_status', 'WhatsApp göster', 's', ''], ['whatsapp_link', 'WhatsApp bağlantısı', 't', ''],
        ['telegram_status', 'Telegram göster', 's', ''], ['telegram_link', 'Telegram bağlantısı', 't', ''],
        ['tiktok_status', 'TikTok göster', 's', ''], ['tiktok_link', 'TikTok bağlantısı', 't', ''],
      ],
    ]],
    'market' => ['Market ve destek', 'ti-shopping-cart', [
      'Mağaza' => [
        ['shop_status', 'Mağaza açık', 's', 'Kapalıyken oyuncular markete giremez.'], ['shop_recaptcha_status', 'Mağazada reCAPTCHA', 's', 'Anahtarlar tanımlıysa açın.'],
        ['happy_hour', 'Mutlu saat', 's', 'EP yüklemelerine bonus uygular.'], ['happy_hour_discount', 'Mutlu saat bonusu (%)', 't', ''],
        ['wheelcoins', 'Çark bedeli (EP)', 't', ''], ['wheel', 'Çark açık (1/0)', 't', ''],
      ],
      'Destek' => [['ticket_status', 'Destek talebi açık', 's', 'Oyuncular destek talebi oluşturabilir.'], ['mutual', 'Destek adresi', 't', 'Site adresindeki yol, örn: destek']],
    ]],
  ];
  $toplamAlan = 0; foreach ($sekmeler as $sk) { foreach ($sk[2] as $g) { $toplamAlan += count($g); } }
  $siteUrl = base_url('oyun/');
  $resimUrl = function ($p) use ($siteUrl) {
    $p = trim((string) $p);
    if ($p === '' || $p === '#') { return ''; }
    return preg_match('#^https?://#i', $p) ? $p : $siteUrl . ltrim($p, '/');
  };
  $acik = function ($k) use ($S) { return (string) ($S[$k] ?? '0') === '1'; };
?>
<style>
.sv-stat{display:flex;align-items:center;gap:14px}.sv-stat .av{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:22px}
.sv-hint{font-size:12px;color:var(--tblr-secondary,#667382);margin-top:3px}
.sv-savebar{position:sticky;bottom:12px;z-index:30;display:none}.sv-savebar.on{display:block}
.sv-thumb{width:56px;height:38px;object-fit:cover;border-radius:6px;background:#e9ecef}
.sv-sw .form-check{min-height:auto;margin:0}.sv-swrow{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:8px;height:100%}
.sv-swrow small{display:block;color:var(--tblr-secondary,#667382)}
.sv-empty{padding:34px;text-align:center;color:var(--tblr-secondary,#667382)}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col">
        <div class="page-pretitle">Oyuncu Sitesi <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div>
        <h1 class="page-title">Site Vitrin</h1>
      </div>
      <div class="col-auto d-flex gap-2">
        <?php if (is_file(FCPATH . 'oyun/index.php')): ?><a class="btn btn-outline-primary" href="<?=esc($siteUrl)?>" target="_blank" rel="noopener">Siteyi aç</a><?php endif; ?>
        <?php if ($canEdit): ?><button type="button" class="btn btn-outline-secondary" id="svCache">Önbelleği temizle</button><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="row row-cards mb-3">
    <div class="col-6 col-lg-3"><div class="card card-body sv-stat"><span class="av bg-blue-lt text-blue">&#9776;</span><div><div class="h2 m-0"><?=count($newsList ?? [])?></div><div class="text-muted">Haber</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card card-body sv-stat"><span class="av bg-green-lt text-green">&#8681;</span><div><div class="h2 m-0"><?=count($packs ?? [])?></div><div class="text-muted">İndirme bağlantısı</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card card-body sv-stat"><span class="av bg-<?=$acik('register_status') ? 'green' : 'red'?>-lt text-<?=$acik('register_status') ? 'green' : 'red'?>">&#9998;</span><div><div class="h3 m-0"><?=$acik('register_status') ? 'Açık' : 'Kapalı'?></div><div class="text-muted">Yeni kayıt</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card card-body sv-stat"><span class="av bg-<?=$acik('shop_status') ? 'green' : 'red'?>-lt text-<?=$acik('shop_status') ? 'green' : 'red'?>">&#9733;</span><div><div class="h3 m-0"><?=$acik('shop_status') ? 'Açık' : 'Kapalı'?></div><div class="text-muted">Mağaza</div></div></div></div>
  </div>

  <?=view('partials/nasil_kullanilir', [
    'nkKey'     => 'sitevitrin',
    'nkDurum'   => 'anlik',
    'nkOzet'    => 'Oyuncu sitesinin ana sayfasını (ayarlar, indirme bağlantıları, haberler) buradan yönetirsiniz.',
    'nkAdimlar' => [
      'Sekmelerden ilgili bölümü seçin, değişiklik yapınca altta çıkan **Değişiklikleri kaydet** çubuğuna basın.',
      '**İndirmeler** oyuncunun sitede gördüğü client linkleridir; **Haberler** ana sayfa haber akışıdır.',
      'Her kayıttan sonra site önbelleği temizlenir; değişiklik sitede hemen görünür.',
    ],
  ])?>

  <div class="card">
    <div class="card-header">
      <ul class="nav nav-tabs card-header-tabs" role="tablist">
        <?php $i = 0; foreach ($sekmeler as $id => $sk): ?>
          <li class="nav-item"><a class="nav-link <?=$i === 0 ? 'active' : ''?>" data-bs-toggle="tab" href="#sv-<?=$id?>" role="tab"><?=esc($sk[0])?></a></li>
        <?php $i++; endforeach; ?>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#sv-indir" role="tab">İndirmeler <span class="badge bg-secondary-lt ms-1"><?=count($packs ?? [])?></span></a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#sv-haber" role="tab">Haberler <span class="badge bg-secondary-lt ms-1"><?=count($newsList ?? [])?></span></a></li>
      </ul>
    </div>
    <div class="card-body">
      <form id="svAyar">
        <?=csrf_field()?>
        <div class="tab-content">
          <?php $i = 0; foreach ($sekmeler as $id => $sk): ?>
            <div class="tab-pane <?=$i === 0 ? 'active show' : ''?>" id="sv-<?=$id?>" role="tabpanel">
              <?php foreach ($sk[2] as $baslik => $alanlar): ?>
                <h4 class="mb-3 mt-1"><?=esc($baslik)?></h4>
                <div class="row g-3 mb-4">
                  <?php foreach ($alanlar as [$k, $etiket, $tur, $ipucu]): ?>
                    <div class="col-md-6 col-xl-4">
                      <?php if ($tur === 's'): $on = $acik($k); ?>
                        <div class="sv-swrow sv-sw">
                          <div><b><?=esc($etiket)?></b><?php if ($ipucu): ?><small><?=esc($ipucu)?></small><?php endif; ?></div>
                          <label class="form-check form-switch m-0"><input class="form-check-input sv-switch" type="checkbox" data-k="<?=$k?>" <?=$on ? 'checked' : ''?> <?=$dis?>></label>
                        </div>
                      <?php else: ?>
                        <label class="form-label"><?=esc($etiket)?></label>
                        <input type="text" class="form-control sv-field" name="<?=$k?>" maxlength="150" value="<?=$v($k)?>" <?=$dis?>>
                        <?php if ($ipucu): ?><div class="sv-hint"><?=esc($ipucu)?></div><?php endif; ?>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php $i++; endforeach; ?>
        </div>
      </form>

      <div class="tab-content">
        <div class="tab-pane" id="sv-indir" role="tabpanel">
          <div class="d-flex justify-content-between align-items-center mb-3"><h4 class="m-0">İndirme bağlantıları</h4>
            <?php if ($canAdd): ?><button type="button" class="btn btn-primary" id="svPackYeni">Yeni bağlantı</button><?php endif; ?></div>
          <?php if (empty($packs)): ?><div class="sv-empty">Henüz indirme bağlantısı yok.</div><?php else: ?>
          <div class="table-responsive"><table class="table table-vcenter">
            <thead><tr><th>Ad</th><th>Boyut</th><th>Bağlantı</th><th>Tarih</th><th style="width:150px"></th></tr></thead>
            <tbody>
            <?php foreach ($packs as $p): ?>
              <tr data-id="<?=(int) $p['id']?>" data-json="<?=esc(json_encode($p, JSON_UNESCAPED_UNICODE))?>">
                <td class="fw-bold"><?=esc($p['name'])?></td><td><span class="badge bg-blue-lt"><?=esc($p['size'])?></span></td>
                <td class="text-truncate" style="max-width:340px"><a href="<?=esc($p['url'])?>" target="_blank" rel="noopener noreferrer"><?=esc($p['url'])?></a></td><td class="text-muted"><?=esc($p['tarih'])?></td>
                <td class="text-end text-nowrap">
                  <?php if ($canEdit): ?><button type="button" class="btn btn-sm btn-outline-primary sv-pack-duz">Düzenle</button><?php endif; ?>
                  <?php if ($canDel): ?><button type="button" class="btn btn-sm btn-outline-danger sv-sil" data-url="IndirSil">Sil</button><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table></div><?php endif; ?>
        </div>

        <div class="tab-pane" id="sv-haber" role="tabpanel">
          <div class="d-flex justify-content-between align-items-center mb-3"><h4 class="m-0">Haberler / duyurular</h4>
            <?php if ($canAdd): ?><button type="button" class="btn btn-primary" id="svHaberYeni">Yeni haber</button><?php endif; ?></div>
          <?php if (empty($newsList)): ?><div class="sv-empty">Henüz haber yok.</div><?php else: ?>
          <div class="table-responsive"><table class="table table-vcenter">
            <thead><tr><th style="width:70px"></th><th>Başlık</th><th>Özet</th><th>Tarih</th><th style="width:150px"></th></tr></thead>
            <tbody>
            <?php foreach ($newsList as $n): $img = $resimUrl($n['image'] ?? ''); ?>
              <tr data-id="<?=(int) $n['id']?>" data-json="<?=esc(json_encode($n, JSON_UNESCAPED_UNICODE))?>">
                <td><?php if ($img): ?><img class="sv-thumb" src="<?=esc($img)?>" alt="" loading="lazy" onerror="this.style.visibility='hidden'"><?php else: ?><span class="sv-thumb d-block"></span><?php endif; ?></td>
                <td class="fw-bold"><?=esc($n['title'])?></td><td class="text-muted text-truncate" style="max-width:360px"><?=esc($n['content2'])?></td><td class="text-muted"><?=esc($n['tarih'])?></td>
                <td class="text-end text-nowrap">
                  <?php if ($canEdit): ?><button type="button" class="btn btn-sm btn-outline-primary sv-haber-duz">Düzenle</button><?php endif; ?>
                  <?php if ($canDel): ?><button type="button" class="btn btn-sm btn-outline-danger sv-sil" data-url="HaberSil">Sil</button><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($canEdit): ?>
  <div class="sv-savebar" id="svBar"><div class="card border-primary"><div class="card-body py-2 d-flex justify-content-between align-items-center">
    <span><b>Kaydedilmemiş değişiklikler var.</b> <span class="text-muted">Ayarlar sekmelerinde yaptığınız değişiklikler kaydedilene kadar sitede görünmez.</span></span>
    <span class="d-flex gap-2"><button type="button" class="btn btn-outline-secondary" id="svIptal">Vazgeç</button><button type="button" class="btn btn-primary" id="svKaydet">Değişiklikleri kaydet</button></span>
  </div></div></div>
  <?php endif; ?>
</div>

<div class="modal modal-blur fade" id="svModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
  <form id="svForm">
    <div class="modal-header"><h5 class="modal-title" id="svBaslik"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="svGovde"></div>
    <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">Vazgeç</button><button type="submit" class="btn btn-primary">Kaydet</button></div>
  </form>
</div></div></div>

<script>
(function(){
  var B = '<?=base_url('SiteVitrin')?>/';
  var CN = '<?=csrf_token()?>', CH = '<?=csrf_hash()?>';
  function esc(s){ return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function mesaj(ok, t){
    if (window.Swal) { Swal.fire({icon: ok?'success':'error', title: ok?'Başarılı':'Hata', text: t||'', timer: ok?1500:undefined}); } else { alert(t||''); }
  }
  function gonder(ep, fd, bitti){
    fd.set(CN, CH);
    fetch(B+ep, {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(j){ var ok = j.type==='success'; mesaj(ok, j.success||j.error); if (ok) { bitti(j); } })
      .catch(function(){ mesaj(false, 'İstek başarısız'); });
  }
  function yenile(){ setTimeout(function(){ location.reload(); }, 900); }
  function alan(ad, et, deger, tip){
    var d = esc(deger);
    return '<div class="mb-3"><label class="form-label">'+et+'</label>'+(tip==='ta'
      ? '<textarea class="form-control" rows="4" name="'+ad+'">'+d+'</textarea>'
      : '<input class="form-control" name="'+ad+'" value="'+d+'">')+'</div>';
  }
  var modal, aktif = '';
  function ac(baslik, html, ep){
    document.getElementById('svBaslik').textContent = baslik;
    document.getElementById('svGovde').innerHTML = html; aktif = ep;
    modal = modal || bootstrap.Modal.getOrCreateInstance(document.getElementById('svModal')); modal.show();
  }
  function packForm(p){ p = p||{};
    return '<input type="hidden" name="id" value="'+(p.id||0)+'">'+alan('name','Paket adı',p.name||'')+alan('url','İndirme bağlantısı',p.url||'')
      +'<div class="row"><div class="col-md-6">'+alan('size','Boyut (ör. 1.2 GB)',p.size||'')+'</div><div class="col-md-6">'+alan('image','Görsel yolu (boşsa varsayılan)',p.image||'')+'</div></div>'
      +'<input type="hidden" name="type" value="'+(p.type||0)+'">';
  }
  function haberForm(n){ n = n||{};
    return '<input type="hidden" name="id" value="'+(n.id||0)+'">'+alan('title','Başlık',n.title||'')+alan('content2','Kısa özet',n.content2||'')+alan('content','İçerik',n.content||'','ta')+alan('image','Görsel yolu (boşsa varsayılan)',n.image||'');
  }
  function satir(el){ return JSON.parse(el.closest('tr').getAttribute('data-json')); }
  document.addEventListener('click', function(e){
    var t = e.target;
    if (t.id==='svPackYeni') ac('Yeni indirme bağlantısı', packForm(), 'IndirKaydet');
    else if (t.id==='svHaberYeni') ac('Yeni haber', haberForm(), 'HaberKaydet');
    else if (t.classList.contains('sv-pack-duz')) ac('İndirme bağlantısını düzenle', packForm(satir(t)), 'IndirKaydet');
    else if (t.classList.contains('sv-haber-duz')) ac('Haberi düzenle', haberForm(satir(t)), 'HaberKaydet');
    else if (t.classList.contains('sv-sil')) {
      if (!confirm('Kayıt silinsin mi?')) return;
      var fd = new FormData(); fd.set('id', t.closest('tr').getAttribute('data-id')); gonder(t.getAttribute('data-url'), fd, yenile);
    } else if (t.id==='svCache') { gonder('OnbellekTemizle', new FormData(), function(){}); }
  });
  document.getElementById('svForm').addEventListener('submit', function(e){ e.preventDefault(); gonder(aktif, new FormData(this), function(){ modal.hide(); yenile(); }); });
  var ayar = document.getElementById('svAyar'), bar = document.getElementById('svBar');
  function degisti(){ if (bar) { bar.classList.add('on'); } }
  ayar.addEventListener('input', degisti); ayar.addEventListener('change', degisti);
  function kaydetAyar(){
    var fd = new FormData(ayar);
    document.querySelectorAll('.sv-switch').forEach(function(c){ fd.set(c.getAttribute('data-k'), c.checked ? '1' : '0'); });
    gonder('AyarKaydet', fd, function(){ if (bar) { bar.classList.remove('on'); } yenile(); });
  }
  ayar.addEventListener('submit', function(e){ e.preventDefault(); kaydetAyar(); });
  var kb = document.getElementById('svKaydet'); if (kb) { kb.addEventListener('click', kaydetAyar); }
  var ib = document.getElementById('svIptal'); if (ib) { ib.addEventListener('click', function(){ location.reload(); }); }
})();
</script>
<?=view('Static/Footer')?>
