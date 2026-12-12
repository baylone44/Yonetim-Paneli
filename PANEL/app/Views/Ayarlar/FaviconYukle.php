<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/FaviconYukle')?>"><?=lang('Ayarlar.sayfa.faviconYukle')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'favicon',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Tarayıcı sekmesinde görünen simgeyi (favicon) değiştirin.',
  'nkAdimlar' => ['.ico dosyası seçip **Yükle** düğmesine basın.', 'Tarayıcı simgeyi önbelleğe aldığı için Ctrl+F5 gerekebilir.'],
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
<div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 15l4 -4a3 5 0 0 1 3 0l5 5"/></svg></span>Sekme Simgesi (Favicon)</div>
            <p class="ay-kart-alt">Tarayıcı sekmesinde görünen küçük simge.</p>
          <form class="FaviconGuncelle">
            <div class="ay-alan">
              <div class="form-label"><?=lang('Ayarlar.sayfa.yukluFavicon')?></div>
              <img src="<?=base_url('favicon.ico').'?'.versionKey?>" alt="favicon">
              <span class="ay-aciklama">Şu an kullanılan simge.</span>
            </div>
              <div class="ay-alan ">
                <div class="form-label">Yeni favicon</div>
                <input type="file" class="form-control" name="favicon" accept="image/x-icon" required />
                <span class="ay-aciklama"><?=lang('Ayarlar.sayfa.maksimumDosyaBoyutu')?><b>1 MB</b> - <?=lang('Ayarlar.sayfa.desteklenenFormatlar')?><b>.ico</b></span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.faviconuYukle')?></button></div>
          </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
