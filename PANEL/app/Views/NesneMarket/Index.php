<?=view('Static/Header')?>
<?php
  $boot = $boot ?? [];
  $can = $boot['can'] ?? [];
  $cssFile = FCPATH . 'assets/css/nesne-market.css';
  $jsFile = FCPATH . 'assets/js/nesne-market.js';
  $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<link rel="stylesheet" href="<?=base_url('assets/css/nesne-market.css')?>?v=<?=file_exists($cssFile) ? filemtime($cssFile) : 1?>">

<div class="container-xl nm" id="nmRoot"
     data-base="<?=base_url('NesneMarket')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>">

  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-lg">
        <div class="page-pretitle">Nesne Market</div>
        <h1 class="page-title">Market Yönetimi</h1>
        <div class="nm-sub">Ürünleri düzenleyin, satışları canlı izleyin, değişiklikleri tek tıkla oyuna gönderin.</div>
      </div>
      <div class="col-12 col-lg-auto d-flex flex-wrap gap-2">
        <?php if (!empty($can['load'])): ?>
          <button type="button" class="btn btn-outline-warning" data-act="load">EP / EM Yükle</button>
        <?php endif; ?>
        <button type="button" class="btn btn-outline-secondary" data-act="refresh">Yenile</button>
        <?php if (!empty($can['add']) || !empty($can['edit'])): ?>
          <button type="button" class="btn btn-outline-primary" data-act="send">Sunucuya Gönder</button>
        <?php endif; ?>
        <?php if (!empty($can['add'])): ?>
          <button type="button" class="btn btn-primary" data-act="new">+ Yeni ürün</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'nesne_market',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Nesne marketindeki ürünleri yönetin.',
  'nkAdimlar' => ['Ürün ekleyin/düzenleyin.', '**RELOAD n** ile oyuna canlı gönderilir.'],
])?>

  <?php if (empty($dbOk)): ?>
    <div class="alert alert-danger">Oyun veritabanındaki market tabloları okunamadı. Sunucunun açık olduğunu kontrol edin.</div>
  <?php endif; ?>
  <div class="nm-pending d-none" id="nmPending">
    <span>Oyuna henüz gönderilmemiş değişiklikler var. <b>Sunucuya Gönder</b>'e basana kadar oyun eski listeyi kullanır.</span>
  </div>

  <div class="nm-stats">
    <div class="nm-stat"><span>Toplam ürün</span><strong data-stat="total">0</strong></div>
    <div class="nm-stat is-ok"><span>Aktif ürün</span><strong data-stat="active">0</strong></div>
    <div class="nm-stat is-warn"><span>İndirimli ürün</span><strong data-stat="discounted">0</strong></div>
    <div class="nm-stat"><span>Toplam satış</span><strong data-stat="sales">0</strong><small><em data-stat="units">0</em> adet eşya</small></div>
    <div class="nm-stat is-ep"><span>Harcanan EP</span><strong data-stat="ep">0</strong><small>Ejderha Parası</small></div>
    <div class="nm-stat is-em"><span>Harcanan EM</span><strong data-stat="em">0</strong><small>Ejderha Markası</small></div>
  </div>

  <div class="nm-seg nm-tabs" role="tablist">
    <button type="button" class="active" data-tab="items">Ürünler</button>
    <?php if (!empty($can['sales'])): ?>
      <button type="button" data-tab="sales">Satış Geçmişi</button>
    <?php endif; ?>
  </div>

  <!-- URUNLER -->
  <section class="nm-card" data-pane="items">
    <div class="nm-filters">
      <input type="search" class="form-control nm-search" id="nmSearch" placeholder="Ürün adı, vnum veya no ara" autocomplete="off">
      <select class="form-select" id="nmCat" aria-label="Kategori"></select>
      <select class="form-select" id="nmSub" aria-label="Alt kategori"></select>
      <div class="nm-seg" id="nmCurrency">
        <button type="button" class="active" data-value="">Tümü</button>
        <button type="button" data-value="ep">EP</button>
        <button type="button" data-value="em">EM</button>
      </div>
      <select class="form-select" id="nmStatus" aria-label="Durum">
        <option value="">Tüm durumlar</option>
        <option value="1">Aktif</option>
        <option value="0">Pasif</option>
      </select>
      <label class="form-check mb-0"><input type="checkbox" class="form-check-input" id="nmOnlyDiscount"><span class="form-check-label">İndirimli</span></label>
      <span class="nm-count" id="nmCount"></span>
    </div>
    <div class="table-responsive">
      <table class="table table-vcenter table-hover mb-0">
        <thead>
          <tr>
            <th>No</th><th>Ürün</th><th>Kategori</th><th class="text-end">Adet</th><th class="text-end">Fiyat</th>
            <th class="text-end">Satış</th><th>Durum</th><th class="text-end">İşlemler</th>
          </tr>
        </thead>
        <tbody id="nmItems"></tbody>
      </table>
    </div>
  </section>

  <!-- SATIS GECMISI -->
  <?php if (!empty($can['sales'])): ?>
  <section class="nm-card d-none" data-pane="sales">
    <div class="nm-filters">
      <input type="search" class="form-control nm-search" id="nmSalesSearch" maxlength="64" placeholder="Karakter, hesap, eşya adı veya vnum ara" autocomplete="off">
      <div class="nm-seg" id="nmSalesCurrency">
        <button type="button" class="active" data-value="">Tümü</button>
        <button type="button" data-value="ep">EP</button>
        <button type="button" data-value="em">EM</button>
      </div>
      <label class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input" id="nmLive" checked><span class="form-check-label">Canlı (10 sn)</span></label>
      <span class="nm-count" id="nmSalesCount"></span>
    </div>
    <div class="table-responsive">
      <table class="table table-vcenter table-hover mb-0">
        <thead>
          <tr><th>Tarih</th><th>Karakter</th><th>Hesap</th><th>Ürün</th><th class="text-end">Adet</th><th class="text-end">Ödenen</th></tr>
        </thead>
        <tbody id="nmSales"></tbody>
      </table>
    </div>
    <div class="nm-foot">
      <button type="button" class="btn btn-outline-secondary btn-sm" data-act="prev">Önceki</button>
      <span id="nmPage"></span>
      <button type="button" class="btn btn-outline-secondary btn-sm" data-act="next">Sonraki</button>
    </div>
  </section>
  <?php endif; ?>

  <!-- URUN PENCERESI -->
  <div class="nm-modal d-none" id="nmEditor" role="dialog" aria-modal="true" aria-labelledby="nmEditorTitle">
    <form class="nm-dialog nm-wide" id="nmForm" autocomplete="off" novalidate>
      <div class="nm-head">
        <h3 id="nmEditorTitle">Yeni ürün</h3>
        <button type="button" class="nm-x" data-close aria-label="Kapat">&times;</button>
      </div>
      <div class="nm-body">
        <input type="hidden" name="id" value="0">
        <input type="hidden" name="vnum" value="">
        <input type="hidden" name="currency" value="ep">
        <input type="hidden" name="duration" value="0">
        <div class="row g-3">
          <div class="col-lg-6">
            <div class="nm-title">Eşya</div>
            <div class="nm-auto">
              <input type="search" class="form-control" id="nmItemSearch" placeholder="Eşya adı veya vnum yazın" autocomplete="off">
              <div class="nm-results d-none" id="nmItemResults"></div>
            </div>
            <div class="nm-preview" id="nmPreview"></div>

            <div class="row g-2 mt-1">
              <div class="col-6"><label class="form-label">Kategori</label><select class="form-select" name="cat" id="nmFormCat"></select></div>
              <div class="col-6"><label class="form-label">Alt kategori</label><select class="form-select" name="sub" id="nmFormSub"></select></div>
            </div>

            <div class="nm-title mt-3">Fiyat</div>
            <div class="nm-seg" id="nmFormCurrency">
              <button type="button" class="active" data-value="ep">Ejderha Parası (EP)</button>
              <button type="button" data-value="em">Ejderha Markası (EM)</button>
            </div>
            <div class="row g-2 mt-0">
              <div class="col-4"><label class="form-label">Satış fiyatı</label><input type="number" class="form-control" name="price" min="1" step="1"></div>
              <div class="col-4"><label class="form-label">Eski fiyat</label><input type="number" class="form-control" name="oldPrice" min="0" step="1" placeholder="0"></div>
              <div class="col-4"><label class="form-label">İndirim %</label><input type="number" class="form-control" id="nmDiscount" min="0" max="99" step="1" placeholder="0"></div>
            </div>
            <div class="row g-2 mt-0">
              <div class="col-4" id="nmBonusWrap"><label class="form-label">Bonus EM</label><input type="number" class="form-control" name="bonus" min="0" step="1" placeholder="0"></div>
              <div class="col-4"><label class="form-label">Adet</label><input type="number" class="form-control" name="count" min="1" max="2000" step="1" value="1"></div>
              <div class="col-4"><label class="form-label">Durum</label><select class="form-select" name="status"><option value="1">Aktif</option><option value="0">Pasif</option></select></div>
            </div>
            <div class="nm-hint" id="nmCountHint"></div>

            <div class="nm-title mt-3">Süre <small>(itemSocketZero)</small></div>
            <div class="row g-2">
              <div class="col-4"><div class="input-group"><input type="number" class="form-control" id="nmDays" min="0" placeholder="0"><span class="input-group-text">gün</span></div></div>
              <div class="col-4"><div class="input-group"><input type="number" class="form-control" id="nmHours" min="0" placeholder="0"><span class="input-group-text">saat</span></div></div>
              <div class="col-4"><div class="input-group"><input type="number" class="form-control" id="nmMinutes" min="0" placeholder="0"><span class="input-group-text">dk</span></div></div>
            </div>
            <div class="nm-hint" id="nmTimeHint">Süresiz eşyalarda boş bırakın.</div>
          </div>

          <div class="col-lg-6">
            <div class="nm-title">Soketler</div>
            <div class="nm-sockets" id="nmSockets"></div>
            <div class="nm-hint">"Varsayılan" seçiliyse oyun eşyayı kendi ayarıyla oluşturur (silah ve zırhta ilk soket açık gelir).</div>

            <div class="nm-title mt-3">Efsunlar</div>
            <div id="nmAttrs"></div>
            <div class="nm-hint" id="nmAttrHint">Hiç efsun seçilmezse eşya normal şekilde oluşturulur. 6 ve 7 nadir efsun sırasıdır.</div>
          </div>
        </div>
      </div>
      <div class="nm-foot">
        <span class="nm-hint me-auto">Kaydettikten sonra "Sunucuya Gönder" ile oyunu güncelleyin.</span>
        <button type="button" class="btn btn-outline-secondary" data-close>Vazgeç</button>
        <button type="submit" class="btn btn-primary" id="nmSave">Kaydet</button>
      </div>
    </form>
  </div>

  <!-- EP / EM YUKLEME -->
  <?php if (!empty($can['load'])): ?>
  <div class="nm-modal d-none" id="nmLoad" role="dialog" aria-modal="true" aria-labelledby="nmLoadTitle">
    <form class="nm-dialog" id="nmLoadForm" autocomplete="off" novalidate>
      <div class="nm-head">
        <h3 id="nmLoadTitle">Oyuncuya EP / EM yükle</h3>
        <button type="button" class="nm-x" data-close aria-label="Kapat">&times;</button>
      </div>
      <div class="nm-body">
        <input type="search" class="form-control" id="nmAccountSearch" maxlength="30" placeholder="Hesap adı veya karakter adı (en az 2 harf)">
        <div class="nm-accounts" id="nmAccounts"></div>
        <div class="d-none" id="nmLoadFields">
          <div class="nm-selected" id="nmSelected"></div>
          <div class="row g-3">
            <?php foreach (['ep' => 'Eklenecek EP', 'em' => 'Eklenecek EM'] as $key => $label): ?>
              <div class="col-6">
                <label class="form-label"><?=$label?></label>
                <input type="number" class="form-control" name="<?=$key?>" min="0" step="1" placeholder="0">
                <div class="nm-chips">
                  <?php foreach ([100, 500, 1000, 5000] as $amount): ?>
                    <button type="button" class="nm-chip" data-add="<?=$key?>" data-value="<?=$amount?>">+<?=number_format($amount, 0, ',', '.')?></button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="nm-foot">
        <button type="button" class="btn btn-outline-secondary ms-auto" data-close>Kapat</button>
        <button type="submit" class="btn btn-primary" id="nmLoadSave" disabled>Yükle</button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <script type="application/json" id="nmBoot"><?=json_encode($boot, $jsonFlags) ?: '{}'?></script>
</div>
<script src="<?=base_url('assets/js/nesne-market.js')?>?v=<?=file_exists($jsFile) ? filemtime($jsFile) : 1?>" defer></script>
<?=view('Static/Footer')?>
