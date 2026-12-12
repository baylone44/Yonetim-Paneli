<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/Ikon')?>"><?=lang('Ayarlar.sayfa.ikonAyarlari')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'ikon',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Eşya ikonlarını yönetin: item_list.txt ve ikon arşivi (ZIP) yükleyin.',
  'nkAdimlar' => ['**item_list.txt** yükleyin: her eşyanın ikon adı diskteki PNG dosyasına otomatik eşlenir (olmayanlar dummy ikon olur).', 'PNG dosyaları eksikse **icon.zip** (png/jpg) yükleyin; dosyalar assets/img/icon altına açılır.', 'Önce ZIP, sonra item_list.txt yüklemek en doğru sıradır.'],
  'nkIpucu'   => 'Yalnızca panel tarafını etkiler; oyun sunucusuna dokunmaz.',
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
          <div class="row"><div class="col-lg-6"><div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/><polyline points="7 9 12 4 17 9"/><line x1="12" y1="4" x2="12" y2="16"/></svg></span>Eşya Listesi</div>
            <p class="ay-kart-alt">Eşya adları dosyası.</p>
          <form class="ItemListYukle">
              <div class="ay-alan ">
                <div class="form-label">item_list.txt</div>
                <input type="file" class="form-control" name="txt" accept="text/plain" required>
                <span class="ay-aciklama">Oyundaki eşya adlarını içeren liste dosyası; panelde eşya isimlerini göstermek için kullanılır.</span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.itemlistYukle')?></button></div>
          </form>
          </div></div><div class="col-lg-6"><div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/><polyline points="7 9 12 4 17 9"/><line x1="12" y1="4" x2="12" y2="16"/></svg></span>Eşya Simgeleri</div>
            <p class="ay-kart-alt">Eşya resimleri paketi.</p>
          <form class="IconZipYukle">
              <div class="ay-alan ">
                <div class="form-label">icon.zip</div>
                <input type="file" class="form-control" name="zip" accept="application/zip, application/octet-stream, application/x-zip-compressed, multipart/x-zip" required>
                <span class="ay-aciklama">Eşya resimlerini içeren ZIP paketi; panelde eşya simgeleri bununla görünür.</span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.iconYukle')?></button></div>
          </form>
          </div></div></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
