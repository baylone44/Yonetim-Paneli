<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/P2P')?>"><?=lang('Ayarlar.sayfa.p2pAyarlari')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'ayar_p2p',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Panelin oyun sunucusuyla konuştuğu P2P bağlantı bilgileri.',
  'nkAdimlar' => ['Sunucu IP, parola ve port listesini girin; **Kaydet**.', 'Kayıttan sonra Anasayfa üzerindeki RELOAD ve duyuru komutları bu bilgilerle gider.'],
  'nkIpucu'   => 'Yanlış değer, panelden oyuna giden komutları durdurur.',
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
<div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M7 12l5 5l-1.5 1.5a3.536 3.536 0 1 1 -5 -5l1.5 -1.5z"/><path d="M17 12l-5 -5l1.5 -1.5a3.536 3.536 0 1 1 5 5l-1.5 1.5z"/></svg></span>Oyun Sunucusu Bağlantısı</div>
            <p class="ay-kart-alt">Panelin oyun sunucusuyla konuşması için gereken bilgiler.</p>
          <form class="P2PGuncelle">
            <div class="row">
              <div class="col-lg-6">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Genel.durum')?></div>
                <select class="form-control" name="p2pStatus"><option value="0" <?=(p2pStatus==0?'selected':'')?>><?=lang('Genel.pasif')?></option>
                    <option value="1" <?=(p2pStatus==1?'selected':'')?>><?=lang('Genel.aktif')?></option></select>
                <span class="ay-aciklama">Kapalıysa panelden oyuna hiçbir komut gönderilmez.</span>
              </div>
              </div>
              <div class="col-lg-6">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.anasayfaIstatistik')?></div>
                <select class="form-control" name="p2pStatistics"><option value="0" <?=(p2pStatistics==0?'selected':'')?>><?=lang('Genel.pasif')?></option>
                    <option value="1" <?=(p2pStatistics==1?'selected':'')?>><?=lang('Genel.aktif')?></option></select>
                <span class="ay-aciklama">Açıksa anasayfada oyuncu sayısı gibi canlı bilgiler gösterilir.</span>
              </div>
              </div>
              <div class="col-lg-6">
              <div class="ay-alan ">
                <div class="form-label">IP</div>
                <input type="text" class="form-control" name="p2pHost" value="<?=p2pHost?>" required>
                <span class="ay-aciklama">Oyun sunucunuzun adresi.</span>
              </div>
              </div>
              <div class="col-lg-6">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Genel.sifre')?></div>
                <input type="text" class="form-control" name="p2pPassword" value="<?=p2pPassword?>" required>
                <span class="ay-aciklama">Panelin oyun sunucusuyla konuşurken kullandığı ortak parola.</span>
              </div>
              </div>
              <div class="col-lg-6">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.portlar')?></div>
                <input type="text" class="form-control" name="p2pPorts" value="<?=implode(',',p2pPorts)?>" required>
                <span class="ay-aciklama">Bağlanılacak port numaraları; birden fazlaysa virgülle ayırın.</span>
              </div>
              </div>
              <div class="col-lg-6">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.chPortlar')?></div>
                <input type="text" class="form-control" name="p2pChannel" value="<?=implode(',',p2pChannel)?>" required>
                <span class="ay-aciklama">Kanal (channel) sunucularının port numaraları; virgülle ayırın.</span>
              </div>
              </div>
            </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.p2pAyarlariGuncelle')?></button></div>
          </form>
          </div>
          <div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5l10 -10"/></svg></span>Bağlantı Testi</div>
            <p class="ay-kart-alt">Ayarlarınız doğru mu, tek tıkla kontrol edin.</p>
          <form class="P2PTestEt">
            <span class="ay-aciklama mb-2">Kaydettiğiniz bilgilerle oyun sunucusuna ulaşılıp ulaşılamadığını hemen denersiniz.</span>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.p2pBaglantisiniTestEt')?></button></div>
          </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
