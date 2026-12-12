<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div>
        <h1 class="page-title">Market Yedekleme</h1>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'webmarket_yedek',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu sitesindeki web market ürünlerini yönetin.',
  'nkAdimlar' => ['Ürün/kutu/kategori ekleyin ve düzenleyin.', 'Değişiklik site veritabanına yazılır, hemen görünür.'],
])?>
  <div class="card">
    <div class="card-body">
      <p>Ürünler, kategoriler ve web çark eşyaları tek bir SQL dosyası olarak indirilir. Dosya phpMyAdmin üzerinden geri yüklenebilir.</p>
      <table class="table table-sm w-auto">
        <?php $labels = ['boxes' => 'Kutular', 'items' => 'Market ürünleri (items)', 'shop_menu' => 'Kategoriler', 'wheel_items' => 'Çark eşyaları']; ?>
        <?php foreach ($counts as $t => $n): ?><tr><td><?=$labels[$t] ?? $t?></td><td class="text-end"><?=$n?> kayıt</td></tr><?php endforeach; ?>
      </table>
      <form method="post" action="<?=base_url('WebMarket/YedekIndir')?>">
        <?=csrf_field()?>
        <button type="submit" class="btn btn-primary">Yedeği İndir (.sql)</button>
      </form>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
