<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/Site')?>"><?=lang('Ayarlar.sayfa.siteAyarlari')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'ayar_site',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Panelin site adı, başlık ve genel görünüm ayarları.',
  'nkAdimlar' => ['Alanları düzenleyip **Kaydet** deyin.', 'Değişiklik tüm sayfalarda hemen görünür.'],
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
<div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/></svg></span>Site Kimliği</div>
            <p class="ay-kart-alt">Panelde ve sayfaların altında görünen genel yazılar.</p>
          <form class="SiteGuncelle">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.siteAdi')?></div>
                <input type="text" class="form-control" name="siteAdi" value="<?=!empty($siteAdi->setting_content)?$siteAdi->setting_content:""?>" required>
                <span class="ay-aciklama">Sitenizin adı; tarayıcı sekmesinde ve panelde görünür.</span>
              </div>
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.footerYazisi')?></div>
                <textarea class="form-control" name="footerYazisi" rows="2" cols="80" required><?=!empty($footerYazisi->setting_content)?$footerYazisi->setting_content:""?></textarea>
                <span class="ay-aciklama">Sayfaların en altında görünen kısa yazı (telif, slogan vb.).</span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.siteAyarlariniGuncelle')?></button></div>
          </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
