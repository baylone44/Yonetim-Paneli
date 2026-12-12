<?=view('Static/Header')?>
<?php $cssFile = FCPATH . 'assets/css/nesne-market.css'; ?>
<link rel="stylesheet" href="<?=base_url('assets/css/nesne-market.css')?>?v=<?=file_exists($cssFile) ? filemtime($cssFile) : 1?>">

<div class="container-xl nm">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col">
        <div class="page-pretitle">Nesne Market</div>
        <h1 class="page-title">Kategoriler</h1>
        <div class="nm-sub">Oyun penceresindeki kategori listesi ve her alt kategorideki ürün sayısı.</div>
      </div>
      <div class="col-auto">
        <a class="btn btn-primary" href="<?=base_url('NesneMarket/Index')?>">Ürünlere dön</a>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'nesne_kategori',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Nesne market kategorilerini düzenleyin.',
  'nkAdimlar' => ['Kategori ekleyin/düzenleyin.', 'Değişiklik RELOAD n ile canlı uygulanır.'],
])?>

  <div class="nm-pending">
    <span>Kategoriler oyun client'ındaki <code>uiitemshop.py</code> dosyasında sabittir; panelden değiştirilemez. Değişiklik için client <code>root</code> paketi yeniden hazırlanmalıdır.</span>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <h4 class="mb-2">Yeni kategori nasıl eklenir?</h4>
      <ol class="mb-2">
        <li>
          <b>Client:</b> <code>root_pack_work\root\uiitemshop.py</code> dosyasındaki
          <code>FAKE_CATEGORY_DATA</code> listesinin <u>sonuna</u> yeni bloğu ekleyin
          (<code>"categoryName"</code> ve <code>"subCategoryNameList"</code>). Dosyayı ANSI/CP1254 kodlamasıyla kaydedin.
        </li>
        <li>
          <b>Panel:</b> <code>htdocs\app\Models\Nesne_market_model.php</code> dosyasındaki
          <code>const CATEGORIES</code> listesine aynı kategoriyi, <u>aynı sırada</u> ekleyin.
        </li>
        <li>
          <b>Paketleme:</b> <code>root</code> klasörünü <code>PackMakerLite.exe</code> ile paketleyip yeni
          <code>root.epk</code> / <code>root.eix</code> dosyalarını oyunculara dağıtın.
        </li>
      </ol>
      <div class="text-muted small">
        Kategori ID'si listedeki sıradan gelir (0'dan başlar); ortaya eklerseniz mevcut ürünlerin kategorisi kayar.
        Sunucu tarafında (<code>item_shop.cpp</code>) değişiklik gerekmez.
      </div>
    </div>
  </div>

  <div class="nm-cats">
    <?php foreach ($categories as $catId => $category): ?>
      <div class="nm-card">
        <div class="nm-head">
          <h3><?=esc($category[0])?></h3>
          <span class="nm-badge">#<?=$catId?></span>
        </div>
        <ul class="nm-sublist">
          <?php foreach ($category[1] as $subId => $subName): ?>
            <?php $total = $counts[$catId . '-' . $subId] ?? 0; ?>
            <li class="<?=$total ? '' : 'is-empty'?>"><span><?=esc($subName)?></span><b><?=$total?></b></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?=view('Static/Footer')?>
