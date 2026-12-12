<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/LogoYukle')?>"><?=lang('Ayarlar.sayfa.logoYukle')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'logo',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Panel sol menüsünde görünen logoyu değiştirin.',
  'nkAdimlar' => ['PNG/JPG/GIF (en çok 4 MB) seçip **Yükle** düğmesine basın.', 'Logo hemen sol menüde görünür; görünmezse Ctrl+F5 ile yenileyin.'],
  'nkIpucu'   => 'Yatay bir logo önerilir; yükseklik 36 piksele küçültülerek gösterilir.',
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
<div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 15l4 -4a3 5 0 0 1 3 0l5 5"/></svg></span>Site Logosu</div>
            <p class="ay-kart-alt">Sol menüde görünen logo.</p>
          <form class="LogoGuncelle">
            <div class="ay-alan">
              <div class="form-label"><?=lang('Ayarlar.sayfa.yukluLogo')?></div>
              <img src="<?=base_url('assets/img/logo.png').'?v='.@filemtime(FCPATH.'assets/img/logo.png')?>" alt="logo" class="d-block" style="max-height:60px">
              <span class="ay-aciklama">Şu an kullanılan logo.</span>
            </div>
              <div class="ay-alan ">
                <div class="form-label">Yeni logo</div>
                <input type="file" class="form-control" name="logo" accept="image/jpeg,image/gif,image/png" required />
                <span class="ay-aciklama"><?=lang('Ayarlar.sayfa.maksimumDosyaBoyutu')?><b>4 MB</b> - <?=lang('Ayarlar.sayfa.desteklenenFormatlar')?><b>.jpg .png .gif</b></span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.logoyuYukle')?></button></div>
          </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
