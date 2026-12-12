<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/Javascript')?>"><?=lang('Ayarlar.sayfa.javascriptKodlari')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'ayar_js',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Tüm sayfalara eklenecek özel JavaScript kodunu girin.',
  'nkAdimlar' => ['Kodu kutuya yapıştırıp **Kaydet** deyin.', 'Kod, panelin sayfalarında çalışır.'],
  'nkIpucu'   => 'Hatalı kod sayfaları bozabilir; önce küçük bir deneme yapın.',
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
<div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="7 8 3 12 7 16"/><polyline points="17 8 21 12 17 16"/><line x1="14" y1="4" x2="10" y2="20"/></svg></span>Özel JavaScript Kodu</div>
            <p class="ay-kart-alt">Tüm sayfalara eklenecek ek kod alanı.</p>
          <div class="alert alert-info"><?=lang('Ayarlar.sayfa.javascriptKodlariNot')?></div>
          <form class="JavascriptGuncelle">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.javascriptKodlari')?></div>
                <textarea class="form-control" name="javascriptKodlari" rows="16" cols="80" style="font-family:monospace"><?=!empty($javascriptKodlari->setting_content)?$javascriptKodlari->setting_content:""?></textarea>
                <span class="ay-aciklama">Takip kodu gibi eklemeleriniz için; ne yaptığınızdan emin değilseniz boş bırakın.</span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.javascriptKodlariGuncelle')?></button></div>
          </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
