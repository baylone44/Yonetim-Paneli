<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Web Market</div>
    <h1 class="page-title">Market tabloları bulunamadı</h1>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'webmarket_hazirlik',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Web Market sayfaları, oyuncu sitesinin tabloları bulunana kadar bu kurulum uyarısını gösterir.',
  'nkAdimlar' => [
    'Oyuncu sitesinin **install.sql** dosyasını panel veritabanına (veya ayrı site veritabanına) aktarın.',
    'Site ayrı veritabanındaysa **writable/server_config.php** içine Webshop veritabanı bilgilerini yazın.',
    'Tablolar bulunduktan sonra bu sayfayı yenileyin; Ürünler, Kategoriler, Çark ve Yedek sayfaları kendiliğinden açılır.',
  ],
  'nkIpucu'   => 'Tablolar oluştuğunda yapılan her değişiklik site veritabanına yazılır ve sitede hemen görünür (reboot gerekmez).',
])?>
  <div class="card"><div class="card-body">
    <p>Web Market modülü oyuncu sitesinin tablolarını (<code>items</code>, <code>shop_menu</code>, <code>wheel_items</code>) kullanır.</p>
    <p>Market tabloları <code>oyun_site</code> veritabanında olmalıdır (zip paketinin <code>database.sql</code> dosyası). Site ayrı bir veritabanındaysa <code>writable/server_config.php</code> dosyasına <code>WebshopDbHost</code>, <code>WebshopDbName</code>, <code>WebshopDbUser</code>, <code>WebshopDbPass</code> değerlerini ekleyin.</p>
  </div></div>
</div>
<?=view('Static/Footer')?>
