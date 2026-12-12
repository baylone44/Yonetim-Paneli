<?=view('Static/Header')?>
<?php
  $canEdit = !empty($canEdit);
  $ver = function ($rel) { return is_file(FCPATH . $rel) ? filemtime(FCPATH . $rel) : 1; };
  $svg = function ($paths) {
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
  };
  $stats = [
    ['all',   'Toplam sandık',  $svg('<path d="M3 9l2-5h14l2 5"/><rect x="3" y="9" width="18" height="11" rx="2"/><path d="M10 13h4"/>')],
    ['full',  'İçeriği dolu',   $svg('<path d="M5 12l4 4L19 6"/>')],
    ['empty', 'İçeriği yok',    $svg('<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>')],
    ['pct',   'Yüzde tipi',     $svg('<path d="M19 5L5 19"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/>')],
  ];
?>
<link rel="stylesheet" href="<?=base_url('assets/css/sandik.css')?>?v=<?=$ver('assets/css/sandik.css')?>">

<div class="container-xl sx" id="sxRoot"
     data-list="<?=base_url('SandikIcerik/Liste')?>"
     data-detail="<?=base_url('SandikIcerik/Icerik')?>"
     data-search="<?=base_url('SandikIcerik/ItemAra')?>"
     data-save="<?=base_url('SandikIcerik/Kaydet')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>"
     data-can-edit="<?=$canEdit ? '1' : '0'?>">

  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Sistemler</div>
        <h1 class="page-title">Sandık İçerikleri</h1>
        <div class="sx-sub">Oyunun gerçekten okuduğu <code>special_item_group.txt</code> dosyası. Yalnızca sandık tipi eşyalar listelenir.</div>
      </div>
      <div class="col-12 col-md-auto">
        <button type="button" class="btn btn-outline-secondary" id="sxReload">Yenile</button>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'sandik',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Sandık (special_item_group) içeriklerini düzenleyin.',
  'nkAdimlar' => ['Sandık vnum seçip içerik satırlarını düzenleyin.', 'Kayıt yedekli yazılır; yeni açılan sandıklarda geçerli olur.'],
])?>

  <?php if (!$canEdit): ?>
    <div class="alert alert-warning">Düzenleme yetkiniz yok. Sandıkları yalnızca görüntüleyebilirsiniz.</div>
  <?php endif; ?>
  <div class="alert alert-danger d-none" id="sxError" role="alert"></div>
  <div class="sx-engine d-none" id="sxEngine" role="status"></div>

  <div class="sx-stats">
    <?php foreach ($stats as $s): ?>
      <button type="button" class="sx-stat<?=$s[0] === 'all' ? ' active' : ''?>" data-filter="<?=$s[0]?>">
        <span class="sx-stat-ico"><?=$s[2]?></span>
        <span><small><?=$s[1]?></small><strong data-stat="<?=$s[0]?>">—</strong></span>
      </button>
    <?php endforeach; ?>
  </div>

  <div class="sx-card">
    <div class="sx-head">
      <div>
        <h3>Sandıklar</h3>
        <p id="sxShown">Yükleniyor...</p>
      </div>
      <div class="sx-tools">
        <input type="search" class="form-control" id="sxQ" placeholder="Sandık adı veya numarası" autocomplete="off" aria-label="Sandık ara">
        <select class="form-select" id="sxSort" aria-label="Sıralama">
          <option value="vnum">Numaraya göre</option>
          <option value="name">Ada göre</option>
          <option value="count">İçerik sayısına göre</option>
        </select>
      </div>
    </div>
    <div class="sx-grid" id="sxGrid"></div>
    <div class="sx-more d-none" id="sxMoreBox">
      <button type="button" class="btn btn-outline-secondary" id="sxMore">Daha fazla göster</button>
    </div>
  </div>

  <!-- duzenleme penceresi (script body'ye tasir) -->
  <div class="sx sx-overlay d-none" id="sxOverlay">
    <div class="sx-drawer" role="dialog" aria-modal="true" aria-labelledby="sxName">
      <div class="sx-drawer-head">
        <span class="sx-ico sx-ico-lg" id="sxIcon"></span>
        <div class="sx-drawer-title">
          <h3 id="sxName">—</h3>
          <div id="sxMeta"></div>
        </div>
        <button type="button" class="btn-close" id="sxClose" aria-label="Kapat"></button>
      </div>

      <div class="sx-drawer-body">
        <div class="sx-loading d-none" id="sxLoading">İçerik sunucudan okunuyor...</div>
        <div id="sxEditor" class="d-none">
          <div class="alert alert-warning d-none" id="sxWarn"></div>

          <div class="sx-typebox d-none" id="sxTypeBox">
            <div class="sx-name">Bu sandığın henüz içeriği yok. Nasıl çalışsın?</div>
            <label class="form-check">
              <input type="radio" class="form-check-input" name="sxType" value="normal" checked>
              <span class="form-check-label"><b>Tek ödül</b> — her açılışta listeden bir satır çıkar; şans değeri ağırlıktır.</span>
            </label>
            <label class="form-check">
              <input type="radio" class="form-check-input" name="sxType" value="pct">
              <span class="form-check-label"><b>Yüzde</b> — her satır kendi yüzdesiyle ayrı ayrı denenir; birden çok ödül (veya hiç) çıkabilir.</span>
            </label>
          </div>

          <div class="sx-hint" id="sxHint"></div>

          <?php if ($canEdit): ?>
          <div class="sx-add" id="sxAdd">
            <label class="sx-name" for="sxItemQ">Sandığa eşya ekle</label>
            <input type="search" class="form-control" id="sxItemQ" placeholder="Eşya adı veya numarası yazın (yang ve exp de eklenebilir)" autocomplete="off">
            <div class="sx-results d-none" id="sxResults"></div>
          </div>
          <?php endif; ?>

          <div class="sx-table">
            <div class="sx-row sx-row-title">
              <div>Eşya</div>
              <div>Adet</div>
              <div id="sxProbTitle">Şans</div>
              <div>Çıkma oranı</div>
              <div></div>
            </div>
            <div id="sxRows"></div>
          </div>
        </div>
      </div>

      <div class="sx-foot">
        <span class="sx-foot-note" id="sxNote">Değişiklik yok</span>
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-outline-secondary" id="sxUndo" disabled>Geri al</button>
          <button type="button" class="btn btn-primary" id="sxSave" disabled>Kaydet ve Sunucuya Gönder</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="<?=base_url('assets/js/sandik.js')?>?v=<?=$ver('assets/js/sandik.js')?>"></script>
<?=view('Static/Footer')?>
