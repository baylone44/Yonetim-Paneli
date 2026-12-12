<?=view('Static/Header')?>
<?php
  $h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
  $fmt = function ($b) {
    $b = (float) $b;
    foreach (['B', 'KB', 'MB', 'GB'] as $i => $u) {
      if ($b < 1024 || $i === 3) { return ($i ? number_format($b, 2, ',', '.') : (int) $b) . ' ' . $u; }
      $b /= 1024;
    }
  };
  $dis = $canEdit ? '' : 'disabled';
  $links = $cfg['links'];
?>
<style>
  .op{--op-line:#e6e9ef;--op-mute:#667085;--op-card:#fff;--op-acc:#c8891f;--op-soft:#f7f8fa}
  body.theme-dark .op{--op-line:#223044;--op-mute:#98a6b8;--op-card:#111a27;--op-soft:#0d1520}
  .op .op-card{background:var(--op-card);border:1px solid var(--op-line);border-radius:14px;box-shadow:0 1px 2px rgba(16,24,40,.05)}

  .op-hero{display:flex;gap:28px;align-items:center;justify-content:space-between;padding:26px 28px;border-radius:18px;color:#f3e9d5;
    background:radial-gradient(900px 320px at 12% -20%,rgba(224,160,48,.28),transparent 60%),linear-gradient(135deg,#17110c 0%,#241a10 55%,#100c09 100%);
    border:1px solid #3a2a17}
  .op .op-hero h1{color:#fff !important;font-size:1.9rem;font-weight:800;letter-spacing:.2px;margin:0}
  .op-kicker{color:#e0a030;font-size:.72rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase;margin-bottom:4px}
  .op-pill{display:inline-flex;align-items:center;gap:8px;padding:5px 14px;border-radius:99px;font-weight:700;font-size:.86rem}
  .op-pill i{width:9px;height:9px;border-radius:50%;background:currentColor;box-shadow:0 0 0 4px rgba(255,255,255,.08)}
  .op-pill.ok{background:rgba(52,199,123,.16);color:#5fe0a0}
  .op-pill.bk{background:rgba(240,90,70,.18);color:#ff8d78}
  .op-nums{display:flex;flex-wrap:wrap;gap:10px;margin:18px 0 20px}
  .op-num{min-width:104px;padding:9px 14px;border-radius:10px;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}
  .op-num span{display:block;font-size:.7rem;color:#b9a888;text-transform:uppercase;letter-spacing:.08em}
  .op-num b{font-size:1.15rem;color:#fff}
  .op .btn.op-btn-gold{background:linear-gradient(180deg,#f0b648,#c8891f) !important;border:0;color:#1c1206 !important;font-weight:700}
  .op .btn.op-btn-gold:hover{filter:brightness(1.07)}
  .op .btn.op-btn-ghost{background:transparent !important;border:1px solid rgba(255,255,255,.28) !important;color:#f3e9d5 !important;font-weight:600}
  .op .btn.op-btn-ghost:hover{color:#fff !important;background:rgba(255,255,255,.09) !important}
  .op-shot{position:relative;flex:0 0 auto;width:475px;height:219px;border-radius:12px;overflow:hidden;border:1px solid #5a4222;box-shadow:0 18px 40px rgba(0,0,0,.45);background:#100c09}
  .op-shot iframe{width:1188px;height:548px;border:0;transform:scale(.4);transform-origin:0 0;pointer-events:none}
  .op-shot a{position:absolute;inset:0;display:flex;align-items:flex-end;justify-content:flex-end;padding:8px}
  .op-shot a span{background:rgba(0,0,0,.72);color:#fff;font-size:.72rem;padding:3px 10px;border-radius:99px}
  @media (max-width:1199px){.op-shot{display:none}}

  .op-tog{display:flex;align-items:center;gap:16px;padding:18px 20px;height:100%;cursor:pointer;margin:0;transition:border-color .15s,background .15s}
  .op-tog .op-ic{flex:0 0 46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--op-soft);color:var(--op-mute)}
  .op-tog .op-tx{flex:1;min-width:0}
  .op-tog .op-tx b{display:block;font-size:1rem}
  .op-tog .op-tx small{color:var(--op-mute)}
  .op-tog .form-check{margin:0;padding:0}
  .op-tog .form-check-input{float:none;margin:0;width:3.4rem;height:1.8rem;cursor:pointer}
  .op .op-tog.red:has(input:checked){border-color:#f0a595;background:linear-gradient(0deg,rgba(240,90,70,.07),rgba(240,90,70,.07)),var(--op-card)}
  .op-tog.red:has(input:checked) .op-ic{background:rgba(240,90,70,.15);color:#e0533d}
  .op .op-tog.red .form-check-input:checked{background-color:#e0533d !important;border-color:#e0533d !important}
  .op .op-tog.gold:has(input:checked){border-color:#e8c27c;background:linear-gradient(0deg,rgba(224,160,48,.08),rgba(224,160,48,.08)),var(--op-card)}
  .op-tog.gold:has(input:checked) .op-ic{background:rgba(224,160,48,.18);color:var(--op-acc)}
  .op .op-tog.gold .form-check-input:checked{background-color:var(--op-acc) !important;border-color:var(--op-acc) !important}

  .op-tabs{display:inline-flex;flex-wrap:wrap;gap:4px;padding:5px;border-radius:12px;background:var(--op-card);border:1px solid var(--op-line);margin-bottom:16px}
  .op-tab{display:flex;align-items:center;gap:8px;border:0;background:none;color:var(--op-mute);padding:9px 18px;font-weight:700;border-radius:8px}
  .op-tab.active{background:#1d160e;color:#ffd88a}
  body.theme-dark .op-tab.active{background:#e0a030;color:#1c1206}
  .op-pane{display:none}.op-pane.active{display:block}

  .op-title{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 20px;border-bottom:1px solid var(--op-line)}
  .op-h{font-weight:800;font-size:.98rem;margin:0}
  .op-s{font-size:.8rem;color:var(--op-mute)}
  .op-body{padding:18px 20px}
  .op-row{display:grid;grid-template-columns:minmax(0,260px) minmax(0,1fr);gap:8px 28px;padding:20px;border-bottom:1px solid var(--op-line)}
  .op-row:last-of-type{border-bottom:0}
  @media (max-width:767px){.op-row{grid-template-columns:1fr}}
  .op-save{position:sticky;bottom:0;z-index:5;display:flex;justify-content:flex-end;padding:12px 20px;background:var(--op-card);border-top:1px solid var(--op-line);border-radius:0 0 14px 14px}

  .op-drop{border:2px dashed #d9c397;border-radius:12px;padding:30px 16px;text-align:center;cursor:pointer;transition:.15s;background:rgba(224,160,48,.05)}
  .op-drop.over,.op-drop:hover{border-color:var(--op-acc);background:rgba(224,160,48,.12)}
  .op-drop .op-ico{width:42px;height:42px;color:var(--op-acc)}
  .op-file{display:flex;align-items:center;gap:12px}
  .op-ext{flex:0 0 42px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:var(--op-soft);border:1px solid var(--op-line);font-size:.65rem;font-weight:800;color:var(--op-mute);text-transform:uppercase}
  .op-mono{font-family:ui-monospace,Consolas,monospace;font-size:.8rem;word-break:break-all}
  .op-q{border:1px solid var(--op-line);border-radius:10px;padding:10px 12px;margin-top:8px}
  .op-q .progress{height:6px}
  details.op-more>summary{cursor:pointer;padding:15px 20px;font-weight:800}
</style>

<div class="container-xl op">
  <div class="op-hero mt-3 mb-3">
    <div>
      <div class="op-kicker">Oto Yama</div>
      <div class="d-flex flex-wrap align-items-center gap-3">
        <h1>Otopack</h1>
        <b id="stDurum" class="op-pill <?=$cfg['maintenance'] ? 'bk' : 'ok'?>"><i></i><?=$cfg['maintenance'] ? 'Bakımda' : 'Açık'?></b>
      </div>
      <div class="op-nums">
        <div class="op-num"><span>Sürüm</span><b id="stVer">v<?=$h($cfg['version'])?></b></div>
        <div class="op-num"><span>Dosya</span><b id="stDosya"><?=$totals['count']?></b></div>
        <div class="op-num"><span>Boyut</span><b><?=$h($fmt($totals['size']))?></b></div>
        <div class="op-num"><span>İndirme</span><b id="stDl"><?=number_format($totals['downloads'], 0, ',', '.')?></b></div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($istemciVar)): ?>
          <a class="btn op-btn-gold" href="<?=base_url('Otopack/Istemci')?>">Otopack İstemcisini İndir (.zip)</a>
        <?php else: ?>
          <span class="badge bg-yellow-lt align-self-center">Otopack.exe sunucuda yok (writable/otopack/istemci/)</span>
        <?php endif; ?>
        <a class="btn op-btn-ghost" href="<?=$h($listUrl)?>" target="_blank" rel="noopener">Pencereyi büyük aç</a>
      </div>
    </div>
    <div class="op-shot">
      <iframe src="<?=$h($listUrl)?>index.html?v=<?=time()?>" scrolling="no" tabindex="-1" title="Otopack penceresi önizlemesi"></iframe>
      <a href="<?=$h($listUrl)?>" target="_blank" rel="noopener"><span>Oyuncunun gördüğü pencere</span></a>
    </div>
  </div>

  <?php if (!$dirOk): ?>
    <div class="alert alert-danger">Yayın dizini oluşturulamadı veya yazılabilir değil: <code><?=$h($packDir)?></code>. Ayarlar sekmesinden başka bir dizin seçin.</div>
  <?php endif; ?>

  <?php // Anahtarlar opAyar formuna baglidir (form="opAyar"); degisince form kendiliginden kaydedilir ?>
  <div class="row g-3 mb-3">
    <div class="col-md-6">
      <label class="op-card op-tog red">
        <span class="op-ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10h3v-3l-3.5 -3.5a6 6 0 0 1 8 8l6 6a2 2 0 0 1 -3 3l-6 -6a6 6 0 0 1 -8 -8l3.5 3.5"/></svg></span>
        <span class="op-tx"><b>Bakım modu</b><small>Açıkken oyun başlatılamaz, oyunculara bakım uyarısı gösterilir.</small></span>
        <span class="form-check form-switch"><input class="form-check-input op-anahtar" type="checkbox" name="maintenance" value="1" form="opAyar" <?=$cfg['maintenance'] ? 'checked' : ''?> <?=$dis?>></span>
      </label>
    </div>
    <div class="col-md-6">
      <label class="op-card op-tog gold">
        <span class="op-ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><circle cx="12" cy="16" r="1"/><path d="M8 11v-4a4 4 0 0 1 8 0v4"/></svg></span>
        <span class="op-tx"><b>Yalnız Otopack ile giriş</b><small>Açıkken oyun exe'sine doğrudan tıklayınca oyun açılmaz.</small></span>
        <span class="form-check form-switch"><input class="form-check-input op-anahtar" type="checkbox" name="launcher_lock" value="1" form="opAyar" <?=!empty($cfg['launcher_lock']) ? 'checked' : ''?> <?=$dis?>></span>
      </label>
    </div>
  </div>

  <?=view('partials/nasil_kullanilir', [
    'nkKey'     => 'otopack',
    'nkDurum'   => 'anlik',
    'nkOzet'    => 'Oyuncuların oyun istemcisini (client) otomatik güncelleyen yama sistemini buradan yönetirsiniz.',
    'nkAdimlar' => [
      '**Yama Dosyaları** sekmesinde güncellenen dosyaları sürükleyip bırakın; **Hedef klasör** dosyanın oyun klasöründe gideceği yerdir (boşsa pack).',
      'Bir şey ters giderse tablodaki **Geçmiş** ile önceki sürüme dönün, gereksiz dosyayı **Kaldır** ile çıkarın.',
      '**Pencere Görünümü** sekmesinde oyuncunun Otopack penceresinde gördüğü yazı, resim, düğme ve haberleri değiştirip **Kaydet**\'e basın.',
      '**Bakım modu** ve **Yalnız Otopack ile giriş** anahtarları değiştirdiğiniz anda kaydedilir. Oyunculara vereceğiniz dosya üstteki **Otopack İstemcisini İndir** düğmesidir.',
    ],
    'nkIpucu'   => 'Liste/imza bozulduysa "Listeleri yeniden üret" düğmesine basın. Yükleme kısıtlıysa AI Sistem Doktoru (sağ alt) PHP yükleme limitlerini ve yazma izinlerini kontrol eder.',
  ])?>

  <div class="op-tabs" role="tablist">
    <button type="button" class="op-tab active" data-pane="dosya">Yama Dosyaları</button>
    <button type="button" class="op-tab" data-pane="gorunum">Pencere Görünümü</button>
    <button type="button" class="op-tab" data-pane="ayar">Ayarlar</button>
  </div>

  <!-- 1) Yama dosyalari -->
  <div class="op-pane active mb-4" data-pane="dosya">
    <div class="row g-3 align-items-start">
      <?php if ($canEdit): ?>
      <div class="col-lg-4">
        <div class="op-card">
          <div class="op-title"><h3 class="op-h">Yeni yama yükle</h3></div>
          <div class="op-body">
            <div class="op-drop" id="opDrop">
              <svg xmlns="http://www.w3.org/2000/svg" class="op-ico" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M7 18a4.6 4.4 0 0 1 0 -9a5 4.5 0 0 1 11 2h1a3.5 3.5 0 0 1 0 7h-1"/><path d="M9 15l3 -3l3 3"/><path d="M12 12l0 9"/></svg>
              <div class="mt-2"><b>Dosyaları buraya sürükleyin</b></div>
              <div class="op-s">veya tıklayıp seçin</div>
              <input type="file" id="opFile" multiple hidden>
            </div>
            <label class="form-label mt-3">Hedef klasör (oyun klasörü içinde)</label>
            <input class="form-control" id="opYol" value="pack" placeholder="örn: pack veya locale/tr">
            <div class="op-s mt-1">Oyun exe'si gibi ana klasör dosyaları için boş bırakın.</div>
            <label class="form-check mt-3 mb-3">
              <input class="form-check-input" type="checkbox" id="opBump" checked>
              <span class="form-check-label">Yüklemeden sonra sürümü artır</span>
            </label>
            <button type="button" class="btn op-btn-gold w-100" id="opUploadBtn">Dosya Seç</button>
            <div id="opQueue"></div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="<?=$canEdit ? 'col-lg-8' : 'col-12'?>">
        <div class="op-card">
          <div class="op-title">
            <h3 class="op-h">Yayındaki dosyalar</h3>
            <?php if ($canEdit): ?><button type="button" class="btn btn-outline-secondary btn-sm" id="opYenile">Listeleri yeniden üret</button><?php endif; ?>
          </div>
          <div class="table-responsive">
            <table class="table table-vcenter card-table mb-0">
              <thead><tr><th>Dosya</th><th>Boyut</th><th class="text-end">İndirme</th><th class="w-1"></th></tr></thead>
              <tbody id="opRows">
              <?php if (!$files): ?>
                <tr><td colspan="4" class="text-muted text-center py-5">Henüz yayınlanmış dosya yok. Soldan yükleyin.</td></tr>
              <?php endif; ?>
              <?php foreach ($files as $f):
                $ad = basename($f['name']); $klasor = substr($f['name'], 0, -strlen($ad)); $uz = substr((string) pathinfo($ad, PATHINFO_EXTENSION), 0, 4); ?>
                <tr data-name="<?=$h($f['name'])?>">
                  <td title="<?=$h($f['name'])?> · MD5: <?=$h($f['md5'])?> · CRC32: <?=$h($f['crc32'])?>">
                    <div class="op-file">
                      <span class="op-ext"><?=$h($uz !== '' ? $uz : '?')?></span>
                      <div>
                        <b><?=$h($ad)?></b><?=$f['exists'] ? '' : ' <span class="badge bg-red-lt">diskte yok</span>'?>
                        <div class="op-s"><?=$h($klasor !== '' ? $klasor : 'ana klasör')?> · <?=$h($f['updated'])?></div>
                      </div>
                    </div>
                  </td>
                  <td class="text-nowrap"><?=$h($fmt($f['size']))?></td>
                  <td class="text-end"><?=number_format((int) $f['downloads'], 0, ',', '.')?></td>
                  <td class="text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary op-his"><?=$f['history_count'] ? 'Geçmiş (' . $f['history_count'] . ')' : 'Geçmiş'?></button>
                    <?php if ($canEdit): ?><button type="button" class="btn btn-sm btn-outline-danger op-del">Kaldır</button><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- 2) Pencere gorunumu -->
  <div class="op-pane mb-4" data-pane="gorunum">
    <form id="opDuyuru" class="op-card">
      <div class="op-row">
        <div>
          <div class="op-h">Logo yazısı</div>
          <div class="op-s">Pencerenin sol üstü. İlk kısım sarı, ikinci kısım açık renk görünür.</div>
        </div>
        <div>
        <div class="row g-2">
          <div class="col-md-4"><input class="form-control" name="site_name" maxlength="24" value="<?=$h($cfg['site_name'])?>" placeholder="LOTUS" <?=$dis?>></div>
          <div class="col-md-4"><input class="form-control" name="site_name2" maxlength="24" value="<?=$h($cfg['site_name2'])?>" placeholder="METIN2" <?=$dis?>></div>
        </div>
        </div>
      </div>

      <div class="op-row">
        <div>
          <div class="op-h">Üst banner</div>
          <div class="op-s">Büyük alandaki yazılar ve resimler. Boş bıraktığınız yazı otomatik doldurulur.</div>
        </div>
        <div>
        <div class="row g-2 mb-3">
          <div class="col-md-3"><label class="form-label">Etiket</label><input class="form-control" name="banner_tag" value="<?=$h($cfg['banner_tag'] ?? '')?>" placeholder="YENİ GÜNCELLEME" <?=$dis?>></div>
          <div class="col-md-4"><label class="form-label">Başlık</label><input class="form-control" name="banner_title" value="<?=$h($cfg['banner_title'] ?? '')?>" placeholder="Sürüm <?=$h($cfg['version'])?> yayında" <?=$dis?>></div>
          <div class="col-md-5"><label class="form-label">Alt yazı</label><input class="form-control" name="banner_text" value="<?=$h($cfg['banner_text'] ?? '')?>" placeholder="Kısa alt yazı" <?=$dis?>></div>
        </div>
        <div class="row g-3">
          <?php foreach (['hero' => 'Banner resmi (788×224)', 'box' => 'Küçük kutu resmi (186×164)'] as $slot => $baslik): $res = $cfg[$slot . '_img'] ?? ''; ?>
            <div class="col-md-6">
              <label class="form-label"><?=$h($baslik)?></label>
              <input class="form-control" type="file" name="<?=$slot?>_img" accept="image/jpeg,image/png,image/gif" <?=$dis?>>
              <?php if ($res !== ''): ?>
                <div class="d-flex align-items-center gap-3 mt-2">
                  <img src="<?=$h($listUrl . 'images/' . $res)?>?v=<?=time()?>" alt="" style="max-height:60px;max-width:180px;border-radius:4px">
                  <label class="form-check m-0"><input class="form-check-input" type="checkbox" name="<?=$slot?>_sil" value="1" <?=$dis?>><span class="form-check-label">Resmi kaldır</span></label>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        </div>
      </div>

      <div class="op-row">
        <div>
          <div class="op-h">Sağ üst düğmeler</div>
          <div class="op-s">Soldaki kutu düğmenin adı, sağdaki açacağı adres.</div>
        </div>
        <div>
        <?php foreach ($links as $l): ?>
          <div class="row g-2 mb-2">
            <div class="col-4 col-md-3"><input class="form-control" name="link_label[]" value="<?=$h($l['label'])?>" <?=$dis?>></div>
            <div class="col-8 col-md-9"><input class="form-control" name="link_url[]" value="<?=$h($l['url'])?>" placeholder="<?=$h(isset($autoLinks[$l['key']]) ? 'Boşsa otomatik: ' . $autoLinks[$l['key']] : ($l['key'] === 'play' ? 'https:// (boşsa düğme görünmez)' : 'https:// (boşsa tıklanmaz)'))?>" <?=$dis?>></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>

      <div class="op-row">
        <div>
          <div class="op-h">Haberler ve güncelleme notları</div>
          <div class="op-s">Haber kutusu boşsa pencerede güncelleme notları gösterilir.</div>
        </div>
        <div>
        <div class="row g-3">
          <div class="col-lg-6">
            <label class="form-label">Güncelleme notları (her satır bir madde)</label>
            <textarea class="form-control" name="notes" rows="5" <?=$dis?>><?=$h($cfg['notes'])?></textarea>
          </div>
          <div class="col-lg-6">
            <label class="form-label">Haberler (en çok 5 satır: KATEGORİ|TARİH|Başlık)</label>
            <textarea class="form-control" name="news" rows="5" placeholder="ETKİNLİK|01.12.2026|Hafta sonu çift EXP" <?=$dis?>><?php foreach ((array) ($cfg['news'] ?? []) as $n) { echo $h($n['cat'] . '|' . $n['date'] . '|' . $n['title']) . "\n"; } ?></textarea>
          </div>
        </div>
        </div>
      </div>
      <?php if ($canEdit): ?><div class="op-save"><button class="btn btn-primary" type="submit">Görünümü Kaydet</button></div><?php endif; ?>
    </form>
  </div>

  <!-- 3) Ayarlar -->
  <div class="op-pane mb-4" data-pane="ayar">
    <form id="opAyar" class="op-card mb-3">
      <div class="op-row">
        <div><div class="op-h">Sürüm ve bakım mesajı</div><div class="op-s">Mesaj, bakım modu açıkken oyuncuya gösterilir.</div></div>
        <div class="row g-2">
          <div class="col-md-4"><label class="form-label">Aktif yama sürümü</label><input class="form-control" name="version" value="<?=$h($cfg['version'])?>" placeholder="1.0.4" <?=$dis?>></div>
          <div class="col-md-8"><label class="form-label">Bakım mesajı</label><input class="form-control" name="maintenance_msg" value="<?=$h($cfg['maintenance_msg'])?>" <?=$dis?>></div>
        </div>
      </div>
      <div class="op-row">
        <div><div class="op-h">Oyun girişi kilidi</div><div class="op-s">Anahtar yukarıda.</div></div>
        <div class="op-s">Kilidin oyuncularda etkili olması için yeni <b>Metin2Distribute.exe</b> dosyasını <b>Yama Dosyaları</b> sekmesinden, hedef klasörü boş bırakarak yükleyin. Değişiklik oyuncuya Otopack'i bir kez açınca geçer.</div>
      </div>
      <div class="op-row">
        <div><div class="op-h">Depolama</div><div class="op-s">Eski dosya kopyaları ve yayın yeri.</div></div>
        <div>
          <div class="row g-2">
            <div class="col-md-4"><label class="form-label">Saklanacak geçmiş</label><input class="form-control" type="number" min="1" max="50" name="keep_history" value="<?=(int) $cfg['keep_history']?>" <?=$dis?>></div>
            <div class="col-md-8"><label class="form-label">Yayın dizini</label><input class="form-control" name="dir" value="<?=$h($cfg['dir'])?>" title="<?=$h($packDir)?>" <?=$dis?>></div>
          </div>
          <label class="form-check form-switch mt-3 mb-0">
            <input class="form-check-input" type="checkbox" name="count_downloads" value="1" <?=!empty($cfg['count_downloads']) ? 'checked' : ''?> <?=$dis?>>
            <span class="form-check-label">İndirme sayacı (indirmeler panel üzerinden geçer)</span>
          </label>
        </div>
      </div>
      <?php if ($canEdit): ?><div class="op-save"><button class="btn btn-primary" type="submit">Kaydet</button></div><?php endif; ?>
    </form>

    <form id="opTorrent" class="op-card mb-3">
      <details class="op-more">
        <summary>Gelişmiş: Otopack.exe ayarları (genelde dokunmanız gerekmez)</summary>
        <div class="op-body">
          <label class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="torrent" value="1" <?=!empty($cfg['torrent']) ? 'checked' : ''?> <?=$dis?>>
            <span class="form-check-label">Patcher uyumluluk çıktısı üret (metin2torrent.config.xml, <?=$h($crcVersion)?>/crclist, .lz paketler, index.html)</span>
          </label>
          <div class="row g-2">
            <div class="col-md-4"><label class="form-label">Oyun dosyası (client)</label><input class="form-control" name="run_path" value="<?=$h($cfg['run_path'])?>" <?=$dis?>></div>
            <div class="col-md-4"><label class="form-label">Patcher dosya adı</label><input class="form-control" name="patcher_name" value="<?=$h($cfg['patcher_name'])?>" <?=$dis?>></div>
            <div class="col-md-4"><label class="form-label">Patcher CRC32 (otomatik)</label><input class="form-control" name="patcher_crc32" value="<?=$h($cfg['patcher_crc32'])?>" placeholder="1e58ec55" <?=$dis?>></div>
            <div class="col-12"><label class="form-label">Yama adresi (boş = site adresi + dizin)</label><input class="form-control" name="public_url" value="<?=$h($cfg['public_url'])?>" placeholder="http://siteadresi.com/otopack/" <?=$dis?>></div>
          </div>
        </div>
        <?php if ($canEdit): ?><div class="op-save"><button class="btn btn-primary" type="submit">Kaydet</button></div><?php endif; ?>
      </details>
    </form>

    <div class="op-card">
      <details class="op-more">
        <summary>Adresler ve sunucu bilgisi</summary>
        <div class="op-body">
          <div class="op-s mb-1">Patcher ayar dosyası</div><div class="op-mono mb-2"><?=$h($publicUrl)?>metin2torrent.config.xml</div>
          <div class="op-s mb-1">Liste dosyaları</div><div class="op-mono mb-2"><?=$h($listUrl)?></div>
          <div class="op-s mb-1">Sayaçlı indirme adresi</div><div class="op-mono mb-2"><?=$h($downloadBase)?>&lt;dosya&gt;</div>
          <div class="op-s mb-1">Canlı durum (JSON)</div><div class="op-mono mb-2"><?=$h(base_url('Otopack/Durum'))?></div>
          <div class="op-s mb-1">Yayın dizini tam yolu</div><div class="op-mono mb-2"><?=$h($packDir)?></div>
          <div class="op-s mb-0">Sunucu yükleme limiti: <?=$h($maxUpload)?> / post: <?=$h($maxPost)?> (parçalı yükleme bunu aşar)</div>
        </div>
      </details>
    </div>
  </div>
</div>

<button type="button" id="opHisTrigger" data-bs-toggle="modal" data-bs-target="#opHisModal" hidden></button>
<div class="modal modal-blur fade" id="opHisModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="opHisTitle">Geçmiş</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
    <div class="modal-body p-0">
      <div class="table-responsive"><table class="table table-vcenter card-table mb-0">
        <thead><tr><th>Kayıt tarihi</th><th>Sürüm</th><th>Boyut</th><th>MD5</th><th></th></tr></thead>
        <tbody id="opHisRows"></tbody>
      </table></div>
    </div>
  </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  var CSRF_N = <?=json_encode(csrf_token())?>, CSRF_V = <?=json_encode(csrf_hash())?>;
  var BASE = <?=json_encode(base_url('Otopack') . '/')?>;
  var CHUNK = 4 * 1024 * 1024;
  var CAN = <?=$canEdit ? 'true' : 'false'?>;
  // sekmeler (kaydettikten sonra sayfa yenilenince ayni sekmede kalir)
  function tab(ad){
    if (!document.querySelector('.op-pane[data-pane="' + ad + '"]')) return;
    document.querySelectorAll('.op-tab,.op-pane').forEach(function(el){ el.classList.toggle('active', el.dataset.pane === ad); });
    try { sessionStorage.setItem('opSekme', ad); } catch(e){}
  }
  document.querySelectorAll('.op-tab').forEach(function(b){ b.addEventListener('click', function(){ tab(b.dataset.pane); }); });
  try { tab(sessionStorage.getItem('opSekme') || 'dosya'); } catch(e){}
  function say(ok, msg){
    if (window.Swal) { Swal.fire({ icon: ok ? 'success' : 'error', title: msg, timer: ok ? 2000 : 4000, showConfirmButton: !ok }); } else { alert(msg); }
  }
  function post(path, data){
    var fd = data instanceof FormData ? data : (function(o){ var f = new FormData(); for (var k in o) f.append(k, o[k]); return f; })(data || {});
    fd.set(CSRF_N, CSRF_V);
    return fetch(BASE + path, { method:'POST', body: fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.text(); })
      .then(function(t){ try { return JSON.parse(t); } catch(e){ return { status:'error', message: t.substring(0,160) || 'Sunucu yanıtı okunamadı' }; } });
  }
  function reload(){ setTimeout(function(){ location.reload(); }, 600); }
  function esc(s){ var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function fmt(b){ var u=['B','KB','MB','GB'], i=0; b=+b; while(b>=1024&&i<3){b/=1024;i++;} return (i? b.toFixed(2): b)+' '+u[i]; }

  function form(id, path){
    var f = document.getElementById(id); if (!f) return;
    f.addEventListener('submit', function(e){
      e.preventDefault();
      if (!CAN) return;
      var fd = new FormData(f);
      ['maintenance','count_downloads','torrent','launcher_lock'].forEach(function(n){ if (f.elements[n] && f.elements[n].type==='checkbox' && !f.elements[n].checked) fd.set(n, '0'); });
      post(path, fd).then(function(j){
        say(j.status==='success', j.message);
        if (j.status==='success') reload();
        else document.querySelectorAll('.op-anahtar').forEach(function(k){ k.checked = k.defaultChecked; });
      });
    });
  }
  form('opAyar', 'Ayar'); form('opDuyuru', 'Duyuru'); form('opTorrent', 'Torrent');
  // Ustteki anahtarlar degisince Ayarlar formu kaydedilir
  document.querySelectorAll('.op-anahtar').forEach(function(k){
    k.addEventListener('change', function(){ document.getElementById('opAyar').requestSubmit(); });
  });

  var yen = document.getElementById('opYenile');
  if (yen) yen.addEventListener('click', function(){ post('Yenile', {}).then(function(j){ say(j.status==='success', j.message); if (j.status==='success') reload(); }); });

  document.querySelectorAll('.op-del').forEach(function(b){
    b.addEventListener('click', function(){
      var n = b.closest('tr').dataset.name;
      if (!confirm(n + ' yayından kaldırılsın mı? (Geçmişten geri alınabilir)')) return;
      post('Sil', {ad:n}).then(function(j){ say(j.status==='success', j.message); if (j.status==='success') reload(); });
    });
  });

  document.querySelectorAll('.op-his').forEach(function(b){
    b.addEventListener('click', function(){
      var n = b.closest('tr').dataset.name;
      document.getElementById('opHisTitle').textContent = 'Geçmiş: ' + n;
      var tb = document.getElementById('opHisRows');
      tb.innerHTML = '<tr><td colspan="5" class="text-muted text-center py-3">Yükleniyor...</td></tr>';
      document.getElementById('opHisTrigger').click();
      fetch(BASE + 'Gecmis?ad=' + encodeURIComponent(n), {credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
        var h = j.history || [];
        if (!h.length) { tb.innerHTML = '<tr><td colspan="5" class="text-muted text-center py-3">Bu dosya için önceki sürüm yok.</td></tr>'; return; }
        tb.innerHTML = h.map(function(x){
          return '<tr><td>'+esc(x.saved)+'</td><td>v'+esc(x.version||'-')+'</td><td>'+fmt(x.size)+'</td><td class="op-mono">'+esc(x.md5)+'</td><td>'
            + (CAN && x.exists ? '<button type="button" class="btn btn-sm btn-dark op-rb" data-id="'+esc(x.id)+'">Geri al</button>' : (x.exists ? '' : '<span class="text-muted">dosya yok</span>')) + '</td></tr>';
        }).join('');
        tb.querySelectorAll('.op-rb').forEach(function(rb){
          rb.addEventListener('click', function(){
            if (!confirm('Bu sürüme geri dönülsün mü? Mevcut sürüm geçmişe alınır.')) return;
            post('GeriAl', {ad:n, id:rb.dataset.id}).then(function(r){ say(r.status==='success', r.message); if (r.status==='success') reload(); });
          });
        });
      }).catch(function(){ tb.innerHTML = '<tr><td colspan="5" class="text-danger text-center py-3">Geçmiş okunamadı</td></tr>'; });
    });
  });

  if (!CAN) return;
  var drop = document.getElementById('opDrop'), inp = document.getElementById('opFile'), qBox = document.getElementById('opQueue');
  var ubtn = document.getElementById('opUploadBtn');
  function pick(){ inp.click(); }
  ubtn.addEventListener('click', pick);
  drop.addEventListener('click', pick);
  ['dragenter','dragover'].forEach(function(ev){ drop.addEventListener(ev, function(e){ e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave','drop'].forEach(function(ev){ drop.addEventListener(ev, function(e){ e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function(e){ start(e.dataTransfer.files); });
  inp.addEventListener('change', function(){ start(inp.files); inp.value = ''; });

  function token(){ var s=''; while (s.length<20) s += Math.random().toString(36).slice(2); return s.slice(0,20); }

  function sendFile(file, bump, ui){
    var tok = token(), yol = document.getElementById('opYol').value.trim();
    function next(off){
      var blob = file.slice(off, off + CHUNK);
      var fd = new FormData();
      fd.append('dosya', blob, 'parca'); fd.append('ad', file.name); fd.append('yol', yol);
      fd.append('offset', off); fd.append('toplam', file.size); fd.append('token', tok);
      fd.append('bump', bump ? '1' : '0');
      return post('Yukle', fd).then(function(j){
        if (j.status !== 'success') throw new Error(j.message);
        var done = Math.min(off + CHUNK, file.size);
        ui.bar.style.width = Math.round(done / file.size * 100) + '%';
        if (j.partial) return next(off + CHUNK);
        return j;
      });
    }
    return next(0);
  }

  function start(list){
    var files = Array.prototype.slice.call(list); if (!files.length) return;
    var bump = document.getElementById('opBump').checked, okCount = 0, first = true;
    files.reduce(function(p, f){
      return p.then(function(){
        var el = document.createElement('div'); el.className = 'op-q';
        el.innerHTML = '<div class="d-flex justify-content-between"><b class="op-mono">'+esc(f.name)+'</b><span class="small text-muted">'+fmt(f.size)+'</span></div><div class="progress mt-1"><div class="progress-bar" style="width:0"></div></div><div class="small mt-1 op-st">Yükleniyor...</div>';
        qBox.appendChild(el);
        var ui = { bar: el.querySelector('.progress-bar') }, st = el.querySelector('.op-st');
        var useBump = bump && first; first = false;
        return sendFile(f, useBump, ui).then(function(j){
          okCount++; ui.bar.classList.add('bg-success');
          st.innerHTML = 'Yayınlandı · MD5 <span class="op-mono">'+esc(j.file.md5)+'</span> · CRC32 <span class="op-mono">'+esc(j.file.crc32)+'</span>';
        }).catch(function(err){ ui.bar.classList.add('bg-danger'); st.innerHTML = '<span class="text-danger">'+esc(err.message)+'</span>'; });
      });
    }, Promise.resolve()).then(function(){ if (okCount) { say(true, okCount + ' dosya yayınlandı, listeler güncellendi'); reload(); } });
  }
});
</script>
<?=view('Static/Footer')?>
