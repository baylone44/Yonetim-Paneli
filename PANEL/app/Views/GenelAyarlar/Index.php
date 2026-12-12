<?=view('Static/Header')?>
<?php
  $flags = $flags ?? [];
  $config = $config ?? ['ok' => false];
  $canEdit = !empty($canEdit);
  $canConfig = !empty($canConfig);
  $isAdmin = (bool) session('is_admin');
  $ver = function ($rel) { return is_file(FCPATH . $rel) ? filemtime(FCPATH . $rel) : 1; };
  $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<link rel="stylesheet" href="<?=base_url('assets/css/genel-ayarlar.css')?>?v=<?=$ver('assets/css/genel-ayarlar.css')?>">

<div class="container-xl ga" id="gaRoot"
     data-live="<?=base_url('GenelAyarlar/CanliKaydet')?>"
     data-config="<?=base_url('GenelAyarlar/ConfigKaydet')?>"
     data-boost="<?=base_url('GenelAyarlar/BonusKaydet')?>"
     data-profile="<?=base_url('GenelAyarlar/Profil')?>"
     data-reboot="<?=base_url('Anasayfa/GuvenliReboot')?>"
     data-reboot-cancel="<?=base_url('Anasayfa/RebootIptal')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>"
     data-can-edit="<?=$canEdit ? '1' : '0'?>"
     data-can-config="<?=$canConfig ? '1' : '0'?>">

  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Sistemler</div>
        <h1 class="page-title">Genel Ayarlar</h1>
      </div>
      <div class="col-12 col-md-auto">
        <button type="button" class="btn btn-outline-secondary" onclick="location.reload()">Yenile</button>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'genel_ayar',
  'nkDurum'   => 'reboot',
  'nkOzet'    => 'Oyun oranlarını ve CONFIG kurallarını düzenleyin.',
  'nkAdimlar' => ['**Oyun Kuralları** bölümü kaydedilince anında geçerlidir.', '**CONFIG** değerleri tüm core’ların dosyasına yazılır (yedekli); geçerli olması için core’lar yeniden başlatılmalıdır.'],
  'nkIpucu'   => 'CONFIG değişikliği için Anasayfa → Sunucu yönetimi’nden Güvenli Reboot yapın.',
])?>

  <?php if ($flagError !== ''): ?>
    <div class="alert alert-danger"><?=esc($flagError)?></div>
  <?php endif; ?>
  <?php if (!$canEdit): ?>
    <div class="alert alert-warning">Düzenleme yetkiniz yok. Ayarları yalnızca görüntüleyebilirsiniz.</div>
  <?php endif; ?>

  <div class="ga-stats">
    <?php foreach (['mob_exp' => 'EXP oranı', 'mob_item' => 'Eşya düşme', 'mob_gold' => 'Yang miktarı', 'MAX_LEVEL' => 'Maks. seviye'] as $key => $label): ?>
      <div class="ga-stat">
        <span><?=$label?></span>
        <strong data-stat="<?=$key?>">—</strong>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="ga-card ga-active mb-3">
    <div class="ga-head">
      <h3>Şu an aktif olanlar</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-sm btn-outline-danger d-none" id="gaResetAll">Hepsini normale döndür</button>
      <?php endif; ?>
    </div>
    <div id="gaActive" class="ga-active-list"></div>
  </div>

  <div class="ga-seg" role="tablist">
    <button type="button" role="tab" data-tab="oranlar" class="active">Oranlar <i class="ga-tag live">Canlı</i><b class="ga-count d-none" data-count="oranlar"></b></button>
    <button type="button" role="tab" data-tab="bonuslar">Bonuslar <i class="ga-tag live">Canlı</i><b class="ga-count d-none" data-count="bonuslar"></b></button>
    <button type="button" role="tab" data-tab="kurallar">Oyun Kuralları <i class="ga-tag live">Canlı</i><b class="ga-count d-none" data-count="kurallar"></b></button>
    <button type="button" role="tab" data-tab="sunucu">Sunucu (CONFIG) <i class="ga-tag restart">Restart ister</i><b class="ga-count d-none" data-count="sunucu"></b></button>
  </div>

  <!-- ORANLAR -->
  <section class="ga-pane" data-pane="oranlar">
    <div class="ga-card">
      <div class="ga-head">
        <div>
          <h3>Oranlar</h3>
          <p>100 = normal, 200 = iki kat. Aralık 0–1000. Kaydedince tüm core'lara anında dağıtılır.</p>
        </div>
        <?php if ($canEdit): ?>
        <div class="ga-presets">
          <span title="Canavar saldırı gücü bu düğmelerden etkilenmez">Kazanç oranlarını ayarla:</span>
          <?php foreach ([100 => '1×', 150 => '1,5×', 200 => '2×', 300 => '3×'] as $value => $label): ?>
            <button type="button" class="ga-chip" data-preset="<?=$value?>"><?=$label?></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <?php if ($canEdit): ?>
      <div class="ga-presets mb-3">
        <span>Profillerim:</span>
        <span id="gaProfiles" class="ga-presets"></span>
        <input type="text" class="form-control form-control-sm w-auto" id="gaProfileName" maxlength="30" placeholder="Profil adı (örn. Hafta sonu)">
        <button type="button" class="ga-chip" id="gaProfileSave">Ekrandaki oranları kaydet</button>
        <button type="button" class="ga-chip" id="gaProfileDelete">Sil</button>
      </div>
      <?php endif; ?>

      <label class="ga-sync form-check form-switch">
        <input type="checkbox" class="form-check-input" id="gaSync" <?=$canEdit ? '' : 'disabled'?>>
        <span class="form-check-label">Premium oranlar normal oranla aynı olsun</span>
        <small id="gaSyncNote" class="d-none">Şu an premium ve normal değerler farklı olduğu için kapalı.</small>
      </label>

      <div class="ga-rate ga-rate-title">
        <div>Ayar</div>
        <div>Normal oyuncu</div>
        <div>Premium oyuncu</div>
      </div>
      <?php foreach ($rates as $flag => $def): ?>
        <div class="ga-rate">
          <div>
            <div class="ga-name"><?=esc($def['label'])?></div>
            <div class="ga-hint"><?=esc($def['hint'])?></div>
            <code><?=esc($flag)?></code>
          </div>
          <div>
            <span class="ga-mobile-label">Normal oyuncu</span>
            <div class="ga-rate-control">
              <input type="range" class="form-range" min="0" max="500" step="5" data-range="<?=esc($flag)?>" aria-label="<?=esc($def['label'])?>" <?=$canEdit ? '' : 'disabled'?>>
              <div class="input-group ga-num">
                <span class="input-group-text">%</span>
                <input type="number" class="form-control" min="0" max="1000" step="1" data-flag="<?=esc($flag)?>" data-label="<?=esc($def['label'])?>" aria-label="<?=esc($def['label'])?> yüzdesi" <?=$canEdit ? '' : 'disabled'?>>
              </div>
              <span class="ga-mult" data-mult="<?=esc($flag)?>"></span>
            </div>
          </div>
          <div>
            <?php if ($def['premium']): ?>
              <span class="ga-mobile-label">Premium oyuncu</span>
              <div class="input-group ga-num">
                <span class="input-group-text">%</span>
                <input type="number" class="form-control" min="0" max="1000" step="1" data-flag="<?=esc($def['premium'])?>" data-premium-of="<?=esc($flag)?>" data-label="<?=esc($def['label'])?> (premium)" aria-label="<?=esc($def['label'])?> premium yüzdesi" <?=$canEdit ? '' : 'disabled'?>>
              </div>
            <?php else: ?>
              <span class="ga-hint">Premium ayrımı yok</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($canEdit): ?>
      <div class="ga-foot">
        <span class="ga-foot-note" data-note="oranlar">Değişiklik yok</span>
        <label class="form-check mb-0"><input type="checkbox" class="form-check-input" id="gaAnnounce"> <span class="form-check-label">Oyunda duyur</span></label>
        <button type="button" class="btn btn-outline-secondary" data-reset="oranlar" disabled>Geri al</button>
        <button type="button" class="btn btn-primary" data-save="oranlar" disabled>Canlıya uygula</button>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- BONUSLAR -->
  <section class="ga-pane d-none" data-pane="bonuslar">
    <div class="ga-card mb-3">
      <div class="ga-head">
        <div>
          <h3>Süreli bonus</h3>
          <p>Normal oranlara eklenir ve süre dolunca kendiliğinden biter.</p>
        </div>
        <strong id="gaBoostState"></strong>
      </div>
      <div class="ga-grid">
        <?php foreach (['exp' => 'Ek EXP', 'item' => 'Ek eşya düşme', 'gold' => 'Ek yang'] as $kind => $label): ?>
          <div class="ga-field">
            <label class="ga-name" for="gaBoost-<?=$kind?>"><?=$label?></label>
            <div class="input-group">
              <span class="input-group-text">+%</span>
              <input type="number" class="form-control" id="gaBoost-<?=$kind?>" min="0" max="1000" value="0" <?=$canEdit ? '' : 'disabled'?>>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="ga-field">
          <label class="ga-name" for="gaBoostMinutes">Süre</label>
          <select class="form-select" id="gaBoostMinutes" <?=$canEdit ? '' : 'disabled'?>>
            <?php foreach ([30 => '30 dakika', 60 => '1 saat', 120 => '2 saat', 180 => '3 saat', 360 => '6 saat', 720 => '12 saat', 1440 => '1 gün', 2880 => '2 gün', 10080 => '1 hafta'] as $m => $label): ?>
              <option value="<?=$m?>" <?=$m === 120 ? 'selected' : ''?>><?=$label?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <?php if ($canEdit): ?>
      <div class="ga-foot">
        <label class="form-check mb-0"><input type="checkbox" class="form-check-input" id="gaBoostAnnounce" checked> <span class="form-check-label">Oyunda duyur</span></label>
        <button type="button" class="btn btn-outline-danger" id="gaBoostStop">Bonusu bitir</button>
        <button type="button" class="btn btn-primary" id="gaBoostStart">Bonusu başlat</button>
      </div>
      <?php endif; ?>
    </div>

    <?php foreach ($bonusGroups as $group): ?>
      <div class="ga-card mb-3">
        <div class="ga-head"><div><h3><?=esc($group['title'])?></h3><p><?=esc($group['hint'])?></p></div></div>
        <div class="ga-grid">
          <?php foreach ($group['fields'] as $flag => $def): ?>
            <div class="ga-field">
              <label class="ga-name" for="ga-<?=esc($flag)?>"><?=esc($def['label'])?></label>
              <div class="input-group">
                <input type="number" class="form-control" id="ga-<?=esc($flag)?>" min="<?=(int)$def['min']?>" max="<?=(int)$def['max']?>" step="1"
                       data-flag="<?=esc($flag)?>" data-label="<?=esc($group['title'] . ' - ' . $def['label'])?>" <?=$canEdit ? '' : 'disabled'?>>
                <span class="input-group-text"><?=esc($def['unit'])?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="ga-card">
      <div class="ga-head"><div><h3>Harita bonusu</h3><p>Seçtiğiniz haritada ek EXP ve eşya düşme. 0 yazmak bonusu kaldırır.</p></div></div>
      <div id="gaMaps" class="ga-grid"></div>
      <?php if ($canEdit): ?>
      <div class="ga-presets mt-2">
        <select class="form-select form-select-sm" style="width:260px" id="gaMapIndex">
          <option value="">Harita seçin</option>
          <?php foreach ([1 => 'Kırmızı 1. köy', 3 => 'Kırmızı 2. köy', 21 => 'Sarı 1. köy', 23 => 'Sarı 2. köy', 41 => 'Mavi 1. köy', 43 => 'Mavi 2. köy',
            61 => 'Sohan Dağı', 62 => 'Doyyumhwaji', 63 => 'Yongbi Çölü', 64 => 'Seungryong Vadisi', 65 => 'Hwang Tapınağı', 66 => 'Şeytan Kulesi',
            67 => 'Hayalet Orman', 68 => 'Kızıl Orman', 104 => 'Örümcek Zindanı 1', 71 => 'Örümcek Zindanı 2', 72 => 'Sürgün Mağarası 1', 73 => 'Sürgün Mağarası 2'] as $no => $mapName): ?>
            <option value="<?=$no?>"><?=esc($mapName)?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="ga-chip" id="gaMapAdd">Harita ekle</button>
      </div>
      <div class="ga-foot">
        <span class="ga-foot-note" data-note="bonuslar">Değişiklik yok</span>
        <button type="button" class="btn btn-outline-secondary" data-reset="bonuslar" disabled>Geri al</button>
        <button type="button" class="btn btn-primary" data-save="bonuslar" disabled>Canlıya uygula</button>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- OYUN KURALLARI -->
  <section class="ga-pane d-none" data-pane="kurallar">
    <?php
      $ruleGroups = [];
      foreach ($rules as $flag => $def) { $ruleGroups[$def['group'] ?? 'Lonca ve balık'][$flag] = $def; }
      // 0 degeri cubukta bu yaziyla gosterilir
      $zeroText = function ($flag, $def) {
        if (substr($flag, -10) === '_min_level') return 'Sınır yok';
        if (substr($flag, -6) === '_delay') return 'Bekleme yok';
        return 'Normal';
      };
    ?>
    <?php if ($isAdmin): ?>
      <div class="text-end mb-2"><a class="ga-chip" href="<?=base_url('SistemKontrol/Index')?>">Aç / kapat bayrakları: Sistem Kontrol</a></div>
    <?php endif; ?>

    <?php foreach ($ruleGroups as $title => $fields): ?>
      <div class="ga-card mb-3">
        <div class="ga-head"><h3><?=esc($title)?></h3></div>
        <?php foreach ($fields as $flag => $def): ?>
          <div class="ga-row">
            <div>
              <label class="ga-name" for="ga-<?=esc($flag)?>"><?=esc($def['label'])?></label>
              <div class="ga-hint"><?=esc($def['hint'])?></div>
            </div>
            <div>
              <?php if (isset($def['options'])): ?>
                <select class="d-none" id="ga-<?=esc($flag)?>" data-flag="<?=esc($flag)?>" data-label="<?=esc($def['label'])?>" <?=$canEdit ? '' : 'disabled'?>>
                  <?php foreach ($def['options'] as $value => $label): ?>
                    <option value="<?=esc((string) $value)?>"><?=esc($label)?></option>
                  <?php endforeach; ?>
                </select>
                <div class="ga-choice" data-choice="<?=esc($flag)?>" role="group" aria-label="<?=esc($def['label'])?>">
                  <?php $options = $def['options']; ?>
                  <?php foreach (['Doğrudan oyuncuya', 'Yere düşsün'] as $wanted): $value = array_search($wanted, $options, true); ?>
                    <button type="button" data-value="<?=esc((string) $value)?>" <?=$canEdit ? '' : 'disabled'?>><?=esc($wanted)?></button>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="input-group">
                  <input type="number" class="form-control" id="ga-<?=esc($flag)?>" min="<?=(int)$def['min']?>" max="<?=(int)$def['max']?>" step="1"
                         data-flag="<?=esc($flag)?>" data-label="<?=esc($def['label'])?>" data-zero="<?=esc($zeroText($flag, $def))?>" <?=$canEdit ? '' : 'disabled'?>>
                  <span class="input-group-text"><?=esc($def['unit'])?></span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <?php if ($canEdit): ?>
    <div class="ga-card ga-savebar">
      <div class="ga-foot">
        <span class="ga-foot-note" data-note="kurallar">Değişiklik yok</span>
        <button type="button" class="btn btn-outline-secondary" data-reset="kurallar" disabled>Geri al</button>
        <button type="button" class="btn btn-primary" data-save="kurallar" disabled>Canlıya uygula</button>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <!-- SUNUCU CONFIG -->
  <section class="ga-pane d-none" data-pane="sunucu">
    <?php if (empty($config['ok'])): ?>
      <div class="alert alert-danger">CONFIG değerleri okunamadı: <?=esc($config['error'] ?? 'bilinmeyen hata')?></div>
    <?php else: ?>
      <div class="alert alert-warning">
        Bu ayarlar tüm oyun core'larının <code>CONFIG</code> dosyasına yazılır (yazmadan önce sunucuda yedek alınır).
        Oyuna yansıması için core'ları <a href="<?=base_url('Anasayfa/Index')?>">sunucu kontrolünden</a> yeniden başlatmanız gerekir.
        <?php if (!$canConfig): ?><br><strong>Yalnızca tam yetkili yönetici değiştirebilir.</strong><?php endif; ?>
      </div>

      <div class="ga-groups">
        <?php foreach ($configGroups as $group): ?>
          <div class="ga-card">
            <div class="ga-head"><h3><?=esc($group['title'])?></h3></div>
            <div class="ga-list">
              <?php foreach ($group['fields'] as $key => $def): ?>
                <div class="ga-field" data-field="<?=esc($key)?>">
                  <label class="ga-name" for="ga-<?=esc($key)?>"><?=esc($def['label'])?></label>
                  <?php if ($def['type'] === 'bool'): ?>
                    <select class="form-select" id="ga-<?=esc($key)?>" data-key="<?=esc($key)?>" data-label="<?=esc($def['label'])?>" data-default="<?=esc($def['default'])?>" <?=$canConfig ? '' : 'disabled'?>>
                      <option value="" hidden>Core'larda farklı: değiştirme</option>
                      <?php foreach ($def['options'] as $value => $label): ?>
                        <option value="<?=esc((string) $value)?>"><?=esc($label)?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php else: ?>
                    <input class="form-control" id="ga-<?=esc($key)?>" data-key="<?=esc($key)?>" data-label="<?=esc($def['label'])?>" data-default="<?=esc($def['default'])?>"
                      <?php if ($def['type'] === 'int'): ?>type="number" step="1" min="<?=(int)$def['min']?>" max="<?=(int)$def['max']?>"<?php else: ?>type="text" maxlength="188" spellcheck="false"<?php endif; ?>
                      <?=$canConfig ? '' : 'disabled'?>>
                  <?php endif; ?>
                  <div class="ga-cores" data-cores="<?=esc($key)?>"></div>
                  <div class="ga-hint"><?=esc($def['hint'])?></div>
                  <code><?=esc($key)?></code>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($canConfig): ?>
      <div class="ga-card ga-savebar">
        <div class="ga-foot">
          <span class="ga-foot-note" data-note="sunucu">Değişiklik yok</span>
          <button type="button" class="btn btn-outline-secondary" data-reset="sunucu" disabled>Geri al</button>
          <button type="button" class="btn btn-outline-primary" data-save="sunucu" disabled>CONFIG'e yaz</button>
          <button type="button" class="btn btn-primary" id="gaSaveReboot" disabled>Kaydet ve yeniden başlat</button>
        </div>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <div class="ga-card mt-3">
    <div class="ga-head"><div><h3>Son değişiklikler</h3><p>"Eskiye dön" değerleri forma yazar; uygulamak için ilgili sekmede kaydedin.</p></div></div>
    <?php if (empty($history)): ?>
      <div class="ga-hint">Henüz kayıt yok.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm table-vcenter mb-0">
          <tbody>
            <?php foreach ($history as $row): ?>
              <tr>
                <td class="text-nowrap"><?=esc($row['date'])?></td>
                <td><?=esc((string) $row['user'])?></td>
                <td><?=esc($row['text'])?></td>
                <td class="text-end">
                  <?php if ($canEdit && $row['old']): ?>
                    <button type="button" class="ga-chip text-nowrap" data-revert="<?=esc(json_encode($row['old']), 'attr')?>">Eskiye dön</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<script type="application/json" id="gaData"><?=json_encode(['flags' => (object) $flags, 'config' => $config, 'profiles' => (object) ($profiles ?? []), 'now' => time(), 'defaults' => (object) ($defaults ?? [])], $jsonFlags)?></script>
<script src="<?=base_url('assets/js/genel-ayarlar.js')?>?v=<?=$ver('assets/js/genel-ayarlar.js')?>"></script>
<?=view('Static/Footer')?>
